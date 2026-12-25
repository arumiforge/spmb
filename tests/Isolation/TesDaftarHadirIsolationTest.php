<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Tes\Enums\AssignmentStatus;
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

/** "Catat Hadir" on a scanned card (R15a): a card of school B means nothing on the host of school A. */
it('records nothing for a card of another school', function (): void {
    school('b');
    resolve(ModuleManager::class)->enable('tes');
    $registrationB = Applicants::registration(['full_name' => 'Pendaftar Milik B']);
    resolve(SeatService::class)->place($registrationB, TestSession::factory()->forYearOf($registrationB->wave)->create(), null);
    $tokenB = resolve(CardTokenService::class)->tokenFor($registrationB)->token;

    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $registrationA = Applicants::registration();
    resolve(SeatService::class)->place($registrationA, TestSession::factory()->forYearOf($registrationA->wave)->create(), null);
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($adminA, 'web')->post("http://a.test/admin/tes/kartu/{$tokenB}/hadir")->assertNotFound();

    school('a');
    expect(resolve(SeatService::class)->seatOf($registrationA)->status)->toBe(AssignmentStatus::Pending);
    school('b');
    expect(resolve(SeatService::class)->seatOf($registrationB)->status)->toBe(AssignmentStatus::Pending);
});
