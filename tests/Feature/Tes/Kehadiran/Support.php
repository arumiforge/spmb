<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/** Helpers of the "Kehadiran Tes" tests. The clock stands at Wednesday 10 March 2027, 10.00 school time. */
const KH_TODAY = '2027-03-10';

function khSession(Registration $registration, string $date = KH_TODAY, int $quota = 5, string $label = 'Sesi Satu', string $start = '09:00', string $end = '11:00'): TestSession
{
    return TestSession::factory()->forYearOf($registration->wave)->on($date, $start, $end)->quota($quota)->create(['label' => $label]);
}

function khPlace(Registration $registration, TestSession $session, AssignmentStatus $status = AssignmentStatus::Pending): TestAssignment
{
    $seat = resolve(SeatService::class)->place($registration, $session, null, ScheduleChangeKind::Allocated, allowFull: true);
    $seat->forceFill(['status' => $status])->save();

    return $seat;
}

/**
 * @param  array<string, mixed>  $data
 */
function khPost(User $staff, string $path, array $data = []): TestResponse
{
    School::forgetCurrent();

    $response = test()->actingAs($staff, 'web')->from('http://a.test/admin/tes/kehadiran')->post('http://a.test/admin/tes/kehadiran/'.$path, $data);
    school('a');
    // Switching schools drops the session store (D-166); the assertions read the one of the request.
    app()->instance('session.store', $response->baseRequest->session());

    return $response;
}

function khGet(User $staff, string $path = ''): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->get('http://a.test/admin/tes/kehadiran'.$path);
    school('a');

    return $response;
}

/** @return array<string, mixed> */
function khProps(TestResponse $response): array
{
    $props = [];
    $response->assertOk()->assertInertia(static function (Assert $page) use (&$props): Assert {
        $props = $page->toArray()['props'];

        return $page;
    });

    return $props;
}

function khPath(TestSession $session, ?Registration $shown = null): string
{
    return '/admin/tes/kehadiran/sesi/'.$session->id.($shown instanceof Registration ? '?peserta='.$shown->id : '');
}

function khStatus(Registration $registration): ?AssignmentStatus
{
    return khSeat($registration)?->status;
}

function khSeat(Registration $registration): ?TestAssignment
{
    return TestAssignment::query()->where('registration_id', $registration->id)->first();
}
