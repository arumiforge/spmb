<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Kehadiran;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Attendance\AttendeeLookup;
use App\Modules\Tes\Attendance\Lookup;
use App\Modules\Tes\Attendance\SessionCards;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Support\DayLabel;
use App\Modules\Tes\Support\Input;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Kehadiran Tes" (`/admin/tes/kehadiran`, permission `tes.kehadiran`; D-061): the sessions of the current year,
 * today's first, and a search that opens the session of the applicant found.
 */
final readonly class KehadiranController
{
    /** Past sessions shown at first, and added by each "Tampilkan Lebih Banyak". */
    public const int PAST_STEP = 24;

    private const int PAST_MAX = 480;

    public function __construct(private SessionCards $cards, private AttendeeLookup $lookup, private SchoolTime $time) {}

    public function index(Request $request): Response
    {
        $year = AcademicYear::current();
        $today = now($this->time->zone())->toDateString();
        $limit = clamp(Input::int($request->query('lewat'), self::PAST_STEP), self::PAST_STEP, self::PAST_MAX);
        $base = static fn () => TestSession::query()->where('academic_year_id', $year->id ?? 0)->with(['room', 'wave']);

        $upcoming = $base()->whereDate('test_date', '>=', $today)->ordered()->get();
        $past = $base()->whereDate('test_date', '<', $today)
            ->latest('test_date')->latest('starts_at')->latest('id')->limit($limit + 1)->get();
        $shownPast = $past->take($limit);
        $cards = $this->cards->for($upcoming->concat($shownPast));
        [$now, $later] = $upcoming->partition(static fn (TestSession $session): bool => $session->test_date->toDateString() === $today);
        $title = Copy::get('TesKehadiran.title');

        return Inertia::render('Tes/Kehadiran', [
            'title' => $title,
            'description' => Copy::get('TesKehadiran.subtitle'),
            'breadcrumbs' => [['label' => Copy::get('TesKehadiran.crumb')], ['label' => $title]],
            'today' => DayLabel::of($today),
            'sessions' => ['today' => self::pick($now, $cards), 'upcoming' => self::pick($later, $cards), 'past' => self::pick($shownPast, $cards)],
            'actions' => ['find' => route('tes.kehadiran.cari', absolute: false)],
            'links' => [
                'morePast' => $past->count() > $limit && $limit < self::PAST_MAX
                    ? route('tes.kehadiran', ['lewat' => $limit + self::PAST_STEP], absolute: false)
                    : null,
            ],
        ]);
    }

    /** One match opens its session with the applicant shown; several come back as a list (flash `found`). */
    public function find(Request $request): RedirectResponse
    {
        $year = AcademicYear::current();
        $found = $year instanceof AcademicYear
            ? $this->lookup->inYear(Input::string($request->input('q')), $year->id)
            : new Lookup(refusal: Copy::get('TesKehadiran.errors.findNone'));

        if ($found->refusal !== null) {
            // Without the input: a card code must not stay in the session.
            return to_route('tes.kehadiran')->withErrors(['q' => $found->refusal]);
        }

        if (count($found->matches) === 1) {
            return redirect($this->sessionUrl($found->matches[0]));
        }

        Inertia::flash('found', [
            'more' => $found->more,
            'rows' => array_map(function (Registration $match): array {
                $session = AttendeeLookup::seat($match)?->session;

                return [
                    'id' => $match->id,
                    'number' => $match->registration_number,
                    'name' => $match->student->full_name,
                    'note' => $session instanceof TestSession ? KehadiranSesiController::sessionLabel($session) : '',
                    'url' => $this->sessionUrl($match),
                ];
            }, $found->matches),
        ]);

        return to_route('tes.kehadiran');
    }

    private function sessionUrl(Registration $registration): string
    {
        return route('tes.kehadiran.sesi', [
            'testSession' => AttendeeLookup::seat($registration)->session_id ?? 0,
            'peserta' => $registration->id,
        ], absolute: false);
    }

    /**
     * The cards of these sessions, in their order.
     *
     * @param  Collection<int, TestSession>  $sessions
     * @param  array<int, array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    private static function pick(Collection $sessions, array $cards): array
    {
        return array_values($sessions->map(static fn (TestSession $session): array => $cards[$session->id])->all());
    }
}
