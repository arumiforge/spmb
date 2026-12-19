<?php

declare(strict_types=1);

namespace App\Modules\Tes\Sessions;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Support\DayLabel;
use App\Modules\Tes\Support\Input;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Adds or changes one test session from the "Sesi Tes" form (D-059, D-061, D-064, D-151):
 *
 * - a new session belongs to the current academic year; its wave (optional) must be a wave of the session's year,
 * - the room must exist and be active (an edit may keep its inactive room),
 * - the quota defaults to the room's capacity and never drops below the seats already taken,
 * - no session on a test holiday and no overlap in the room (SessionRules, inactive sessions count),
 * - changing the date, time, room or wave of a session with participants needs `confirmed` (D-064).
 *
 * The session row is locked while saving so a seat taken at the same moment (SeatService locks the same row) is
 * counted. Audited through the model. Holds no state (Octane).
 */
final readonly class SaveSession
{
    public const int QUOTA_MAX = 999;

    public const int LABEL_MAX = 60;

    public const int NOTES_MAX = 500;

    /** Changes that move participants' schedule and so need the confirmation (D-064). */
    public const array SCHEDULE_FIELDS = ['test_date', 'starts_at', 'ends_at', 'room_id', 'wave_id'];

    public function __construct(private SessionRules $rules) {}

    /**
     * @param  array<array-key, mixed>  $input  test_date, starts_at, ends_at, room_id, quota, wave_id, label, notes,
     *                                          confirmed
     *
     * @throws ValidationException
     */
    public function handle(array $input, ?TestSession $session = null): TestSession
    {
        $data = $this->validate($input);

        return DB::connection('tenant')->transaction(function () use ($data, $session): TestSession {
            $locked = $session instanceof TestSession
                ? TestSession::query()->lockForUpdate()->findOrFail($session->id)
                : null;
            $values = $this->values($data, $locked);

            if ($locked instanceof TestSession) {
                $locked->update($values);

                return $locked;
            }

            return TestSession::query()->create($values + ['is_active' => true]);
        });
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return array{test_date: string, starts_at: string, ends_at: string, room_id: int, quota: int|null,
     *     wave_id: int|null, label: string|null, notes: string|null, confirmed: bool}
     *
     * @throws ValidationException
     */
    private function validate(array $input): array
    {
        $data = Validator::make($input, [
            'test_date' => ['required', 'date_format:Y-m-d'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room_id' => ['required', 'integer'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:'.self::QUOTA_MAX],
            'wave_id' => ['nullable', 'integer'],
            'label' => ['nullable', 'string', 'max:'.self::LABEL_MAX],
            'notes' => ['nullable', 'string', 'max:'.self::NOTES_MAX],
            'confirmed' => ['nullable', 'boolean'],
        ], [
            'test_date.*' => $this->line('errDate'),
            'starts_at.*' => $this->line('errStart'),
            'ends_at.after' => $this->line('errEndBeforeStart'),
            'ends_at.*' => $this->line('errEnd'),
            'room_id.*' => $this->line('errRoom'),
            'quota.*' => $this->line('errQuota', ['max' => self::QUOTA_MAX]),
            'wave_id.*' => $this->line('errWave'),
            'label.*' => $this->line('errLabel', ['max' => self::LABEL_MAX]),
            'notes.*' => $this->line('errNotes', ['max' => self::NOTES_MAX]),
        ])->validate();

        $text = static function (mixed $value): ?string {
            $value = is_string($value) ? trim($value) : '';

            return $value === '' ? null : $value;
        };

        return [
            'test_date' => Input::string($data['test_date']),
            'starts_at' => Input::string($data['starts_at']),
            'ends_at' => Input::string($data['ends_at']),
            'room_id' => Input::int($data['room_id']),
            'quota' => Input::intOrNull($data['quota'] ?? null),
            'wave_id' => Input::intOrNull($data['wave_id'] ?? null),
            'label' => $text($data['label'] ?? null),
            'notes' => $text($data['notes'] ?? null),
            'confirmed' => filter_var($data['confirmed'] ?? false, FILTER_VALIDATE_BOOL),
        ];
    }

    /**
     * Checks the rules against the stored data and returns the columns to save.
     *
     * @param  array{test_date: string, starts_at: string, ends_at: string, room_id: int, quota: int|null,
     *     wave_id: int|null, label: string|null, notes: string|null, confirmed: bool}  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function values(array $data, ?TestSession $session): array
    {
        $errors = [];
        $yearId = $session instanceof TestSession ? $session->academic_year_id : AcademicYear::current()?->id;

        if ($yearId === null) {
            throw ValidationException::withMessages(['row' => $this->line('noYear')]);
        }

        $room = TestRoom::query()->find($data['room_id']);

        if (! $room instanceof TestRoom) {
            $errors['room_id'] = $this->line('errRoom');
        } elseif (! $room->is_active && $room->id !== $session?->room_id) {
            $errors['room_id'] = $this->line('errRoomInactive', ['name' => $room->name]);
        }

        if ($data['wave_id'] !== null
            && ! RegistrationWave::query()->whereKey($data['wave_id'])->where('academic_year_id', $yearId)->exists()) {
            $errors['wave_id'] = $this->line('errWave');
        }

        $holiday = TestHoliday::query()->whereDate('date', $data['test_date'])->first();

        if ($holiday instanceof TestHoliday) {
            $errors['test_date'] = $this->line('errHoliday', [
                'date' => DayLabel::of($data['test_date']),
                'note' => (string) $holiday->note,
            ]);
        } elseif ($room instanceof TestRoom) {
            $other = $this->rules->conflicting(
                $data['test_date'], $data['starts_at'], $data['ends_at'], $room->id, $session?->id,
            );

            if ($other instanceof TestSession) {
                $errors['starts_at'] = $this->line('errOverlap', [
                    'room' => $room->name,
                    'time' => $other->starts_at.'–'.$other->ends_at,
                ]);
            }
        }

        $quota = $data['quota'] ?? ($room instanceof TestRoom ? $room->capacity : 1);
        $taken = $session instanceof TestSession ? $session->assignments()->count() : 0;

        if ($taken > $quota) {
            $errors['quota'] = $this->line('errQuotaBelowTaken', ['count' => $taken]);
        }

        $values = [
            'test_date' => $data['test_date'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'room_id' => $data['room_id'],
            'quota' => $quota,
            'wave_id' => $data['wave_id'],
            'label' => $data['label'],
            'notes' => $data['notes'],
        ];

        if ($session instanceof TestSession && $taken > 0 && ! $data['confirmed'] && $this->movesSchedule($session, $values)) {
            $errors['confirmed'] = $this->line('errConfirm', ['count' => $taken]);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $session instanceof TestSession ? $values : $values + ['academic_year_id' => $yearId];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function movesSchedule(TestSession $session, array $values): bool
    {
        $current = [
            'test_date' => $session->test_date->toDateString(),
            'starts_at' => $session->starts_at,
            'ends_at' => $session->ends_at,
            'room_id' => $session->room_id,
            'wave_id' => $session->wave_id,
        ];

        foreach (self::SCHEDULE_FIELDS as $field) {
            if ($current[$field] !== $values[$field]) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return Copy::get('TesJadwal.sessions.'.$key, $replace);
    }
}
