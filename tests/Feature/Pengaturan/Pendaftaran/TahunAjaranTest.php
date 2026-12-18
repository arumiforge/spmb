<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Enums\AcademicYearStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Tahun ajaran" (`/pengaturan/tahun-ajaran`, `pengaturan.pendaftaran`): list, add, change, make current, archive and
 * delete academic years through the audited actions; rows in use or the current year are refused in friendly words.
 */
const YEARS_URL = 'http://a.test/pengaturan/tahun-ajaran';

it('lists the years newest first with the current one marked', function (): void {
    school('a');
    AcademicYear::factory()->forStartYear(2031)->create();
    AcademicYear::factory()->forStartYear(2032)->current()->create(['status' => AcademicYearStatus::Active]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get(YEARS_URL)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/TahunAjaran')
            ->where('title', 'Tahun ajaran')
            ->has('breadcrumbs', 2)
            ->has('years', 2)
            ->where('years.0.code', '2032/2033')
            ->where('years.0.isCurrent', true)
            ->where('years.0.statusLabel', 'Aktif')
            ->where('years.1.code', '2031/2032')
            ->where('years.1.statusLabel', 'Disiapkan')
            ->where('suggestedCode', '2033/2034')
            ->where('statusOptions', fn (Collection $options): bool => $options->pluck('value')->all() === ['draft', 'active', 'archived'])
            ->where('t.PengaturanPendaftaran.years.add', 'Tambah tahun ajaran'));
});

it('lets only people with pengaturan.pendaftaran in', function (): void {
    school('a');
    $year = AcademicYear::factory()->create();
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($panitia, 'web')->get(YEARS_URL)->assertForbidden();
    $this->actingAs($panitia, 'web')->post(YEARS_URL, ['code' => '2040/2041', 'status' => 'draft'])->assertForbidden();
    $this->actingAs($panitia, 'web')->put(YEARS_URL.'/'.$year->id.'/berjalan')->assertForbidden();
    $this->actingAs($panitia, 'web')->delete(YEARS_URL.'/'.$year->id)->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->get(YEARS_URL)->assertRedirect('http://a.test/masuk');
    $this->put(YEARS_URL.'/'.$year->id.'/status', ['status' => 'archived'])->assertRedirect('http://a.test/masuk');

    school('a');
    expect(AcademicYear::query()->count())->toBe(1)
        ->and($year->fresh()?->status)->toBe(AcademicYearStatus::Draft);

    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    $this->actingAs($owner, 'web')->get(YEARS_URL)->assertOk();
});

it('adds a year with a default name, audited', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->post(YEARS_URL, [
        'code' => '2041/2042',
        'name' => '',
        'starts_on' => '2041-07-01',
        'ends_on' => '2042-06-30',
        'status' => 'active',
        'is_current' => true,
    ])->assertRedirect('/pengaturan/tahun-ajaran');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Tahun ajaran sudah ditambahkan.');
    school('a');
    $year = AcademicYear::query()->sole();
    expect($year->name)->toBe('Tahun Ajaran 2041/2042')
        ->and($year->is_current)->toBeTrue()
        ->and(AuditLog::query()->where('auditable_type', $year->getMorphClass())->where('event', AuditEvent::Created)->count())->toBe(1);
});

it('shows the rule messages on the fields', function (): void {
    school('a');
    AcademicYear::factory()->forStartYear(2041)->create();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->postJson(YEARS_URL, ['code' => '2041/2043', 'status' => 'draft'])
        ->assertJsonValidationErrors(['code' => 'Tahun kedua harus satu tahun setelah tahun pertama']);
    $this->actingAs($admin, 'web')->postJson(YEARS_URL, ['code' => '2041/2042', 'status' => 'draft'])
        ->assertJsonValidationErrors('code');
    $this->actingAs($admin, 'web')->postJson(YEARS_URL, [
        'code' => '2045/2046',
        'starts_on' => '2046-06-30',
        'ends_on' => '2045-07-01',
        'status' => 'draft',
    ])->assertJsonValidationErrors('ends_on');
    $this->actingAs($admin, 'web')->postJson(YEARS_URL, ['code' => '2045/2046', 'status' => 'bukan'])
        ->assertJsonValidationErrors('status');

    school('a');
    expect(AcademicYear::query()->count())->toBe(1);
});

