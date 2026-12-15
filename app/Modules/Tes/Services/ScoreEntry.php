<?php

declare(strict_types=1);

namespace Modules\Tes\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Models\TestAssignmentModel;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestResultVersionModel;
use Modules\Tes\Models\TestSessionModel;
use Throwable;

/**
 * Score entry from one session's sheet (D-123, overhaul stage 12): the only writer of draft values in
 * test_results. Staff with nilai.input type values for the participants of a session; everything is checked
 * first and saved in one transaction, or nothing is saved.
 *
 * Rules: the session exists and belongs to the current academic year; each component is active and of the
 * session's year; each registration is seated in this session (not cancelled or deleted) with attendance
 * `present` or `finished`; a score is a number with at most two decimals within the component's min and max; a
 * grade is one of its options (any letter case); an empty value clears an existing draft. Approved or published
 * results cannot be changed here: a different value for one is an error, not a silent skip.
 *
 * The note is per participant: it is kept on every result of the participant (all carry the same text), so a
 * changed note changes each of those rows; it cannot change while one of them is approved or published, and
 * needs at least one value.
 *
 * Only changed values are written: a new row is version 1, each change adds one; every write sets entered_by
 * and session_id and is copied to test_result_versions. One `score_entered` audit event per registration lists
 * the changes in words, then the summaries of the touched registrations are recomputed (ScoreSummary).
 */
class ScoreEntry
{
    public const NOTE_MAX = 255;

    /**
     * Attendance that allows entering scores.
     *
     * @var list<string>
     */
    public const ENTERABLE = [TestAssignmentModel::PRESENT, TestAssignmentModel::FINISHED];

    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Saves draft values typed on a session's sheet.
     *
     * @param array<array-key, mixed> $rows registration id => [component id => ['score' => v] | ['grade' => v]
     *                                      (or the bare value), 'note' => text (optional)]
     *
     * @return array{saved: int, notes: int, registrations: list<int>, errors: array<string, string>} saved = values
     *                                                                                                changed, notes =
     *                                                                                                notes changed;
     *                                                                                                errors keyed
     *                                                                                                `rows.<reg>[.<comp>|.note]`
     *                                                                                                (nothing saved)
     *
     * @throws DomainException the session does not exist or is not of the current academic year
     */
    public function saveDrafts(int $sessionId, array $rows, int $staffId): array
    {
        $session = model(TestSessionModel::class, false)->find($sessionId);

        if ($session === null) {
            throw new DomainException(lang('TesNilai.sessionNotFound'));
        }

        $yearId = (int) $session['academic_year_id'];

        if ($yearId !== model(AcademicYearModel::class, false)->currentId()) {
            throw new DomainException(lang('TesNilai.sessionOtherYear'));
        }

        $components = [];

        foreach ((new TestComponentModel($this->db))->forYear($yearId, true) as $component) {
            $components[(int) $component['id']] = $component;
        }

        $seats = [];

        foreach ((new Attendance())->roster($sessionId) as $seat) {
            $seats[(int) $seat['registration_id']] = $seat;
        }

        $this->db->transBegin();

        try {
            $existing = (new TestResultModel($this->db))->lockForRegistrations(array_values(array_filter(
                array_map('intval', array_keys($rows)),
                static fn (int $id): bool => isset($seats[$id]),
            )));

            [$plan, $errors] = $this->plan($rows, $components, $seats, $existing);

            if ($errors !== [] || $plan === []) {
                $this->db->transRollback();

                return ['saved' => 0, 'notes' => 0, 'registrations' => [], 'errors' => $errors];
            }

            $this->write($plan, $components, $seats, $sessionId, $staffId);
            (new ScoreSummary($this->db))->recomputeMany(array_keys($plan));

            if ($this->db->transStatus() === false) {
                throw new DomainException(lang('TesNilai.saveFailed'));
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return [
            'saved'         => array_sum(array_map(static fn (array $change): int => count($change['values']), $plan)),
            'notes'         => count(array_filter($plan, static fn (array $change): bool => $change['note'] !== null)),
            'registrations' => array_keys($plan),
            'errors'        => [],
        ];
    }

    /**
     * Checks every posted value and works out the changes.
     *
     * @param array<array-key, mixed>                      $rows
     * @param array<int, array<string, mixed>>             $components active components of the year by id
     * @param array<int, array<string, mixed>>             $seats      roster rows by registration id
     * @param array<int, array<int, array<string, mixed>>> $existing   locked results
     *
     * @return array{0: array<int, array{values: array<int, array{score: string|null, grade: string|null}>, note: string|null}>, 1: array<string, string>}
     */
    private function plan(array $rows, array $components, array $seats, array $existing): array
    {
        $plan   = [];
        $errors = [];

        foreach ($rows as $regKey => $input) {
            $regId = (int) $regKey;
            $base  = 'rows.' . $regKey;

            if ((string) $regId !== (string) $regKey || $regId < 1 || ! is_array($input)) {
                $errors['rows'] = lang('TesNilai.errRows');

                continue;
            }

            $seat = $seats[$regId] ?? null;

            if ($seat === null) {
                $errors[$base] = lang($this->registrationGone($regId) ? 'TesNilai.errCancelled' : 'TesNilai.errNotSeated');

                continue;
            }

            if (! in_array((string) $seat['status'], self::ENTERABLE, true)) {
                $errors[$base] = lang('TesNilai.errNotPresent');

                continue;
            }

            $current = $existing[$regId] ?? [];
            $values  = [];

            foreach ($input as $key => $raw) {
                if ($key === 'note') {
                    continue;
                }

                $componentId = (int) $key;
                $field       = $base . '.' . $key;
                $component   = (string) $componentId === (string) $key ? ($components[$componentId] ?? null) : null;

                if ($component === null) {
                    $errors[$field] = lang('TesNilai.errComponent');

                    continue;
                }

                $checked = self::checkValue($component, $raw);

                if (is_string($checked)) {
                    $errors[$field] = $checked;

                    continue;
                }

                $row = $current[$componentId] ?? null;

                if (! self::differs($row, $checked)) {
                    continue;
                }

                if ($row !== null && $row['status'] !== TestResultModel::DRAFT) {
                    $errors[$field] = lang('TesNilai.errLocked');

                    continue;
                }

                if ($row === null && $checked['score'] === null && $checked['grade'] === null) {
                    continue;
                }

                $values[$componentId] = $checked;
            }

            $note = null;

            if (array_key_exists('note', $input)) {
                $text   = is_scalar($input['note']) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $input['note'])) : '';
                $before = self::noteOf($current);

                if (mb_strlen($text) > self::NOTE_MAX) {
                    $errors[$base . '.note'] = lang('TesNilai.errNote', [self::NOTE_MAX]);
                } elseif ($text !== $before) {
                    if (array_filter($current, static fn (array $row): bool => $row['status'] !== TestResultModel::DRAFT) !== []) {
                        $errors[$base . '.note'] = lang('TesNilai.errNoteLocked');
                    } elseif ($current === [] && $values === [] && $text !== '') {
                        $errors[$base . '.note'] = lang('TesNilai.errNoteNeedsScore');
                    } else {
                        $note = $text;
                    }
                }
            }

            if ($values !== [] || $note !== null) {
                $plan[$regId] = ['values' => $values, 'note' => $note];
            }
        }

        return [$plan, $errors];
    }

