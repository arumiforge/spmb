<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * One applicant's test seat (`/admin/pendaftar/{registration}/tes/**`, R14) only reaches the school of the host: the
 * registration id of another school is not found, a session id of another school is refused, and nothing changes there.
 */
it('keeps each school\'s test seats to itself', function (): void {
    school('b');
    resolve(ModuleManager::class)->enable('tes');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach (['registrations', 'test_sessions'] as $table) {
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', 900000)");
    }
    $registrationB = Applicants::registration(['full_name' => 'Pendaftar Milik B']);
    [$sessionB, $freeB] = array_map(
        static fn (int $day): TestSession => TestSession::factory()->forYearOf($registrationB->wave)
            ->on(now()->addDays($day)->toDateString(), '08:00', '10:00')->create(['label' => 'Sesi Milik B']),
        [3, 4],
    );
    resolve(SeatService::class)->place($registrationB, $sessionB, null);

    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $registrationA = Applicants::registration();
    $sessionA = TestSession::factory()->forYearOf($registrationA->wave)->on(now()->addDays(3)->toDateString(), '08:00', '10:00')->create();
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $url = static fn (int $id, string $action = ''): string => "http://a.test/admin/pendaftar/{$id}/tes{$action}";
    $reason = ['reason' => 'Alasan yang cukup'];

    // B's registration does not exist on A's host.
    $this->actingAs($adminA, 'web')->get($url($registrationB->id))->assertNotFound();
    $this->actingAs($adminA, 'web')->post($url($registrationB->id, '/beri'), ['session' => $sessionA->id])->assertNotFound();
    $this->actingAs($adminA, 'web')->post($url($registrationB->id, '/pindah'), ['session' => $sessionA->id] + $reason)->assertNotFound();
    $this->actingAs($adminA, 'web')->post($url($registrationB->id, '/keluarkan'), $reason)->assertNotFound();

    // B's session does not exist for A's registration, and is not offered.
    $this->actingAs($adminA, 'web')->get($url($registrationA->id))->assertOk()
        ->assertDontSee('Milik B')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('choices', 1)->where('choices.0.id', $sessionA->id));
    $this->actingAs($adminA, 'web')->postJson($url($registrationA->id, '/beri'), ['session' => $freeB->id])
        ->assertJsonValidationErrors(['session' => trans('TesKursi.errors.sessionMissing')]);
    $this->actingAs($adminA, 'web')->post($url($registrationA->id, '/beri'), ['session' => $sessionA->id])->assertRedirect();
    $this->actingAs($adminA, 'web')->postJson($url($registrationA->id, '/pindah'), ['session' => $freeB->id] + $reason)
        ->assertJsonValidationErrors(['session' => trans('TesKursi.errors.sessionMissing')]);

    school('a');
    expect(TestAssignment::query()->sole()->session_id)->toBe($sessionA->id);

    // Removing A's seat leaves B's alone.
    School::forgetCurrent();
    $this->actingAs($adminA, 'web')->post($url($registrationA->id, '/keluarkan'), $reason)->assertRedirect();
    school('a');
    expect(TestAssignment::query()->count())->toBe(0);

    school('b');
    $seatB = TestAssignment::query()->sole();
    expect($seatB->registration_id)->toBe($registrationB->id)
        ->and($seatB->session_id)->toBe($sessionB->id)
        ->and(TestScheduleChange::query()->count())->toBe(1);
});