it('changes a year and keeps the current mark when the form leaves it out', function (): void {
    school('a');
    $year = AcademicYear::factory()->forStartYear(2041)->current()->create();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put(YEARS_URL.'/'.$year->id, [
        'code' => '2041/2042',
        'name' => 'Tahun pelajaran baru',
        'starts_on' => '2041-07-15',
        'ends_on' => '2042-06-30',
        'status' => 'active',
    ])->assertRedirect('/pengaturan/tahun-ajaran');

    school('a');
    $fresh = $year->fresh();
    expect($fresh?->name)->toBe('Tahun pelajaran baru')
        ->and($fresh?->starts_on?->format('Y-m-d'))->toBe('2041-07-15')
        ->and($fresh?->is_current)->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $year->id)->where('event', AuditEvent::Updated)->exists())->toBeTrue();
});

it('moves the current mark to another year', function (): void {
    school('a');
    $old = AcademicYear::factory()->forStartYear(2041)->current()->create();
    $new = AcademicYear::factory()->forStartYear(2042)->create();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->put(YEARS_URL.'/'.$new->id.'/berjalan')
        ->assertRedirect('/pengaturan/tahun-ajaran');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Tahun berjalan sudah diganti.');
    school('a');
    expect($new->fresh()?->is_current)->toBeTrue()
        ->and($old->fresh()?->is_current)->toBeFalse();
});

it('archives and activates a year, keeping its other values', function (): void {
    school('a');
    $year = AcademicYear::factory()->forStartYear(2041)->create(['status' => AcademicYearStatus::Active, 'name' => 'Nama tetap']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put(YEARS_URL.'/'.$year->id.'/status', ['status' => 'archived'])
        ->assertRedirect('/pengaturan/tahun-ajaran');
    school('a');
    expect($year->fresh()?->status)->toBe(AcademicYearStatus::Archived)
        ->and($year->fresh()?->name)->toBe('Nama tetap');

    $this->actingAs($admin, 'web')->put(YEARS_URL.'/'.$year->id.'/status', ['status' => 'active']);
    school('a');
    expect($year->fresh()?->status)->toBe(AcademicYearStatus::Active);

    $this->actingAs($admin, 'web')->putJson(YEARS_URL.'/'.$year->id.'/status', ['status' => 'hilang'])
        ->assertJsonValidationErrors('status');
});

it('deletes an unused year and refuses the current one or one in use', function (): void {
    school('a');
    $unused = AcademicYear::factory()->forStartYear(2041)->create();
    $current = AcademicYear::factory()->forStartYear(2042)->current()->create();
    $used = AcademicYear::factory()->forStartYear(2043)->create();
    RegistrationWave::factory()->create(['academic_year_id' => $used->id]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $deleted = $this->actingAs($admin, 'web')->delete(YEARS_URL.'/'.$unused->id)->assertRedirect('/pengaturan/tahun-ajaran');
    expect(StaffAccounts::flash($deleted)['success'] ?? null)->toBe('Tahun ajaran sudah dihapus.');

    $refused = $this->actingAs($admin, 'web')->delete(YEARS_URL.'/'.$current->id)->assertRedirect('/pengaturan/tahun-ajaran');
    expect(StaffAccounts::flash($refused)['error'] ?? null)->toContain('sedang berjalan');

    $inUse = $this->actingAs($admin, 'web')->delete(YEARS_URL.'/'.$used->id)->assertRedirect('/pengaturan/tahun-ajaran');
    expect(StaffAccounts::flash($inUse)['error'] ?? null)->toBe('Tahun ajaran ini sudah dipakai, jadi tidak bisa dihapus. Arsipkan saja.');

    school('a');
    expect(AcademicYear::query()->pluck('id')->sort()->values()->all())->toBe([$current->id, $used->id])
        ->and(AuditLog::query()->where('auditable_id', (string) $unused->id)->where('event', AuditEvent::Deleted)->exists())->toBeTrue();

    $this->actingAs($admin, 'web')->delete(YEARS_URL.'/999999')->assertNotFound();
});
