<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Jadwal;

use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Support\DayLabel;
use App\Modules\Tes\Support\Input;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Kalender Tes" (`/admin/tes/kalender?bulan=YYYY-MM`, permission `tes.atur`, D-059, D-061, D-151): one month of test
 * days with their sessions and seats, the holidays of the month and the coming ones; add a holiday or a named range
 * (at most 60 days, one row per date) and delete one. A date that already has a session (active or not, as overlap
 * checks count inactive sessions, D-061) cannot become a holiday: staff delete or empty those sessions first, so no
 * session ever sits on a holiday.
 */
final class KalenderController extends JadwalController
{
    public const int RANGE_MAX = 60;

    public const int NOTE_MAX = 100;

    public const int UPCOMING_MAX = 100;

    public function index(Request $request): Response
    {
        $title = self::line('calendar.title');
        $today = now(resolve(SchoolTime::class)->zone())->toImmutable()->startOfDay();
        $month = $this->month($request->query('bulan'), $today);
        $first = $month->toDateString();
        $last = $month->endOfMonth()->toDateString();

        $days = [];
        $sessions = TestSession::query()
            ->whereDate('test_date', '>=', $first)
            ->whereDate('test_date', '<=', $last)
            ->with('room')
            ->withCount('assignments')
            ->ordered()
            ->get();

        foreach ($sessions as $session) {
            $date = $session->test_date->toDateString();
            $days[$date] ??= ['date' => $date, 'sessions' => [], 'filled' => 0, 'quota' => 0];
            $days[$date]['sessions'][] = [
                'id' => $session->id,
                'startsAt' => $session->starts_at,
                'endsAt' => $session->ends_at,
                'label' => $session->label,
                'room' => $session->room->name,
                'filled' => (int) $session->assignments_count,
                'quota' => $session->quota,
                'isActive' => $session->is_active,
            ];
            $days[$date]['filled'] += (int) $session->assignments_count;
            $days[$date]['quota'] += $session->quota;
        }

        return Inertia::render('Tes/Kalender', [
            'title' => $title,
            'description' => self::line('calendar.description'),
            'breadcrumbs' => self::crumbs($title),
            'month' => $month->format('Y-m'),
            'today' => $today->toDateString(),
            'days' => array_values($days),
            'holidays' => TestHoliday::query()
                ->whereDate('date', '>=', $first)
                ->orderBy('date')
                ->limit(self::UPCOMING_MAX)
                ->get()
                ->map(static fn (TestHoliday $holiday): array => [
                    'id' => $holiday->id,
                    'date' => $holiday->date->toDateString(),
                    'note' => $holiday->note,
                    'destroyUrl' => route('tes.kalender.destroy', $holiday, absolute: false),
                ])->all(),
            'limits' => ['rangeMax' => self::RANGE_MAX, 'noteMax' => self::NOTE_MAX],
            'urls' => [
                'previous' => route('tes.kalender', ['bulan' => $month->subMonth()->format('Y-m')], absolute: false),
                'next' => route('tes.kalender', ['bulan' => $month->addMonth()->format('Y-m')], absolute: false),
                'thisMonth' => route('tes.kalender', absolute: false),
                'store' => route('tes.kalender.store', absolute: false),
                'sessions' => route('tes.sesi', absolute: false),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return self::attempt(function () use ($request): string {
            [$from, $to, $note] = $this->input($request);
            $dates = array_map(
                static fn (CarbonInterface $date): string => $date->toDateString(),
                CarbonPeriod::create($from, $to)->toArray(),
            );

            $this->refuseDatesWithSessions($from, $to);

            $existing = TestHoliday::query()
                ->whereDate('date', '>=', $from)
                ->whereDate('date', '<=', $to)
                ->get()
                ->map(static fn (TestHoliday $holiday): string => $holiday->date->toDateString())
                ->all();
            $new = array_values(array_diff($dates, $existing));

            if ($new === []) {
                throw ValidationException::withMessages(['date' => self::line('calendar.holidaysExist')]);
            }

            DB::connection('tenant')->transaction(static function () use ($new, $note): void {
                foreach ($new as $date) {
                    TestHoliday::query()->create(['date' => $date, 'note' => $note]);
                }
            });

            return count($new) === 1
                ? self::line('calendar.holidayAdded', ['date' => DayLabel::of($new[0]), 'note' => $note])
                : self::line('calendar.holidaysAdded', ['count' => count($new), 'note' => $note]);
        }, $this->back($request));
    }

    public function destroy(Request $request, TestHoliday $testHoliday): RedirectResponse
    {
        return self::attempt(static function () use ($testHoliday): string {
            $testHoliday->delete();

            return self::line('calendar.holidayDeleted', ['date' => DayLabel::of($testHoliday->date)]);
        }, $this->back($request));
    }

    /** The month asked for (`YYYY-MM`), else the current one. */
    private function month(mixed $value, CarbonImmutable $today): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $match) === 1) {
            return $today->setDate((int) $match[1], (int) $match[2], 1);
        }

        return $today->startOfMonth();
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     *
     * @throws ValidationException
     */
    private function input(Request $request): array
    {
        $data = Validator::make($request->only(['date', 'date_to', 'note']), [
            'date' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'note' => ['required', 'string', 'max:'.self::NOTE_MAX],
        ], [
            'date.*' => self::line('calendar.dateInvalid'),
            'date_to.after_or_equal' => self::line('calendar.dateToBeforeFrom'),
            'date_to.*' => self::line('calendar.dateInvalid'),
            'note.max' => self::line('calendar.noteTooLong', ['max' => self::NOTE_MAX]),
            'note.*' => self::line('calendar.noteRequired'),
        ])->validate();

        $from = Input::string($data['date']);
        $to = is_string($data['date_to'] ?? null) && $data['date_to'] !== '' ? $data['date_to'] : $from;

        if (CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) + 1 > self::RANGE_MAX) {
            throw ValidationException::withMessages([
                'date_to' => self::line('calendar.rangeTooLong', ['max' => self::RANGE_MAX]),
            ]);
        }

        return [$from, $to, trim(Input::string($data['note']))];
    }

    /**
     * Refuses when a date of the range has sessions (inactive ones too), naming the first such date.
     *
     * @throws ValidationException
     */
    private function refuseDatesWithSessions(string $from, string $to): void
    {
        $sessions = TestSession::query()
            ->whereDate('test_date', '>=', $from)
            ->whereDate('test_date', '<=', $to)
            ->withCount('assignments')
            ->ordered()
            ->get();

        if ($sessions->isEmpty()) {
            return;
        }

        $date = $sessions->first()->test_date->toDateString();
        $onDate = $sessions->filter(static fn (TestSession $session): bool => $session->test_date->toDateString() === $date);
        $participants = Input::int($onDate->sum('assignments_count'));

        throw ValidationException::withMessages([
            'date' => $participants > 0
                ? self::line('calendar.holidayHasParticipants', ['date' => DayLabel::of($date), 'count' => $onDate->count(), 'participants' => $participants])
                : self::line('calendar.holidayHasSessions', ['date' => DayLabel::of($date), 'count' => $onDate->count()]),
        ]);
    }

    /** Back to the month the request came from (same host and path), else the current month. */
    private function back(Request $request): string
    {
        $list = route('tes.kalender', absolute: false);
        $previous = parse_url(url()->previous());

        if (! is_array($previous) || ($previous['host'] ?? null) !== $request->getHost() || ($previous['path'] ?? null) !== $list) {
            return $list;
        }

        return isset($previous['query']) ? $list.'?'.$previous['query'] : $list;
    }
}