    /**
     * Writes the planned changes (each touched result row gets a new version).
     *
     * @param array<int, array{values: array<int, array{score: string|null, grade: string|null}>, note: string|null}> $plan
     * @param array<int, array<string, mixed>>                                                                        $components
     * @param array<int, array<string, mixed>>                                                                        $seats
     */
    private function write(array $plan, array $components, array $seats, int $sessionId, int $staffId): void
    {
        $results  = new TestResultModel($this->db);
        $versions = new TestResultVersionModel($this->db);

        foreach ($plan as $regId => $change) {
            $current = $results->forRegistration($regId);
            $note    = $change['note'] ?? self::noteOf($current);
            $changes = [];
            $touched = $change['values'];

            // A changed note goes on every existing result of the participant too.
            if ($change['note'] !== null) {
                foreach ($current as $componentId => $row) {
                    $touched[$componentId] ??= ['score' => $row['score'], 'grade' => $row['grade']];
                }
            }

            foreach ($touched as $componentId => $value) {
                $row  = $current[$componentId] ?? null;
                $data = [
                    'score'      => $value['score'],
                    'grade'      => $value['grade'],
                    'note'       => $note === '' ? null : $note,
                    'entered_by' => $staffId,
                    'session_id' => $sessionId,
                ];

                if ($row === null) {
                    $id = (int) $results->insert($data + [
                        'registration_id' => $regId,
                        'component_id'    => $componentId,
                        'status'          => TestResultModel::DRAFT,
                        'version'         => 1,
                    ]);
                } else {
                    $id = (int) $row['id'];
                    $results->update($id, $data + ['version' => (int) $row['version'] + 1]);
                }

                $versions->record((array) $results->find($id), $staffId);

                if (isset($change['values'][$componentId])) {
                    $component = $components[$componentId];
                    $changes[] = [
                        'name' => (string) $component['name'],
                        'from' => self::display($component, $row),
                        'to'   => self::display($component, $value),
                    ];
                }
            }

            $this->audit($regId, (string) $seats[$regId]['registration_number'], $changes, $change['note'] === null ? null : [self::noteOf($current), $change['note']], $sessionId, $staffId);
        }
    }

