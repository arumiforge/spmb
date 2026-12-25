<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Kehadiran;

use App\Models\User;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Attendance\ArrivalCheck;
use App\Modules\Tes\Attendance\CardPhoto;
use App\Modules\Tes\Attendance\SessionCards;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Participants\ParticipantFilters;
use App\Modules\Tes\Participants\ParticipantQuery;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Seats\SeatService;
use Illuminate\Support\Facades\Route;

/** Props of the attendance page of one session: facts, counts, roster in seat order and the applicant shown. */
final readonly class KehadiranSesiPresenter
{
    public function __construct(
        private SessionCards $cards,
        private SeatService $seats,
        private ArrivalCheck $arrival,
        private CardPhoto $photos,
        private SchoolTime $time,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function props(TestSession $session, ?int $shownId, User $staff): array
    {
        $session->loadMissing(['room', 'wave'])->loadCount('assignments');
        $card = $this->cards->for(collect([$session]))[$session->id];
        $name = $session->label ?? $session->room->name;
        $action = static fn (string $route): string => route('tes.kehadiran.'.$route, $session, absolute: false);

        return [
            'title' => Copy::get('TesKehadiran.sessionTitle', ['name' => $name]),
            'description' => implode(' · ', array_filter([
                KehadiranSesiController::sessionLabel($session), $session->room->location,
            ])),
            'breadcrumbs' => [
                ['label' => Copy::get('TesKehadiran.crumb')],
                ['label' => Copy::get('TesKehadiran.title'), 'url' => route('tes.kehadiran', absolute: false)],
                ['label' => $name],
            ],
            'session' => [...$card, 'full' => $session->isFull()],
            'roster' => ParticipantQuery::seated($session->academic_year_id, new ParticipantFilters(sessionId: $session->id))
                ->with(['registration.student', 'registration.classType'])
                ->get()
                ->map(fn (TestAssignment $seat): array => $this->person($seat->registration, $seat))
                ->all(),
            'shown' => $shownId === null ? null : $this->shown($shownId, $session, $staff),
            'abilities' => ['manage' => $staff->can(TesServiceProvider::MANAGE)],
            'actions' => [
                'scan' => $action('pindai'),
                'record' => $action('catat'),
                'remaining' => $action('sisa'),
                'move' => $action('pindah'),
                'sheet' => Route::has('tes.daftar-hadir') ? route('tes.daftar-hadir', ['testSession' => $session->id], absolute: false) : null,
            ],
        ];
    }

    /**
     * The applicant in the scan panel, or null when the registration is gone, cancelled or of another year.
     *
     * @return array<string, mixed>|null
     */
    private function shown(int $registrationId, TestSession $session, User $staff): ?array
    {
        $registration = Registration::query()
            ->where('academic_year_id', $session->academic_year_id)
            ->whereNot('status', RegistrationStatus::Cancelled)
            ->with(['student', 'classType'])
            ->find($registrationId);

        if (! $registration instanceof Registration) {
            return null;
        }

        $seat = $this->seats->seatOf($registration);
        $here = $seat instanceof TestAssignment && $seat->session_id === $session->id;
        $name = ['name' => $registration->student->full_name];

        return [
            ...$this->person($registration, $here ? $seat : null),
            'state' => $here ? 'here' : ($seat instanceof TestAssignment ? 'elsewhere' : 'unscheduled'),
            'photo' => $this->photos->of($registration) instanceof StudentDocumentVersion
                ? route('tes.kehadiran.foto', ['testSession' => $session->id, 'registration' => $registration->id], absolute: false)
                : null,
            'message' => $here ? null : Copy::get($seat instanceof TestAssignment ? 'TesKehadiran.scanElsewhere' : 'TesKehadiran.scanUnscheduled', $name),
            'other' => ! $here && $seat instanceof TestAssignment ? [
                'label' => Copy::get('TesKehadiran.scheduledAt', ['session' => KehadiranSesiController::sessionLabel($seat->session)]),
                'url' => route('tes.kehadiran.sesi', ['testSession' => $seat->session_id, 'peserta' => $registration->id], absolute: false),
            ] : null,
            'obstacle' => $here ? null : $this->arrival->obstacle($registration, $seat, $session, $staff),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function person(Registration $registration, ?TestAssignment $seat): array
    {
        return [
            'id' => $registration->id,
            'number' => $registration->registration_number,
            'name' => $registration->student->full_name,
            'className' => $registration->classType?->name,
            'seat' => $seat?->seat_number,
            'status' => $seat?->status->value,
            'attendedAt' => $this->time->local($seat?->attended_at, 'H:i'),
        ];
    }
}
