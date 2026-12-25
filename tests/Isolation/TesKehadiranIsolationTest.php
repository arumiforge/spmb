<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * Attendance (`/admin/tes/kehadiran/**`, R15a) only reaches the school of the host: sessions, applicants, names,
 * numbers, card codes and photos of another school are not found, and nothing changes there.
 */
it('keeps each school\'s attendance to itself', function (): void {
    school('b');
    $modules = resolve(ModuleManager::class);
    $modules->enable('tes');
    $modules->enable('kartu');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach (['registrations', 'test_sessions'] as $table) {
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', 900000)");
    }
    $registrationB = Applicants::registration(['full_name' => 'Pendaftar Milik B'], ['registration_number' => 'B-2027-7777']);
    $sessionB = TestSession::factory()->forYearOf($registrationB->wave)->on(now()->toDateString(), '08:00', '10:00')->create(['label' => 'Sesi Milik B']);
    resolve(SeatService::class)->place($registrationB, $sessionB, null);
    $cardB = resolve(CardTokenService::class)->tokenFor($registrationB)->token;

    school('a');
    $modules = resolve(ModuleManager::class);
    $modules->enable('tes');
    $modules->enable('kartu');
    $registrationA = Applicants::registration();
    $sessionA = TestSession::factory()->forYearOf($registrationA->wave)->on(now()->toDateString(), '08:00', '10:00')->create();
    resolve(SeatService::class)->place($registrationA, $sessionA, null);
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $url = 'http://a.test/admin/tes/kehadiran';
    $a = "{$url}/sesi/{$sessionA->id}";
    $b = "{$url}/sesi/{$sessionB->id}";
    $this->actingAs($staff, 'web');

    // The list and the search know only A's sessions and applicants.
    $this->get($url)->assertOk()->assertDontSee('Milik B');
    foreach (['Pendaftar Milik B', 'B-2027-7777', $cardB, 'http://a.test/kartu/'.$cardB] as $input) {
        foreach ([[$url.'/cari', 'q'], [$a.'/pindai', 'kode']] as [$address, $field]) {
            $response = $this->post($address, [$field => $input])->assertRedirect();
            expect($response->headers->get('Location'))->not->toContain('peserta')
                ->and($response->baseRequest->session()->get('errors')['default']['messages'] ?? [])->toHaveKey($field);
        }
    }

    // B's session does not exist on A's host.
    $this->get($b)->assertNotFound();
    $this->get("{$b}/foto/{$registrationA->id}")->assertNotFound();
    $this->post($b.'/pindai', ['kode' => $registrationA->registration_number])->assertNotFound();
    $this->post($b.'/catat', ['registration' => $registrationA->id, 'status' => 'present'])->assertNotFound();
    $this->post($b.'/sisa')->assertNotFound();
    $this->post($b.'/pindah', ['registration' => $registrationA->id])->assertNotFound();

    // B's applicant does not exist in A's session.
    $this->get("{$a}?peserta={$registrationB->id}")->assertOk()->assertDontSee('Milik B')
        ->assertInertia(static fn (Assert $page): Assert => $page->where('shown', null)->has('roster', 1));
    $this->get("{$a}/foto/{$registrationB->id}")->assertNotFound();
    foreach (['catat' => ['status' => 'present'], 'pindah' => ['allow_full' => true]] as $action => $data) {
        $response = $this->post("{$a}/{$action}", ['registration' => $registrationB->id] + $data);
        expect(StaffAccounts::flash($response))->toBe(['error' => trans('TesKursi.errors.registrationMissing')]);
    }

    // Marking the rest absent in A leaves B alone.
    $this->travelTo(now()->addDay());
    $this->post($a.'/sisa')->assertRedirect();
    school('a');
    expect(TestAssignment::query()->sole()->status)->toBe(AssignmentStatus::Absent);

    school('b');
    $seatB = TestAssignment::query()->sole();
    expect($seatB->status)->toBe(AssignmentStatus::Pending)->and($seatB->session_id)->toBe($sessionB->id);
});
