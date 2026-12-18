<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Bahasa dan waktu" (`/pengaturan/bahasa-waktu`, `pengaturan.sekolah`): the website languages, limited by the
 * plan with Indonesian always on, and the time zone.
 */
function languagePlan(array $languages): void
{
    $school = School::current();
    assert($school instanceof School);

    $plan = Plan::query()->create(['code' => 'bahasa-'.implode('-', $languages), 'name' => 'Paket bahasa']);
    $plan->setLimit(PlanLimitKey::Languages, $languages);
    $school->forceFill(['plan_id' => $plan->id])->save();
    resolve(PlanLimits::class)->flush();
}

it('shows the languages within the plan and the time zone', function (): void {
    school('a');
    languagePlan(['id', 'en']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/bahasa-waktu')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/BahasaWaktu')
            ->where('title', 'Bahasa dan waktu')
            ->has('breadcrumbs', 2)
            ->where('values.languages', ['id'])
            ->where('values.timezone', 'Asia/Jakarta')
            ->where('languages', fn (Collection $languages): bool => $languages->pluck('allowed', 'value')->all() === ['id' => true, 'en' => true, 'ar' => false]
                && $languages->firstWhere('value', 'id')['locked'] === true)
            ->where('fields', fn (Collection $fields): bool => collect($fields->firstWhere('name', 'timezone')['choices'])
                ->firstWhere('value', 'Asia/Makassar')['label'] === 'WITA (Waktu Indonesia Tengah)'));
});

it('lets only people with pengaturan.sekolah in', function (): void {
    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($panitia, 'web')->get('http://a.test/pengaturan/bahasa-waktu')->assertForbidden();
    $this->actingAs($panitia, 'web')->put('http://a.test/pengaturan/bahasa-waktu', ['languages' => ['id', 'en']])->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->get('http://a.test/pengaturan/bahasa-waktu')->assertRedirect('http://a.test/masuk');
});

it('saves the languages with Indonesian always on, and the time zone, audited', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/bahasa-waktu', [
        'languages' => ['en', 'ar'],
        'timezone' => 'Asia/Jayapura',
    ])->assertRedirect('/pengaturan/bahasa-waktu');

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.languages'))->toBe(['id', 'en', 'ar'])
        ->and(resolve(SchoolSettings::class)->get('school.timezone'))->toBe('Asia/Jayapura')
        ->and(AuditLog::query()->where('event', 'setting_changed')->pluck('auditable_id')->all())
        ->toEqualCanonicalizing(['school.languages', 'school.timezone']);
});

it('leaves the time zone alone when the form does not send it', function (): void {
    schoolSetting('a', 'school.timezone', 'Asia/Makassar');
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/bahasa-waktu', ['languages' => ['id']])->assertRedirect();

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.timezone'))->toBe('Asia/Makassar');
});

it('refuses a language outside the plan', function (): void {
    school('a');
    languagePlan(['id', 'en']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->putJson('http://a.test/pengaturan/bahasa-waktu', ['languages' => ['id', 'ar']])
        ->assertJsonValidationErrors(['languages' => 'Bahasa ini belum termasuk dalam paket sekolah Anda.']);

    school('a');
    expect(resolve(SchoolSettings::class)->get('school.languages'))->toBe(['id']);
});

it('refuses an unknown language or time zone with the catalogue rules', function (array $input, string $field): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/bahasa-waktu', $input)->assertJsonValidationErrors($field);

    school('a');
    expect(AuditLog::query()->where('event', 'setting_changed')->exists())->toBeFalse();
})->with([
    'language' => [['languages' => ['id', 'fr']], 'languages'],
    'time zone' => [['languages' => ['id'], 'timezone' => 'Europe/Paris'], 'timezone'],
]);