    /**
     * One `score_entered` event per registration with readable before → after values per component.
     *
     * @param list<array{name: string, from: string, to: string}> $changes
     * @param array{0: string, 1: string}|null                    $note    old and new note when it changed
     */
    private function audit(int $regId, string $number, array $changes, ?array $note, int $sessionId, int $staffId): void
    {
        $old   = [];
        $new   = [];
        $parts = [];

        foreach ($changes as $change) {
            $old[$change['name']] = $change['from'];
            $new[$change['name']] = $change['to'];
            $parts[]              = lang('TesNilai.auditChange', [$change['name'], $change['from'], $change['to']]);
        }

        if ($note !== null) {
            $old['note'] = $note[0] === '' ? lang('TesNilai.empty') : $note[0];
            $new['note'] = $note[1] === '' ? lang('TesNilai.empty') : $note[1];
            $parts[]     = lang('TesNilai.auditNote');
        }

        $new['session_id'] = $sessionId;

        service('audit')->log(
            'score_entered',
            'registrations',
            $regId,
            $old,
            $new,
            lang('TesNilai.auditEntered', [$number, implode('; ', $parts)]),
            $staffId,
        );
    }

    /**
     * A posted value checked against its component: ['score' => "87.50"|null, 'grade' => "A"|null], or an error
     * message. An empty value means "clear".
     *
     * @param array<string, mixed> $component
     *
     * @return array{score: string|null, grade: string|null}|string
     */
    public static function checkValue(array $component, mixed $raw): array|string
    {
        $isScore = $component['kind'] === TestComponentModel::SCORE;

        if (is_array($raw)) {
            $raw = $raw[$isScore ? 'score' : 'grade'] ?? $raw['score'] ?? $raw['grade'] ?? '';
        }

        if ($raw === null || (is_scalar($raw) && trim((string) $raw) === '')) {
            return ['score' => null, 'grade' => null];
        }

        if (! is_scalar($raw)) {
            return lang('TesNilai.errRows');
        }

        if ($isScore) {
            $min   = (float) $component['min_score'];
            $max   = (float) $component['max_score'];
            $score = TestComponentModel::parseDecimal($raw, $min, $max);

            return $score === null
                ? lang('TesNilai.errScore', [TestComponentModel::plain($min), TestComponentModel::plain($max)])
                : ['score' => $score, 'grade' => null];
        }

        $options = (array) $component['grade_options'];

        foreach ($options as $option) {
            if (mb_strtolower((string) $option) === mb_strtolower(trim((string) $raw))) {
                return ['score' => null, 'grade' => (string) $option];
            }
        }

        return lang('TesNilai.errGrade', [implode(', ', $options)]);
    }

    /**
     * Whether a checked value differs from the stored row (no row = empty).
     *
     * @param array<string, mixed>|null                     $row
     * @param array{score: string|null, grade: string|null} $value
     */
    private static function differs(?array $row, array $value): bool
    {
        $score = $row === null || $row['score'] === null ? null : number_format((float) $row['score'], 2, '.', '');
        $grade = $row === null || $row['grade'] === null ? null : (string) $row['grade'];

        return $score !== $value['score'] || $grade !== $value['grade'];
    }

    /**
     * The participant's note: the text their results carry ('' when none).
     *
     * @param array<int, array<string, mixed>> $results
     */
    public static function noteOf(array $results): string
    {
        foreach ($results as $row) {
            if (($row['note'] ?? null) !== null && $row['note'] !== '') {
                return (string) $row['note'];
            }
        }

        return '';
    }

    /**
     * A value in words for the audit log: "87.5", "A" or "–".
     *
     * @param array<string, mixed>      $component
     * @param array<string, mixed>|null $value     result row or checked value
     */
    public static function display(array $component, ?array $value): string
    {
        if ($value === null) {
            return lang('TesNilai.empty');
        }

        if ($component['kind'] === TestComponentModel::SCORE) {
            return $value['score'] === null ? lang('TesNilai.empty') : TestComponentModel::plain($value['score']);
        }

        return $value['grade'] === null || $value['grade'] === '' ? lang('TesNilai.empty') : (string) $value['grade'];
    }

    /**
     * Whether the registration is cancelled or deleted (vs. simply not in this session).
     */
    private function registrationGone(int $regId): bool
    {
        $row = $this->db->table('registrations')->select('status, deleted_at')->where('id', $regId)->get()->getRowArray();

        return $row !== null && ($row['status'] === 'cancelled' || $row['deleted_at'] !== null);
    }
}
