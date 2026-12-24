<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/*
 * "Pengaturan Tes" (`/pengaturan/tes`, `tes.atur`): who is scheduled, whether applicants see the schedule, and the
 * instructions in three languages. Saved through the audited settings store.
 */

beforeEach(function (): void {
    school('a');
});

it('lets the school admin open the page, but not the committee or the test officer', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $petugas = StaffAccounts::make(SchoolRole::PetugasTes);
    School::forgetCurrent();

    $this->actingAs($panitia, 'web')->get('http://a.test/pengaturan/tes')->assertForbidden();
    $this->actingAs($petugas, 'web')->get('http://a.test/pengaturan/tes')->assertForbidden();
    $this->actingAs($petugas, 'web')->put('http://a.test/pengaturan/tes', ['eligible_statuses' => ['verified']])->assertForbidden();

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/tes')->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Tes/Pengaturan')
            ->where('values.eligible_statuses', ['registered', 'verified'])
            ->where('values.schedule_visible', true)
            ->where('fields.0.choices', [
                ['value' => 'registered', 'label' => 'Terdaftar (berkas belum diperiksa)'],
                ['value' => 'verified', 'label' => 'Terverifikasi (berkas sudah diperiksa)'],
            ])
            ->where('action', '/pengaturan/tes'));
});

it('saves the settings and logs each change', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/tes', [
        'eligible_statuses' => ['verified'],
        'require_complete_documents' => true,
        'schedule_visible' => false,
        'instructions' => ['id' => 'Bawa pensil 2B.', 'en' => 'Bring a 2B pencil.', 'ar' => ''],
    ])->assertRedirect('http://a.test/pengaturan/tes')->assertSessionHasNoErrors();

    school('a');
    $settings = resolve(SchoolSettings::class);
    expect($settings->get('tes.eligible_statuses'))->toBe(['verified'])
        ->and($settings->get('tes.require_complete_documents'))->toBeTrue()
        ->and($settings->get('tes.schedule_visible'))->toBeFalse()
        ->and($settings->get('tes.instructions'))->toBe(['id' => 'Bawa pensil 2B.', 'en' => 'Bring a 2B pencil.'])
        ->and(AuditLog::query()->where('event', 'setting_changed')->pluck('auditable_id')->sort()->values()->all())
        ->toBe(['tes.eligible_statuses', 'tes.instructions', 'tes.require_complete_documents', 'tes.schedule_visible']);
});

it('keeps at least one status and only offers registration statuses', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/tes', ['eligible_statuses' => [], 'schedule_visible' => false])
        ->assertJsonValidationErrors(['eligible_statuses' => 'Pilih paling sedikit satu status.']);
    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/tes', ['schedule_visible' => false])
        ->assertJsonValidationErrors('eligible_statuses');
    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/tes', ['eligible_statuses' => ['cancelled']])
        ->assertJsonValidationErrors('eligible_statuses');
    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/tes', ['eligible_statuses' => ['verified'], 'instructions' => ['en' => 'Only English']])
        ->assertJsonValidationErrors('instructions');

    school('a');
    $settings = resolve(SchoolSettings::class);
    expect($settings->get('tes.eligible_statuses'))->toBe(['registered', 'verified'])
        ->and($settings->get('tes.schedule_visible'))->toBeTrue()
        ->and(AuditLog::query()->where('event', 'setting_changed')->exists())->toBeFalse();
});

it('hides the page when the Tes module is off', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    resolve(ModuleManager::class)->disable('tes');
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/tes')->assertNotFound();
    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/tes', ['eligible_statuses' => ['verified']])->assertNotFound();
});
