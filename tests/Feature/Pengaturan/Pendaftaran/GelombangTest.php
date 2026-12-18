<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Gelombang" (`/pengaturan/gelombang`, `pengaturan.pendaftaran`): registration waves of one academic year (`?tahun=`,
 * the current year by default), with times typed and shown in the school's time zone, through the audited actions.
 */
const WAVES_URL = 'http://a.test/pengaturan/gelombang';

/**
 * @return array<string, mixed>
 */
function wavePageForm(AcademicYear $year, array $overrides = []): array
{
    return [
        'academic_year_id' => $year->id,
        'number' => 2,
        'name' => ['id' => 'Gelombang 2', 'en' => 'Wave 2', 'ar' => null],
        'opens_at' => '2031-02-10T08:00',
        'closes_at' => '2031-02-28T16:00',
        'quota_mode' => 'none',
        'quota' => null,
        'online_quota' => null,
        'announcement_at' => null,
        'reregistration_starts_at' => null,
        'reregistration_ends_at' => null,
        'test_schedule_pending' => false,
        'description' => ['id' => null, 'en' => null, 'ar' => null],
        'is_active' => true,
        ...$overrides,
    ];
}

function firstPageWave(AcademicYear $year): RegistrationWave
{
    return RegistrationWave::factory()->number(1)
        ->between('2031-01-01 00:00:00', '2031-01-31 00:00:00')
        ->create(['academic_year_id' => $year->id]);
}

it('shows the waves of the current year by default and another year on request', function (): void {
    school('a');
    $older = AcademicYear::factory()->forStartYear(2030)->create();
    $current = AcademicYear::factory()->forStartYear(2031)->current()->create();
    firstPageWave($current);
    RegistrationWave::factory()->number(1)->create(['academic_year_id' => $older->id, 'name' => 'Gelombang lama']);
    RegistrationWave::factory()->number(2)->create(['academic_year_id' => $older->id]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get(WAVES_URL)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/Gelombang')
            ->where('title', 'Gelombang pendaftaran')
            ->has('years', 2)
            ->where('years.0.id', $current->id)
            ->where('years.0.isCurrent', true)
            ->where('selectedYearId', $current->id)
            ->has('waves', 1)
            ->where('waves.0.number', 1)
            ->where('waves.0.status', 'not_open')
            ->where('quotaModeOptions', fn (Collection $options): bool => $options->pluck('value')->all() === array_map(
                static fn (QuotaMode $mode): string => $mode->value,
                QuotaMode::cases(),
            ))
            ->where('yearsUrl', '/pengaturan/tahun-ajaran'));

    $this->actingAs($admin, 'web')->get(WAVES_URL.'?tahun='.$older->id)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('selectedYearId', $older->id)
            ->has('waves', 2)
            ->where('waves.0.name', 'Gelombang lama'));

    $this->actingAs($admin, 'web')->get(WAVES_URL.'?tahun=999999')
        ->assertInertia(fn (Assert $page): Assert => $page->where('selectedYearId', $current->id));
});

it('shows an empty page when there is no academic year yet', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get(WAVES_URL)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('selectedYearId', null)
            ->has('years', 0)
            ->has('waves', 0));
});

it('lets only staff with the registration setting permission in', function (string $method, string $path): void {
    school('a');
    $wave = RegistrationWave::factory()->create();
    $url = 'http://a.test/'.strtr($path, ['{wave}' => (string) $wave->id]);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->call($method, $url)->assertRedirect('http://a.test/masuk');
    $this->actingAs($panitia, 'web')->call($method, $url)->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->actingAs($owner, 'web')->call($method, $url)->assertStatus($method === 'GET' ? 200 : 302);
})->with([
    'list' => ['GET', 'pengaturan/gelombang'],
    'add' => ['POST', 'pengaturan/gelombang'],
    'change' => ['PUT', 'pengaturan/gelombang/{wave}'],
    'switch' => ['PUT', 'pengaturan/gelombang/{wave}/aktif'],
    'delete' => ['DELETE', 'pengaturan/gelombang/{wave}'],
]);

