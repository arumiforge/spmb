<?php

declare(strict_types=1);

namespace App\Modules\Tes\Card;

use App\Http\Frontend\Locales;
use App\Models\User;
use App\Modules\Kartu\Contracts\CardAttendance;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Route;

/**
 * What staff with `tes.kehadiran` see about the test after scanning a card (D-151, D-268): the applicant's own
 * session, whether they are recorded as present, and where "Catat Hadir" posts to. null while the module is off for
 * the current school or for staff without the permission. Reads the seat each time and holds no state (Octane).
 */
final readonly class StaffCardAttendance implements CardAttendance
{
    /** Attendance page of one session; the link appears once that page exists. */
    public const string SESSION_PAGE = 'tes.kehadiran.sesi';

    public const string NONE = 'none';

    public function __construct(private ModuleManager $modules, private SeatService $seats, private SchoolTime $time) {}

    public function forStaff(Registration $registration, string $token, User $user): ?array
    {
        if (! $this->modules->isEnabled(TesServiceProvider::KEY) || ! $user->can(TesServiceProvider::ATTEND)) {
            return null;
        }

        $seat = $this->seats->seatOf($registration);

        if (! $seat instanceof TestAssignment) {
            return [
                'status' => self::NONE,
                'session' => null,
                'arrivedAt' => null,
                'recordUrl' => null,
                'sessionUrl' => null,
                'scheduleUrl' => route('tes.jadwal-pendaftar', $registration, absolute: false),
            ];
        }

        $session = $seat->session;
        $attended = in_array($seat->status, [AssignmentStatus::Present, AssignmentStatus::Finished], true);
        $label = trim((string) $session->label);

        return [
            'status' => $seat->status->value,
            'session' => [
                'date' => $this->day($session->test_date),
                'time' => $this->clock($session->starts_at).'–'.$this->clock($session->ends_at),
                'room' => $session->room->name,
                'label' => $label === '' ? null : $label,
            ],
            'arrivedAt' => $attended ? $this->arrival($seat, $session) : null,
            'recordUrl' => $attended ? null : route('tes.kartu.hadir', ['token' => $token], absolute: false),
            'sessionUrl' => Route::has(self::SESSION_PAGE) && ! $session->trashed()
                ? route(self::SESSION_PAGE, ['testSession' => $session->id, 'peserta' => $registration->id], absolute: false)
                : null,
            'scheduleUrl' => null,
        ];
    }

    /** The time of arrival; with the day when it was recorded on another day than the session. */
    private function arrival(TestAssignment $seat, TestSession $session): ?string
    {
        $arrived = $seat->attended_at?->copy()->setTimezone($this->time->zone());

        if ($arrived === null) {
            return null;
        }

        $clock = $this->clock($arrived->format('H:i'));

        return $arrived->toDateString() === $session->test_date->toDateString() ? $clock : $clock.', '.$this->day($arrived);
    }

    private function day(CarbonInterface $date): string
    {
        $locale = Locales::current();

        return $date->copy()->settings(['locale' => $locale])->translatedFormat($locale === 'ar' ? 'l، j F Y' : 'l, j F Y');
    }

    /** "08.00" in Indonesian, "08:00" in the other languages. */
    private function clock(string $time): string
    {
        $clock = substr($time, 0, 5);

        return Locales::current() === Locales::DEFAULT ? str_replace(':', '.', $clock) : $clock;
    }
}
