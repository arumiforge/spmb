<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/** The attendance sheet (R15a) only reaches the school of the host. */
it('prints no attendance sheet of another school', function (): void {
    FakePdfDriver::bind();
    school('b');
    resolve(ModuleManager::class)->enable('tes');
    // An id that school A does not have, so a sheet on A's host could only be B's.
    DB::connection('tenant')->statement("select setval('test_sessions_id_seq', 900000)");
    $registrationB = Applicants::registration(['full_name' => 'Pendaftar Milik B']);
    $sessionB = TestSession::factory()->forYearOf($registrationB->wave)->create();
    resolve(SeatService::class)->place($registrationB, $sessionB, null);

    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $sessionA = TestSession::factory()->forYearOf(Applicants::registration()->wave)->create();
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $url = static fn (int $id): string => "http://a.test/admin/tes/sesi/{$id}/daftar-hadir";
    $this->actingAs($adminA, 'web')->get($url($sessionB->id))->assertNotFound();
    $this->actingAs($adminA, 'web')->get($url($sessionA->id))->assertOk();
});
