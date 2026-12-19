<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\TestStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Staff\Changes\CancelRegistration;
use App\Modules\Pendaftaran\Staff\Changes\DeleteRegistration;
use App\Modules\Pendaftaran\Staff\Changes\RestoreRegistration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * A cancelled or deleted registration frees its test seat (D-059, D-060) through the Tes observer, without the
 * Pendaftaran actions knowing about seats; restoring does not give the seat back; with the module off nothing happens.
 */

beforeEach(function (): void {
    school('a');
});

function seatedApplicant(): Registration
{
    $registration = Applicants::registration();
    $session = TestSession::factory()->forYearOf($registration->wave)->create();
    resolve(SeatService::class)->place($registration, $session, null);

    return $registration->refresh();
}

it('frees the seat when the registration is cancelled and keeps it freed on restore', function (): void {
    $registration = seatedApplicant();
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $this->actingAs($staff);

    resolve(CancelRegistration::class)->handle($registration, 'Pindah ke sekolah lain', $staff->id);

    $change = TestScheduleChange::query()->orderByDesc('id')->first();

    expect(TestAssignment::query()->count())->toBe(0)
        ->and($change?->kind)->toBe(ScheduleChangeKind::Removed)
        ->and($change?->reason)->toBe('Pendaftaran dibatalkan')
        ->and($change?->changed_by)->toBe($staff->id)
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Unscheduled);

    resolve(RestoreRegistration::class)->handle($registration, 'Salah batal', $staff->id);

    expect(TestAssignment::query()->count())->toBe(0)
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Unscheduled);
});

it('frees the seat when the registration is deleted', function (): void {
    $registration = seatedApplicant();

    resolve(DeleteRegistration::class)->handle($registration, 'Data ganda', null);

    $change = TestScheduleChange::query()->orderByDesc('id')->first();

    expect(TestAssignment::query()->count())->toBe(0)
        ->and($change?->reason)->toBe('Pendaftaran dihapus')
        ->and($change?->changed_by)->toBeNull()
        ->and(Registration::query()->withTrashed()->find($registration->id)?->test_status)->toBe(TestStatus::Unscheduled);
});

it('keeps a seat marked present as the record of the test', function (): void {
    $registration = seatedApplicant();
    TestAssignment::query()->sole()->forceFill(['status' => AssignmentStatus::Present])->save();

    resolve(CancelRegistration::class)->handle($registration, 'Mengundurkan diri', null);

    expect(TestAssignment::query()->count())->toBe(1);
});

it('does nothing when the Tes module is off', function (): void {
    $registration = seatedApplicant();
    resolve(ModuleManager::class)->disable(TesServiceProvider::KEY);

    resolve(CancelRegistration::class)->handle($registration, 'Pindah ke sekolah lain', null);

    expect(TestAssignment::query()->count())->toBe(1)
        ->and(TestScheduleChange::query()->count())->toBe(1);
});
