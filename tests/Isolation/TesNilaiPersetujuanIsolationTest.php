<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSummary;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/**
 * Persetujuan Nilai (`/admin/tes/nilai/persetujuan/**`, R15b) only reaches the school of the host: sessions, values and
 * applicants of another school are not found or refused, and nothing changes there.
 */
it('keeps each school\'s score approval to itself', function (): void {
    school('b');
    resolve(ModuleManager::class)->enable('tes');
    // Ids that school A does not have, so a found row on A's host could only be B's.
    foreach (['registrations', 'test_sessions', 'test_components', 'test_results'] as $table) {
        DB::connection('tenant')->statement("select setval('{$table}_id_seq', 900000)");
    }
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$sessionB, [$registrationB]] = Scores::session(1, $adminB->id);
    $registrationB->student->forceFill(['full_name' => 'Pendaftar Milik B'])->save();
    $componentB = Scores::component($sessionB, 'Nilai Milik B');
    Scores::enter($sessionB, $registrationB, [$componentB->id => '77'], $adminB->id);
    $resultB = Scores::result($registrationB, $componentB);

    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$sessionA, [$registrationA]] = Scores::session(1, $admin->id);
    $componentA = Scores::component($sessionA, 'Matematika');
    Scores::enter($sessionA, $registrationA, [$componentA->id => '80'], $admin->id);
    $resultA = Scores::result($registrationA, $componentA);
    School::forgetCurrent();

    $url = 'http://a.test/admin/tes/nilai/persetujuan';
    $a = "{$url}/sesi/{$sessionA->id}";
    $b = "{$url}/sesi/{$sessionB->id}";
    $this->actingAs($admin, 'web');

    // The list and the session know only A's sessions, applicants and components.
    $this->get($url)->assertOk()->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 1)->where('sessions.0.id', $sessionA->id));
    $this->get($a)->assertOk()->assertDontSee('Milik B')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('rows', 1)->has('components', 1));

    // B's session does not exist on A's host.
    $this->get($b)->assertNotFound();
    $this->post($b.'/setujui', ['results' => [$resultA->id]])->assertNotFound();
    $this->post($b.'/umumkan', ['results' => [$resultA->id]])->assertNotFound();
    $this->post($b.'/buka', ['results' => [$resultA->id], 'reason' => 'Angka keliru'])->assertNotFound();
    $this->post($b.'/catatan', ['registration' => $registrationA->id, 'recommendation' => 'Bagus'])->assertNotFound();

    // B's values and applicant do not exist in A's session; nothing of A changes either.
    foreach (['setujui' => [], 'umumkan' => [], 'buka' => ['reason' => 'Angka keliru']] as $action => $data) {
        $response = $this->post("{$a}/{$action}", ['results' => [$resultA->id, $resultB->id]] + $data);
        expect(StaffAccounts::flash($response))->toBe(['error' => trans('NilaiPersetujuan.errors.notInSession')]);
    }
    $response = $this->post($a.'/catatan', ['registration' => $registrationB->id, 'recommendation' => 'Bagus']);
    expect(StaffAccounts::flash($response))->toBe(['error' => trans('NilaiPersetujuan.errors.notSeated')]);

    foreach (['a', 'b'] as $slug) {
        school($slug);
        expect(TestResult::query()->sole()->status)->toBe(ResultStatus::Draft)
            ->and(TestSummary::query()->whereNotNull('recommendation')->exists())->toBeFalse();
    }
});
