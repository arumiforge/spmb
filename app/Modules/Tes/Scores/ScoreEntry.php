<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestResultVersion;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves the score sheet of one test session as drafts (`nilai.input`; D-123, D-155). All or nothing: one wrong value
 * refuses the whole save, with a message per field on `rows.<registration>.values.<component>`,
 * `rows.<registration>.note` or `rows.<registration>`.
 *
 * Only applicants recorded present or finished in this session get values, only for active components of its year, and
 * only drafts change. The caller sends just the fields staff changed, so two people filling one session do not undo
 * each other. An empty value clears a draft. Every changed result gets a version (TestResultVersion), every changed
 * applicant one audit event `score_entered`. Holds no state (Octane).
 */
final readonly class ScoreEntry
{
    public const int NOTE_MAX = 255;

    public function __construct(private ScoreSummaries $summaries, private AuditLogger $audit) {}

    /**
     * @param  array<array-key, mixed>  $rows  registration id => ['values' => [component id => typed value], 'note' => text];
     *                                         both keys are optional
     *
     * @throws ValidationException
     */
    public function save(TestSession $session, array $rows, int $by): ScoreEntrySaved
    {
        $typed = $this->read($rows);

        return DB::connection('tenant')->transaction(function () use ($session, $typed, $by): ScoreEntrySaved {
            ScoreLocks::shareYear($session->academic_year_id);

            $ids = array_keys($typed);
            $registrations = ScoreLocks::registrations($ids);
            $seats = TestAssignment::query()->whereIn('registration_id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('registration_id');
            $components = TestComponent::query()->ofYear($session->academic_year_id)->where('is_active', true)->get()->keyBy('id');
            $results = $this->results($ids);

            $errors = [];
            $changes = [];

            foreach ($typed as $id => $row) {
                $refusal = $this->refusal($session, $registrations->get($id), $seats->get($id));

                if ($refusal !== null) {
                    $errors['rows.'.$id] = $this->message($refusal);

                    continue;
                }

                $values = [];

                foreach ($row['values'] as $componentId => $text) {
                    $component = $components->get($componentId);
                    $result = $results[$id][$componentId] ?? null;
                    $value = $component instanceof TestComponent ? $this->value($component, $text) : $this->message('component');

                    if (is_string($value)) {
                        $errors['rows.'.$id.'.values.'.$componentId] = $value;
                    } elseif ($value !== ['score' => $result?->score, 'grade' => $result?->grade]) {
                        if ($result instanceof TestResult && $result->status !== ResultStatus::Draft) {
                            $errors['rows.'.$id.'.values.'.$componentId] = $this->message('locked');
                        } else {
                            $values[$componentId] = $value;
                        }
                    }
                }

                $change = $this->withNote($results[$id] ?? [], $values, $row['note']);

                if (is_string($change)) {
                    $errors['rows.'.$id.'.note'] = $change;
                } elseif ($change['touched'] !== []) {
                    $changes[$id] = $change;
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $savedValues = 0;
            $savedNotes = 0;

            foreach ($changes as $id => $change) {
                $registration = $registrations->get($id);

                if ($registration instanceof Registration) {
                    $this->write($registration, $session, $components->all(), $results[$id] ?? [], $change, $by);
                    $savedValues += count($change['values']);
                    $savedNotes += $change['noteChanged'] ? 1 : 0;
                }
            }

            $this->summaries->refresh($session->academic_year_id, array_keys($changes));

            return new ScoreEntrySaved($savedValues, $savedNotes, count($changes));
        });
    }

    /**
     * The typed values in registration order, trimmed. Anything that is not a sheet is refused as a whole.
     *
     * @param  array<array-key, mixed>  $rows
     * @return array<int, array{values: array<int, string>, note: string|null}> note null = not sent
     */
    private function read(array $rows): array
    {
        $typed = [];

        foreach ($rows as $id => $row) {
            $sent = is_array($row) ? ($row['values'] ?? []) : null;
            $note = is_array($row) && array_key_exists('note', $row) ? ($row['note'] ?? '') : null;

            if (! is_int($id) || $id < 1 || ! is_array($sent) || ($note !== null && ! is_string($note))) {
                $this->refuseSheet();
            }

            $values = [];

            foreach ($sent as $componentId => $value) {
                $value ??= '';

                if (! is_int($componentId) || (! is_string($value) && ! is_int($value) && ! is_float($value))) {
                    $this->refuseSheet();
                }

                $values[$componentId] = trim((string) $value);
            }

            $typed[$id] = ['values' => $values, 'note' => $note === null ? null : $this->cleanNote($note)];
        }

        if ($typed === []) {
            throw ValidationException::withMessages(['rows' => $this->message('nothing')]);
        }

        ksort($typed);

        return $typed;
    }

    /** Why this applicant gets no values in this session, as a message key, or null. */
    private function refusal(TestSession $session, ?Registration $registration, ?TestAssignment $seat): ?string
    {
        return match (true) {
            ! $registration instanceof Registration || $registration->trashed() || $registration->status === RegistrationStatus::Cancelled => 'gone',
            ! $seat instanceof TestAssignment || $seat->session_id !== $session->id => 'notSeated',
            $seat->status !== AssignmentStatus::Present && $seat->status !== AssignmentStatus::Finished => 'notPresent',
            default => null,
        };
    }

    /**
     * What to store for a typed value, or the message why it cannot be.
     *
     * @return array{score: string|null, grade: string|null}|string
     */
    private function value(TestComponent $component, string $typed): array|string
    {
        if ($typed === '') {
            return ['score' => null, 'grade' => null];
        }

        if ($component->kind === ComponentKind::Grade) {
            foreach ($component->grade_options ?? [] as $option) {
                if (mb_strtolower($option) === mb_strtolower($typed)) {
                    return ['score' => null, 'grade' => $option];
                }
            }

            return $this->message('grade', ['options' => implode(', ', $component->grade_options ?? [])]);
        }

        $score = Decimal::parse($typed);
        $min = $component->min_score ?? '0.00';
        $max = $component->max_score ?? '0.00';

        if ($score === null || $score < Decimal::stored($min) || $score > Decimal::stored($max)) {
            return $this->message('score', ['min' => Decimal::plain($min), 'max' => Decimal::plain($max)]);
        }

        return ['score' => Decimal::db($score), 'grade' => null];
    }

    /**
     * Adds the note to the changed values. The note belongs to the applicant and is kept on every result, so a changed
     * note touches all of them and a new result takes the current one.
     *
     * @param  array<int, TestResult>  $results
     * @param  array<int, array{score: string|null, grade: string|null}>  $values
     * @return array{values: array<int, array{score: string|null, grade: string|null}>, touched: list<int>, note: string|null, noteBefore: string|null, noteChanged: bool}|string
     */
    private function withNote(array $results, array $values, ?string $typed): array|string
    {
        $before = null;
        $locked = false;

        foreach ($results as $result) {
            $before ??= $result->note;
            $locked = $locked || $result->status !== ResultStatus::Draft;
        }

        $note = $typed === null ? $before : ($typed === '' ? null : $typed);
        $changed = $note !== $before;

        if ($changed && $note !== null && mb_strlen($note) > self::NOTE_MAX) {
            return $this->message('note', ['max' => (string) self::NOTE_MAX]);
        }

        if ($changed && $locked) {
            return $this->message('noteLocked');
        }

        if ($changed && $results === [] && $values === []) {
            return $this->message('noteNeedsScore');
        }

        return [
            'values' => $values,
            'touched' => array_keys($changed ? $values + $results : $values),
            'note' => $note,
            'noteBefore' => $before,
            'noteChanged' => $changed,
        ];
    }

    /**
     * @param  array<array-key, TestComponent>  $components
     * @param  array<int, TestResult>  $results
     * @param  array{values: array<int, array{score: string|null, grade: string|null}>, touched: list<int>, note: string|null, noteBefore: string|null, noteChanged: bool}  $change
     */
    private function write(Registration $registration, TestSession $session, array $components, array $results, array $change, int $by): void
    {
        $before = [];
        $after = [];

        foreach ($change['touched'] as $componentId) {
            $result = $results[$componentId] ?? new TestResult([
                'registration_id' => $registration->id,
                'component_id' => $componentId,
                'version' => 0,
            ]);

            if (array_key_exists($componentId, $change['values']) && isset($components[$componentId])) {
                $before[] = ScoreLine::of($components[$componentId], $result);
                $result->fill($change['values'][$componentId]);
                $after[] = ScoreLine::of($components[$componentId], $result);
            }

            $result->fill([
                'note' => $change['note'],
                'session_id' => $session->id,
                'version' => $result->version + 1,
                'entered_by' => $by,
            ])->save();

            TestResultVersion::record($result, $by);
        }

        $this->audit->school(
            AuditEvent::ScoreEntered,
            $registration->getMorphClass(),
            $registration->id,
            ['session_id' => $session->id, 'scores' => $before] + ($change['noteChanged'] ? ['score_note' => $change['noteBefore']] : []),
            ['session_id' => $session->id, 'scores' => $after] + ($change['noteChanged'] ? ['score_note' => $change['note']] : []),
        );
    }

    /**
     * @param  list<int>  $registrationIds
     * @return array<int, array<int, TestResult>> by registration and component, locked
     */
    private function results(array $registrationIds): array
    {
        $results = [];

        foreach (TestResult::query()->whereIn('registration_id', $registrationIds)->orderBy('id')->lockForUpdate()->get() as $result) {
            $results[$result->registration_id][$result->component_id] = $result;
        }

        return $results;
    }

    /** One line without control characters. */
    private function cleanNote(string $note): string
    {
        return trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', mb_scrub($note, 'UTF-8')));
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function message(string $key, array $replace = []): string
    {
        return (string) __('Nilai.errors.'.$key, $replace);
    }

    /**
     * @throws ValidationException
     */
    private function refuseSheet(): never
    {
        throw ValidationException::withMessages(['rows' => $this->message('sheet')]);
    }
}
