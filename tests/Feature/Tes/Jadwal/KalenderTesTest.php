<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * Kalender Tes (`/admin/tes/kalender`, `tes.atur`, R14; D-059, D-061, D-151): a month of sessions and the holidays;
 * a holiday or a named range of at most 60 days becomes one row per date; a date with sessions cannot become one.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
});

it('shows the month with its sessions and holidays', function (): void {
    TestSession::factory()->on('2027-03-10', '08:00', '10:00')->quota(20)->create(['label' => 'Sesi Pagi']);
    TestSession::factory()->on('2027-03-10', '10:00', '12:00')->quota(10)->inactive()->create();
    TestSession::factory()->on('2027-04-01', '08:00', '10:00')->create();
    TestHoliday::factory()->create(['date' => '2027-03-20', 'note' => 'Libur']);
    TestHoliday::factory()->create(['date' => '2027-02-20', 'note' => 'Lewat']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/admin/tes/kalender?bulan=2027-03')
        ->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page
            ->component('Tes/Kalender')
            ->where('month', '2027-03')
            ->has('days', 1)
            ->where('days.0.date', '2027-03-10')
            ->has('days.0.sessions', 2)
            ->where('days.0.sessions.0.label', 'Sesi Pagi')
            ->where('days.0.quota', 30)
            ->has('holidays', 1)
            ->where('holidays.0.note', 'Libur')
            ->where('urls.previous', '/admin/tes/kalender?bulan=2027-02')
            ->where('urls.next', '/admin/tes/kalender?bulan=2027-04'));
});

it('falls back to the current month for a wrong month', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/admin/tes/kalender?bulan=2027-13')
        ->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page->where('month', now()->format('Y-m')));
});

it('adds a holiday range as one row per date and skips dates already marked', function (): void {
    TestHoliday::factory()->create(['date' => '2027-03-11', 'note' => 'Lama']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $response = $this->actingAs($admin, 'web')->post('http://a.test/admin/tes/kalender/libur', [
        'date' => '2027-03-10',
        'date_to' => '2027-03-13',
        'note' => 'Ujian sekolah',
    ])->assertRedirect('/admin/tes/kalender');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBeString();

    school('a');
    expect(TestHoliday::query()->orderBy('date')->get()->map(
        static fn (TestHoliday $holiday): string => $holiday->date->toDateString().' '.$holiday->note,
    )->all())->toBe([
        '2027-03-10 Ujian sekolah',
        '2027-03-11 Lama',
        '2027-03-12 Ujian sekolah',
        '2027-03-13 Ujian sekolah',
    ]);
});

it('refuses ranges that are too long, reversed, or already marked', function (): void {
    TestHoliday::factory()->create(['date' => '2027-03-11']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();
    $url = 'http://a.test/admin/tes/kalender/libur';

    $this->actingAs($admin, 'web')->postJson($url, ['date' => '2027-03-01', 'date_to' => '2027-04-30', 'note' => 'Panjang'])
        ->assertJsonValidationErrors(['date_to' => 'Rentang hari libur paling lama 60 hari.']);
    $this->actingAs($admin, 'web')->postJson($url, ['date' => '2027-03-01', 'date_to' => '2027-04-29', 'note' => 'Pas'])
        ->assertRedirect();
    $this->actingAs($admin, 'web')->postJson($url, ['date' => '2027-03-10', 'date_to' => '2027-03-09', 'note' => 'Terbalik'])
        ->assertJsonValidationErrors(['date_to']);
    $this->actingAs($admin, 'web')->postJson($url, ['date' => '2027-03-11', 'note' => 'Ulang'])
        ->assertJsonValidationErrors(['date']);
    $this->actingAs($admin, 'web')->postJson($url, ['date' => 'besok', 'note' => ''])
        ->assertJsonValidationErrors(['date', 'note']);

    expect(school('a')->execute(static fn (): int => TestHoliday::query()->count()))->toBe(60);
});

it('refuses a date that already has sessions, inactive and empty ones too', function (): void {
    TestSession::factory()->on('2027-03-10', '08:00', '10:00')->inactive()->create();
    $registration = Applicants::registration();
    $full = TestSession::factory()->forYearOf($registration->wave)->on('2027-03-12', '08:00', '10:00')->create();
    resolve(SeatService::class)->place($registration, $full, null);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();
    $url = 'http://a.test/admin/tes/kalender/libur';

    $empty = $this->actingAs($admin, 'web')->postJson($url, ['date' => '2027-03-09', 'date_to' => '2027-03-11', 'note' => 'Libur'])
        ->assertJsonValidationErrors(['date']);
    expect($empty->json('errors.date.0'))->toContain('Hapus sesi itu dulu');
    $used = $this->actingAs($admin, 'web')->postJson($url, ['date' => '2027-03-12', 'note' => 'Libur'])
        ->assertJsonValidationErrors(['date']);
    expect($used->json('errors.date.0'))->toContain('dengan 1 peserta');

    expect(school('a')->execute(static fn (): int => TestHoliday::query()->count()))->toBe(0);
});

it('deletes a holiday', function (): void {
    $holiday = TestHoliday::factory()->create(['date' => '2027-03-10']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->from('http://a.test/admin/tes/kalender?bulan=2027-03')
        ->delete('http://a.test/admin/tes/kalender/libur/'.$holiday->id)
        ->assertRedirect('/admin/tes/kalender?bulan=2027-03');

    expect(school('a')->execute(static fn (): int => TestHoliday::query()->count()))->toBe(0);
});

it('is only for staff who manage tests', function (SchoolRole $role, int $status): void {
    $user = StaffAccounts::make($role);
    School::forgetCurrent();

    $this->actingAs($user, 'web')->get('http://a.test/admin/tes/kalender')->assertStatus($status);
    $this->actingAs($user, 'web')->postJson('http://a.test/admin/tes/kalender/libur', ['date' => '2027-03-10', 'note' => 'X'])
        ->assertStatus($status === 200 ? 302 : $status);
})->with([
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'panitia' => [SchoolRole::Panitia, 403],
    'petugas tes' => [SchoolRole::PetugasTes, 403],
]);

it('is not there while the module is off', function (): void {
    resolve(ModuleManager::class)->disable('tes');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/admin/tes/kalender')->assertNotFound();
});
