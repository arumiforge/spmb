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
 * "Pembuatan PDF" (`/pengaturan/pdf`, `sistem.pengaturan`): the engine per document and the backup engines, only
 * within the plan (`plan.pdf_engines`).
 */
function pdfPlan(array $engines): void
{
    $school = School::current();
    assert($school instanceof School);

    $plan = Plan::query()->create(['code' => 'pdf-'.implode('-', $engines), 'name' => 'Paket PDF']);
    $plan->setLimit(PlanLimitKey::PdfEngines, $engines);
    $school->forceFill(['plan_id' => $plan->id])->save();
    resolve(PlanLimits::class)->flush();
}

it('shows the engines per document, limited to the plan', function (): void {
    school('a');
    pdfPlan(['gotenberg', 'browser']);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->get('http://a.test/pengaturan/pdf')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/Pdf')
            ->where('title', 'Pembuatan PDF')
            ->has('breadcrumbs', 2)
            ->has('fields', 7)
            ->where('values.engine_card', 'gotenberg')
            ->where('engines', fn (Collection $engines): bool => $engines->pluck('allowed', 'value')->all() === ['gotenberg' => true, 'mpdf' => false, 'browser' => true])
            ->where('fields', fn (Collection $fields): bool => collect($fields->firstWhere('name', 'engine_card')['choices'])->pluck('value')->all() === ['gotenberg', 'browser']));
});

it('lets only a Super Admin in', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/pdf')->assertForbidden();
    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/pdf', ['engine_card' => 'mpdf'])->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->get('http://a.test/pengaturan/pdf')->assertRedirect('http://a.test/masuk');
});

it('saves the engines with an audit row each', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/pdf', [
        'engine_card' => 'mpdf',
        'engine_receipt' => 'browser',
        'fallback' => ['mpdf'],
    ])->assertRedirect('/pengaturan/pdf');

    school('a');
    $settings = resolve(SchoolSettings::class);
    expect($settings->get('pdf.engine.card'))->toBe('mpdf')
        ->and($settings->get('pdf.engine.receipt'))->toBe('browser')
        ->and($settings->get('pdf.fallback'))->toBe(['mpdf'])
        ->and(AuditLog::query()->where('event', 'setting_changed')->pluck('auditable_id')->all())
        ->toEqualCanonicalizing(['pdf.engine.card', 'pdf.engine.receipt', 'pdf.fallback']);
});

it('refuses an engine outside the plan', function (): void {
    school('a');
    pdfPlan(['gotenberg']);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->putJson('http://a.test/pengaturan/pdf', ['engine_card' => 'mpdf'])
        ->assertJsonValidationErrors(['engine_card' => 'Cara membuat PDF ini belum termasuk dalam paket sekolah Anda.']);

    school('a');
    expect(resolve(SchoolSettings::class)->get('pdf.engine.card'))->toBe('gotenberg');
});

it('drops a backup engine the plan no longer allows', function (): void {
    school('a');
    pdfPlan(['gotenberg']);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/pdf', ['fallback' => ['gotenberg', 'mpdf']])->assertRedirect();

    school('a');
    expect(resolve(SchoolSettings::class)->get('pdf.fallback'))->toBe(['gotenberg']);
});

it('validates with the catalogue choices', function (array $input, string $field): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->putJson('http://a.test/pengaturan/pdf', $input)->assertJsonValidationErrors($field);
})->with([
    'unknown engine' => [['engine_card' => 'mesin-lain'], 'engine_card'],
    'browser as backup' => [['fallback' => ['browser']], 'fallback'],
]);
