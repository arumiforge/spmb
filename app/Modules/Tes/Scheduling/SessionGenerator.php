<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Sessions\SessionRules;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates many test sessions at once (D-059, D-151): every chosen weekday in the date range × every time slot × every
 * chosen room, each session with the room's capacity as its quota and the label "<prefix> <n>" (n = the slot's
 * number in the day). Holidays and slots that overlap another session in the same room (inactive ones count, D-061)
 * are skipped and listed with the reason. preview() writes nothing; create() locks the rooms, computes the same
 * preview again on fresh data (D-151) and inserts the sessions with one `sessions_generated` audit event instead of
 * one event per session. Holds no state (Octane).
 */
final readonly class SessionGenerator
{
    public const string DEFAULT_PREFIX = 'Sesi';

    public const int MAX_DAYS = 60;

    public const int MAX_SLOTS = 8;

    public const int MAX_SESSIONS = 1000;

    public function __construct(
        private SessionRules $rules,
        private AuditLogger $audit,
    ) {}

    /**
     * What create() would make.
     *
     * @return array{sessions: list<array{date: string, day: string, starts_at: string, ends_at: string, time: string, room_id: int, room: string, quota: int, label: string}>, skipped: list<array{date: string, day: string, time: string|null, room: string|null, reason: string}>, count: int, seats: int}
     */
    public function preview(GeneratorInput $input): array
    {
        $rooms = TestRoom::query()->whereKey($input->roomIds)->orderBy('sort_order')->orderBy('name')->get();
        $notes = TestHoliday::query()
            ->whereDate('date', '>=', $input->dateFrom)
            ->whereDate('date', '<=', $input->dateTo)
            ->get()
            ->mapWithKeys(static fn (TestHoliday $holiday): array => [$holiday->date->toDateString() => (string) $holiday->note]);
        $sessions = [];
        $skipped = [];

        foreach (CarbonPeriod::create($input->dateFrom, $input->dateTo) as $day) {
            /** @var CarbonInterface $day */
            $date = $day->toDateString();

            if (! in_array($day->isoWeekday(), $input->weekdays, true)) {
                continue;
            }

            if ($this->rules->isHoliday($date)) {
                $note = $notes[$date] ?? '';
                $skipped[] = [
                    'date' => $date,
                    'day' => self::dayLabel($date),
                    'time' => null,
                    'room' => null,
                    'reason' => $note === '' ? __('TesPenjadwalan.generator.skipHoliday') : __('TesPenjadwalan.generator.skipHolidayNamed', ['name' => $note]),
                ];

                continue;
            }

            foreach ($input->slots as $index => $slot) {
                foreach ($rooms as $room) {
                    $time = self::timeLabel($slot['start'], $slot['end']);

                    if ($this->rules->conflicts($date, $slot['start'], $slot['end'], $room->id)) {
                        $skipped[] = [
                            'date' => $date,
                            'day' => self::dayLabel($date),
                            'time' => $time,
                            'room' => $room->name,
                            'reason' => (string) __('TesPenjadwalan.generator.skipOverlap'),
                        ];

                        continue;
                    }

                    $sessions[] = [
                        'date' => $date,
                        'day' => self::dayLabel($date),
                        'starts_at' => $slot['start'],
                        'ends_at' => $slot['end'],
                        'time' => $time,
                        'room_id' => $room->id,
                        'room' => $room->name,
                        'quota' => $room->capacity,
                        'label' => mb_substr($input->prefix.' '.($index + 1), 0, 60),
                    ];
                }
            }
        }

        return [
            'sessions' => $sessions,
            'skipped' => $skipped,
            'count' => count($sessions),
            'seats' => array_sum(array_column($sessions, 'quota')),
        ];
    }

    /**
     * Creates the sessions of a fresh preview in one transaction and logs one `sessions_generated` event. Returns the
     * number of sessions created.
     *
     * @throws ValidationException when nothing would be created or the run is too large
     */
    public function create(GeneratorInput $input): int
    {
        return DB::connection('tenant')->transaction(function () use ($input): int {
            // Lock the rooms first, so two staff generating at once cannot book the same room twice.
            TestRoom::query()->whereKey($input->roomIds)->orderBy('id')->lockForUpdate()->get();

            $preview = $this->preview($input);
            self::assertCreatable($preview['count']);

            $now = now();
            $rows = array_map(static fn (array $session): array => [
                'academic_year_id' => $input->academicYearId,
                'wave_id' => $input->waveId,
                'test_date' => $session['date'],
                'starts_at' => $session['starts_at'].':00',
                'ends_at' => $session['ends_at'].':00',
                'room_id' => $session['room_id'],
                'quota' => $session['quota'],
                'label' => $session['label'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ], $preview['sessions']);

            foreach (array_chunk($rows, 200) as $chunk) {
                TestSession::query()->insert($chunk);
            }

            $this->audit->school(AuditEvent::SessionsGenerated, new TestSession()->getMorphClass(), null, null, [
                'count' => $preview['count'],
                'seats' => $preview['seats'],
                'date_from' => $input->dateFrom,
                'date_to' => $input->dateTo,
                'weekdays' => $input->weekdays,
                'slots' => array_map(static fn (array $slot): string => $slot['start'].'–'.$slot['end'], $input->slots),
                'rooms' => array_values(array_unique(array_column($preview['sessions'], 'room'))),
                'wave_id' => $input->waveId,
                'skipped' => count($preview['skipped']),
            ]);

            return $preview['count'];
        });
    }

    /**
     * @throws ValidationException
     */
    public static function assertCreatable(int $count): void
    {
        if ($count === 0) {
            throw ValidationException::withMessages(['date_from' => __('TesPenjadwalan.generator.nothing')]);
        }

        if ($count > self::MAX_SESSIONS) {
            throw ValidationException::withMessages(['date_to' => __('TesPenjadwalan.generator.tooMany', [
                'count' => number_format($count, 0, ',', '.'),
                'max' => number_format(self::MAX_SESSIONS, 0, ',', '.'),
            ])]);
        }
    }

    /** "Senin, 4 Januari 2027". */
    public static function dayLabel(string $date): string
    {
        return self::localised(CarbonImmutable::parse($date));
    }

    private static function localised(CarbonInterface $day): string
    {
        return $day->locale('id')->translatedFormat('l, j F Y');
    }

    /** "07.30–09.30". */
    public static function timeLabel(string $start, string $end): string
    {
        return str_replace(':', '.', substr($start, 0, 5)).'–'.str_replace(':', '.', substr($end, 0, 5));
    }
}
