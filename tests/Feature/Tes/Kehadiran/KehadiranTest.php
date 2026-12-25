<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Http\Controllers\Kehadiran\KehadiranController;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

/*
 * "Kehadiran Tes" (`/admin/tes/kehadiran`, R15a; D-061): the session list and the search over all sessions.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    resolve(ModuleManager::class)->enable(KartuServiceProvider::KEY);
    $this->travelTo(Date::parse(KH_TODAY.' 03:00', 'UTC'));
    $this->budi = Applicants::registration(['full_name' => 'Budi Contoh']);
    $this->staff = StaffAccounts::make(SchoolRole::Panitia);
});

it('lists the sessions of today, later and before with state and counts', function (): void {
    $now = khSession($this->budi);
    $ended = khSession($this->budi, label: 'Pagi', start: '07:00', end: '08:00');
    $tomorrow = khSession($this->budi, '2027-03-11');
    $older = khSession($this->budi, '2027-03-08');
    $yesterday = khSession($this->budi, '2027-03-09');
    khPlace($this->budi, $now, AssignmentStatus::Present);
    $cancelled = Applicants::registration([], [], $this->budi->wave, $this->budi->classType);
    khPlace($cancelled, $now);
    $cancelled->forceFill(['status' => RegistrationStatus::Cancelled])->save();

    $props = khProps(khGet($this->staff));

    expect(array_column($props['sessions']['today'], 'id'))->toBe([$ended->id, $now->id])
        ->and(array_column($props['sessions']['today'], 'state'))->toBe(['ended', 'now'])
        ->and($props['sessions']['today'][1]['counts'])->toBe(['seated' => 1, 'present' => 1, 'absent' => 0, 'finished' => 0, 'pending' => 0])
        ->and($props['sessions']['today'][1]['url'])->toBe(khPath($now))
        ->and(array_column($props['sessions']['upcoming'], 'id'))->toBe([$tomorrow->id])
        ->and(array_column($props['sessions']['past'], 'id'))->toBe([$yesterday->id, $older->id])
        ->and($props['links']['morePast'])->toBeNull();
});

it('shows past sessions in steps, with the same number of queries', function (): void {
    foreach (range(1, KehadiranController::PAST_STEP + 1) as $day) {
        khSession($this->budi, Date::parse(KH_TODAY)->subDays($day)->toDateString());
    }

    $props = khProps(khGet($this->staff));
    expect($props['sessions']['past'])->toHaveCount(KehadiranController::PAST_STEP)
        ->and($props['links']['morePast'])->toBe('/admin/tes/kehadiran?lewat='.(KehadiranController::PAST_STEP * 2));

    $more = khProps(khGet($this->staff, '?lewat='.(KehadiranController::PAST_STEP * 2)));
    expect($more['sessions']['past'])->toHaveCount(KehadiranController::PAST_STEP + 1)
        ->and($more['links']['morePast'])->toBeNull();
});

it('opens the session of the one person found by number, name or card', function (string $by): void {
    $session = khSession($this->budi, '2027-03-12');
    khPlace($this->budi, $session);
    $input = match ($by) {
        'number' => mb_strtolower($this->budi->registration_number),
        'name' => 'budi cont',
        'card' => 'http://a.test/kartu/'.resolve(CardTokenService::class)->tokenFor($this->budi)->token,
    };

    khPost($this->staff, 'cari', ['q' => $input])->assertRedirect(khPath($session, $this->budi));
})->with(['number', 'name', 'card']);

it('gives a list when several people match, today first', function (): void {
    khPlace($this->budi, khSession($this->budi, '2027-03-09'));
    $other = Applicants::registration(['full_name' => 'Budiman Contoh'], [], $this->budi->wave, $this->budi->classType);
    $today = khSession($this->budi);
    khPlace($other, $today);

    $response = khPost($this->staff, 'cari', ['q' => 'budi'])->assertRedirect('/admin/tes/kehadiran')->assertInertiaFlash('found.more', false);
    $response->assertInertiaFlash('found.rows.0.name', 'Budiman Contoh')
        ->assertInertiaFlash('found.rows.0.note', 'Rabu, 10 Maret 2027, 09:00–11:00 · '.$today->room->name)
        ->assertInertiaFlash('found.rows.0.url', khPath($today, $other))
        ->assertInertiaFlash('found.rows.1.id', $this->budi->id);
});

it('refuses with a friendly text and keeps nothing of the input', function (string $input, string $text, array $replace = []): void {
    khSession($this->budi);
    khPost($this->staff, 'cari', ['q' => $input])
        ->assertRedirect('/admin/tes/kehadiran')
        ->assertSessionHasErrors(['q' => trans('TesKehadiran.errors.'.$text, $replace)])
        ->assertSessionMissing('_old_input');
})->with([
    'empty' => ['  ', 'findRequired'],
    'too short' => ['bu', 'findShort'],
    'nobody' => ['Tidak Ada', 'findNone'],
    'without a seat' => ['Budi Contoh', 'findNone'],
    'unknown card' => ['http://a.test/kartu/'.str_repeat('x', 32), 'scanInvalid'],
    'too long' => [str_repeat('a', 400), 'findNone'],
]);

it('says so when the number belongs to someone without a seat', function (): void {
    khPost($this->staff, 'cari', ['q' => $this->budi->registration_number])
        ->assertSessionHasErrors(['q' => trans('TesKehadiran.errors.scanUnscheduled', ['name' => 'Budi Contoh'])]);
});

it('never finds anyone by NIK or NISN', function (): void {
    $student = Applicants::registration(['full_name' => 'Citra Contoh', 'nik' => '3319012345670001', 'nisn' => '0098765432'], [], $this->budi->wave, $this->budi->classType);
    khPlace($student, khSession($this->budi));

    foreach (['3319012345670001', '0098765432'] as $identity) {
        khPost($this->staff, 'cari', ['q' => $identity])->assertSessionHasErrors('q');
    }

    khGet($this->staff)->assertDontSee('3319012345670001')->assertDontSee('0098765432');
});

it('opens for staff who record attendance only', function (SchoolRole $role, int $status): void {
    $staff = StaffAccounts::make($role);
    khGet($staff)->assertStatus($status);
    khPost($staff, 'cari', ['q' => ''])->assertStatus($status === 200 ? 302 : $status);
})->with([
    'panitia' => [SchoolRole::Panitia, 200],
    'petugas tes' => [SchoolRole::PetugasTes, 200],
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'pimpinan' => [SchoolRole::Pimpinan, 403],
    'bendahara' => [SchoolRole::Bendahara, 403],
]);

it('sends guests to the login page', function (): void {
    $this->get('http://a.test/admin/tes/kehadiran')->assertRedirectContains('/masuk');
    $this->post('http://a.test/admin/tes/kehadiran/cari', ['q' => 'budi'])->assertRedirectContains('/masuk');
});

it('counts in a fixed number of queries however many sessions there are', function (): void {
    $count = function (): int {
        DB::connection('tenant')->flushQueryLog();
        DB::connection('tenant')->enableQueryLog();
        khGet($this->staff)->assertOk();

        return count(DB::connection('tenant')->getQueryLog());
    };
    khPlace($this->budi, khSession($this->budi));
    $count();
    $one = $count();
    foreach (range(1, 6) as $day) {
        khSession($this->budi, Date::parse(KH_TODAY)->addDays($day)->toDateString());
    }

    expect($count())->toBeLessThanOrEqual($one)->and(TestSession::query()->count())->toBe(7);
});
