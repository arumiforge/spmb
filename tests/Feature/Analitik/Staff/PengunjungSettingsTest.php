<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

const PENGUNJUNG_SETTINGS_URL = 'http://a.test/admin/pengunjung/pengaturan';

function pengunjungAccount(SchoolRole $role): User
{
    school('a')->makeCurrent();
    $user = StaffAccounts::make($role);
    School::forgetCurrent();

    return $user;
}

function footerCounterIsOn(): bool
{
    school('a')->makeCurrent();
    app()->forgetScopedInstances();
    $on = resolve(SchoolSettings::class)->get('analytics.footer_counter');
    School::forgetCurrent();

    return $on === true;
}

it('turns the footer counter off and on again, with an audit row', function (): void {
    $admin = pengunjungAccount(SchoolRole::AdminSekolah);
    school('a')->makeCurrent();
    AnalyticsDay::query()->create(['date' => now()->toDateString(), 'visitors' => 3, 'page_views' => 8]);
    School::forgetCurrent();

    $this->get('http://a.test/')->assertInertia(fn (Assert $page): Assert => $page->where('site.visitors.total', '3'));

    $this->actingAs($admin, 'web')->from('http://a.test/admin/pengunjung?rentang=7')
        ->put(PENGUNJUNG_SETTINGS_URL, ['footer_counter' => false])
        ->assertRedirect('http://a.test/admin/pengunjung?rentang=7');

    expect(footerCounterIsOn())->toBeFalse();
    $this->get('http://a.test/')->assertInertia(fn (Assert $page): Assert => $page->where('site.visitors', null));

    school('a')->makeCurrent();
    $row = AuditLog::query()->where('event', 'setting_changed')->sole();
    expect($row->auditable_id)->toBe('analytics.footer_counter');
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->put(PENGUNJUNG_SETTINGS_URL, ['footer_counter' => true])->assertRedirect();
    expect(footerCounterIsOn())->toBeTrue();
});

it('refuses staff who may only read, or not even that', function (SchoolRole $role): void {
    $this->actingAs(pengunjungAccount($role), 'web')
        ->put(PENGUNJUNG_SETTINGS_URL, ['footer_counter' => false])->assertForbidden();

    expect(footerCounterIsOn())->toBeTrue();
})->with([SchoolRole::Pimpinan, SchoolRole::Panitia]);

it('refuses a missing or odd value and a guest', function (): void {
    school('a');
    School::forgetCurrent();
    $this->put(PENGUNJUNG_SETTINGS_URL, ['footer_counter' => false])->assertRedirectContains('/masuk');

    $admin = pengunjungAccount(SchoolRole::AdminSekolah);

    foreach ([[], ['footer_counter' => 'mungkin']] as $input) {
        $this->actingAs($admin, 'web')->putJson(PENGUNJUNG_SETTINGS_URL, $input)
            ->assertUnprocessable()->assertJsonValidationErrors('footer_counter');
    }

    expect(footerCounterIsOn())->toBeTrue();
});
