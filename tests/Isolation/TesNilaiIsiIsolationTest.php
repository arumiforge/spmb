<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Tes\Models\TestResult;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/**
 * Entering scores (`/admin/tes/nilai`, its sessions and histories, R15b) only reaches the school of the host: sessions,
 * applicants and values of another school are not found, and nothing changes there.
 */
it('keeps each school\'s scores to itself', function (): void {
    school('b');
    resolve(ModuleManager::class)->enable('tes');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach (['registrations', 'test_sessions', 'test_components', 'test_results'] as $table) {
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', 900000)");
    }
    $staffB = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$sessionB, [$registrationB]] = Scores::session(1, $staffB->id);
    $sessionB->update(['label' => 'Sesi Milik B']);
    $registrationB->student->update(['full_name' => 'Pendaftar Milik B']);
    $componentB = Scores::component($sessionB, 'Komponen Milik B');
    Scores::enter($sessionB, $registrationB, [$componentB->id => '77'], $staffB->id);
    $resultB = Scores::result($registrationB, $componentB);

    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$sessionA, [$registrationA]] = Scores::session(1, $staff->id);
    $componentA = Scores::component($sessionA, 'Komponen A');
    School::forgetCurrent();

    $url = 'http://a.test/admin/tes/nilai';
    $this->actingAs($staff, 'web');

    $this->get($url)->assertOk()->assertDontSee('Milik B');
    $this->get("{$url}/sesi/{$sessionA->id}")->assertOk()->assertDontSee('Milik B');
    $this->get("{$url}/sesi/{$sessionB->id}")->assertNotFound();
    $this->get("{$url}/riwayat/{$resultB?->id}")->assertNotFound();
    $this->post("{$url}/sesi/{$sessionB->id}/simpan", ['rows' => [$registrationB->id => ['values' => [$componentB->id => '1']]]])->assertNotFound();

    // B's applicant and B's component do not exist in A's session, and nothing is stored for them.
    foreach ([[$registrationB->id, $componentA->id], [$registrationA->id, $componentB->id]] as [$registration, $component]) {
        $response = $this->post("{$url}/sesi/{$sessionA->id}/simpan", ['rows' => [$registration => ['values' => [$component => '1']]]]);
        expect(StaffAccounts::flash($response))->toHaveKey('error');
    }

    school('a');
    expect(TestResult::query()->count())->toBe(0);
    school('b');
    expect(TestResult::query()->sole()->score)->toBe('77.00');
});