it('reads and shows the times in the school time zone', function (): void {
    schoolSetting('a', 'school.timezone', 'Asia/Makassar');
    school('a');
    $year = AcademicYear::factory()->forStartYear(2031)->current()->create();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->post(WAVES_URL, wavePageForm($year, [
        'opens_at' => '2031-01-10T08:00',
        'closes_at' => '2031-01-20T17:30',
        'announcement_at' => '2031-01-25T09:00',
    ]))->assertRedirect('/pengaturan/gelombang?tahun='.$year->id);
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Gelombang sudah ditambahkan.');

    school('a');
    $wave = RegistrationWave::query()->sole();
    expect($wave->opens_at->utc()->format('Y-m-d H:i'))->toBe('2031-01-10 00:00')
        ->and($wave->closes_at->utc()->format('Y-m-d H:i'))->toBe('2031-01-20 09:30')
        ->and($wave->announcement_at?->utc()->format('Y-m-d H:i'))->toBe('2031-01-25 01:00')
        ->and($wave->name_en)->toBe('Wave 2')
        ->and(AuditLog::query()->where('auditable_type', $wave->getMorphClass())->where('auditable_id', (string) $wave->id)->where('event', AuditEvent::Created)->count())->toBe(1);

    $this->actingAs($admin, 'web')->get(WAVES_URL)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('timezone.zone', 'Asia/Makassar')
            ->where('timezone.short', 'WITA')
            ->where('waves.0.opensAt', '2031-01-10T08:00')
            ->where('waves.0.closesAt', '2031-01-20T17:30')
            ->where('waves.0.announcementAt', '2031-01-25T09:00')
            ->where('waves.0.status', 'not_open'));
});

it('shows the rule messages on the fields, the overlap on the opening time', function (): void {
    school('a');
    $year = AcademicYear::factory()->forStartYear(2031)->current()->create();
    firstPageWave($year);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->postJson(WAVES_URL, wavePageForm($year, ['opens_at' => '2031-01-20T08:00']))
        ->assertJsonValidationErrors(['opens_at' => 'Waktunya bertabrakan dengan Gelombang 1.']);
    $this->actingAs($admin, 'web')->postJson(WAVES_URL, wavePageForm($year, ['closes_at' => '2031-02-01T08:00']))
        ->assertJsonValidationErrors(['closes_at' => 'Waktu tutup harus setelah waktu buka.']);
    $this->actingAs($admin, 'web')->postJson(WAVES_URL, wavePageForm($year, ['number' => 1]))
        ->assertJsonValidationErrors(['number' => 'Gelombang 1 sudah ada di tahun ajaran ini.']);
    $this->actingAs($admin, 'web')->postJson(WAVES_URL, wavePageForm($year, ['name' => ['id' => '', 'en' => null, 'ar' => null], 'quota_mode' => 'close']))
        ->assertJsonValidationErrors(['name.id', 'quota']);
    $this->actingAs($admin, 'web')->postJson(WAVES_URL, wavePageForm($year, ['quota_mode' => 'online_limit', 'quota' => 50, 'online_quota' => 80]))
        ->assertJsonValidationErrors('online_quota');

    school('a');
    expect(RegistrationWave::query()->count())->toBe(1);
});

it('changes, switches and deletes a wave', function (): void {
    school('a');
    $year = AcademicYear::factory()->forStartYear(2031)->current()->create();
    $wave = firstPageWave($year);
    $back = '/pengaturan/gelombang?tahun='.$year->id;
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put(WAVES_URL.'/'.$wave->id, wavePageForm($year, [
        'number' => 1,
        'name' => ['id' => 'Gelombang awal', 'en' => null, 'ar' => null],
        'opens_at' => '2031-01-01T07:00',
        'closes_at' => '2031-01-31T07:00',
        'quota_mode' => 'online_limit',
        'quota' => 100,
        'online_quota' => 60,
    ]))->assertRedirect($back);

    school('a');
    $wave->refresh();
    expect($wave->name)->toBe('Gelombang awal')
        ->and($wave->quota)->toBe(100)
        ->and($wave->online_quota)->toBe(60)
        ->and($wave->quota_mode)->toBe(QuotaMode::OnlineLimit);

    $response = $this->actingAs($admin, 'web')->put(WAVES_URL.'/'.$wave->id.'/aktif', ['active' => false])->assertRedirect($back);
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Gelombang sudah dinonaktifkan.');

    $response = $this->actingAs($admin, 'web')->delete(WAVES_URL.'/'.$wave->id)->assertRedirect($back);
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Gelombang sudah dihapus.');

    school('a');
    expect(RegistrationWave::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('auditable_type', $wave->getMorphClass())->where('auditable_id', (string) $wave->id)->pluck('event')->all())
        ->toContain(AuditEvent::Updated, AuditEvent::Deleted);
});

it('refuses to switch on a wave whose time overlaps an active one', function (): void {
    school('a');
    $year = AcademicYear::factory()->forStartYear(2031)->current()->create();
    firstPageWave($year);
    $hidden = RegistrationWave::factory()->number(2)
        ->between('2031-01-15 00:00:00', '2031-02-15 00:00:00')
        ->create(['academic_year_id' => $year->id, 'is_active' => false]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->put(WAVES_URL.'/'.$hidden->id.'/aktif', ['active' => true])
        ->assertRedirect('/pengaturan/gelombang?tahun='.$year->id);

    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Waktunya bertabrakan dengan Gelombang 1. Atur supaya tidak bertabrakan.');
    school('a');
    expect($hidden->refresh()->is_active)->toBeFalse();
});
