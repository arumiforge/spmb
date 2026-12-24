<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\JadwalPendaftar;

use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Seats\SeatService;
use App\Modules\Tes\Seats\SessionChoices;
use App\Modules\Tes\Support\DayLabel;
use Illuminate\Support\Facades\Route;

/**
 * Props of the page "Jadwal Tes" of one applicant. Only the name, number, class and wave of the applicant (staff of
 * the test do not need the family data). Links to pages of the module that do not exist (yet) are null.
 */
final readonly class JadwalPendaftarPresenter
{
    public const int HISTORY_LIMIT = 50;

    public function __construct(private SeatService $seats, private SessionChoices $choices, private SchoolTime $time) {}

    /**
     * @return array<string, mixed>
     */
    public function props(Registration $registration, User $staff): array
    {
        $registration->loadMissing(['student', 'classType', 'wave']);
        $title = Copy::get('TesJadwalPendaftar.title');
        $manages = $staff->can(TesServiceProvider::MANAGE);
        $cancelled = $registration->status === RegistrationStatus::Cancelled;
        $seat = $this->seats->seatOf($registration);
        $changeable = ! $cancelled && (! $seat instanceof TestAssignment || $seat->isMovable());
        $detail = $staff->can('pendaftar.view') ? $this->link('pendaftar.show', ['registration' => $registration->id]) : null;
        $number = $registration->registration_number;

        return [
            'title' => $title,
            'description' => Copy::get('TesJadwalPendaftar.description'),
            'breadcrumbs' => [
                ['label' => Copy::get('TesJadwalPendaftar.crumb')],
                ['label' => $registration->student->full_name, ...($detail === null ? [] : ['url' => $detail])],
                ['label' => $title],
            ],
            'applicant' => [
                'name' => $registration->student->full_name,
                'number' => $number,
                'className' => $registration->classType?->name,
                'waveName' => $registration->wave?->name,
                'cancelled' => $cancelled,
            ],
            'seat' => $seat instanceof TestAssignment ? $this->seat($seat) : null,
            'canManage' => $manages,
            'choices' => $changeable ? array_values($this->choices->for($registration, $seat, $manages)->map($this->choice(...))->all()) : [],
            'reason' => ['min' => JadwalPendaftarController::REASON_MIN, 'max' => JadwalPendaftarController::REASON_MAX],
            'history' => $this->history($registration),
            'actions' => [
                'assign' => $changeable && ! $seat instanceof TestAssignment ? $this->action('beri', $registration) : null,
                'move' => $changeable && $seat instanceof TestAssignment ? $this->action('pindah', $registration) : null,
                'remove' => $changeable && $seat instanceof TestAssignment ? $this->action('keluarkan', $registration) : null,
            ],
            'links' => [
                'registration' => $detail,
                // Peserta Tes lists applicants without a seat apart, and cancelled ones not at all.
                'participants' => $cancelled ? null : $this->link('tes.peserta', [
                    'cari' => $number,
                    ...($seat instanceof TestAssignment ? [] : ['jadwal' => 'belum']),
                ]),
                'changes' => $this->link('tes.riwayat-jadwal', ['q' => $number]),
                'sessions' => $manages ? $this->link('tes.sesi') : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function seat(TestAssignment $seat): array
    {
        return [
            ...$this->session($seat->session),
            'seatNumber' => $seat->seat_number,
            'status' => $seat->status->value,
            'statusLabel' => $seat->status->label(),
            'movable' => $seat->isMovable(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function choice(TestSession $session): array
    {
        return [
            'id' => $session->id,
            ...$this->session($session),
            'quota' => $session->quota,
            'free' => $session->freeSeats(),
            'full' => $session->isFull(),
        ];
    }

    /**
     * @return array{date: string, time: string, label: string|null, room: string, location: string|null, past: bool}
     */
    private function session(TestSession $session): array
    {
        return [
            'date' => DayLabel::of($session->test_date),
            'time' => $session->starts_at.'–'.$session->ends_at,
            'label' => $session->label,
            'room' => $session->room->name,
            'location' => $session->room->location,
            'past' => $session->isPast(),
        ];
    }

    /**
     * Newest first; `by` is null when the system did it (automatic allocation).
     *
     * @return list<array<string, mixed>>
     */
    private function history(Registration $registration): array
    {
        return array_values(TestScheduleChange::query()
            ->where('registration_id', $registration->id)
            ->with(['fromSession.room', 'toSession.room', 'changer'])
            ->latest('created_at')
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get()
            ->map(fn (TestScheduleChange $change): array => [
                'id' => $change->id,
                'title' => $change->kind->label(),
                'at' => DayLabel::of($change->created_at->toImmutable()->setTimezone($this->time->zone()))
                    .', '.$this->time->local($change->created_at, 'H:i'),
                'by' => $change->changer?->name,
                'from' => $this->line($change->fromSession),
                'to' => $this->line($change->toSession),
                'reason' => $change->reason,
            ])
            ->all());
    }

    private function line(?TestSession $session): ?string
    {
        if (! $session instanceof TestSession) {
            return null;
        }

        $parts = $this->session($session);

        return implode(', ', array_filter([$parts['date'], $parts['time'], $parts['label'], $parts['room']]));
    }

    private function action(string $name, Registration $registration): string
    {
        return route('tes.jadwal-pendaftar.'.$name, $registration, absolute: false);
    }

    /**
     * @param  array<string, int|string>  $parameters
     */
    private function link(string $name, array $parameters = []): ?string
    {
        return Route::has($name) ? route($name, $parameters, absolute: false) : null;
    }
}
