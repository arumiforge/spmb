<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DomainException;
use Modules\DaftarUlang\Libraries\Eligibility;
use Modules\DaftarUlang\Models\InterviewGuardianModel;
use Modules\DaftarUlang\Models\InterviewModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationStatus;
use Throwable;

/**
 * Writes of the parent/guardian interview (D-126, D-161). Every call runs in one transaction, changes
 * registrations.interview_status only through RegistrationStatus::change() and writes one audit entry
 * (interview_saved, interview_finished, interview_reopened, interview_exception) whose values never carry answers:
 * only the status and a "diubah" marker per changed field, income folded into one `income` marker.
 *
 * Statuses: belum → dalam_proses (first draft) → selesai (finish, checked) → dalam_proses (reopen with a reason).
 * belum or dalam_proses → pengecualian_disetujui (exception with a reason, daftar-ulang.setujui). While an exception
 * stands, answers can still be saved (the status stays) or finished (selesai). Only eligible registrations
 * (Libraries\Eligibility) may be interviewed.
 *
 * Posted answers: guardians[<guardian id>][occupation] (list id, "lainnya" or ""), [occupation_other],
 * [education_level_id], [income_status], [income_mode], [income_amount], [income_band_id], [dependants], and
 * `notes`. Field errors use the keys guardians.<guardian id>.<field> and notes.
 */
final class InterviewService
{
    public const OTHER          = 'lainnya';
    public const OTHER_MAX      = 60;
    public const DEPENDANTS_MAX = 30;
    public const NOTES_MAX      = 2000;
    public const REASON_MIN     = 5;
    public const REASON_MAX     = 255;
    public const MARKER         = 'diubah';

    /**
     * Answer columns compared for the audit markers; the income columns become one `income` marker.
     */
    private const ANSWER_FIELDS = ['occupation_id', 'occupation_other', 'education_level_id', 'income_status', 'income_amount', 'income_band_id', 'dependants'];

    private const INCOME_FIELDS = ['income_status', 'income_amount', 'income_band_id'];

    private BaseConnection $db;

    public function __construct(private ?RegistrationStatus $status = null)
    {
        $this->status ??= new RegistrationStatus();
        $this->db = db_connect();
    }

    /**
     * The registration row (not deleted), or null.
     *
     * @return array<string, mixed>|null
     */
    public static function registration(int $registrationId): ?array
    {
        $row = model(RegistrationModel::class, false)->find($registrationId);

        return is_array($row) ? $row : null;
    }

    /**
     * Guardians of the student in the order father, mother, guardian.
     *
     * @return list<array<string, mixed>>
     */
    public static function guardians(int $studentId): array
    {
        $rows = model(GuardianModel::class, false)->forStudent($studentId);
        $out  = [];

        foreach (GuardianModel::RELATIONS as $relation) {
            if (isset($rows[$relation])) {
                $out[] = $rows[$relation];
            }
        }

        return $out;
    }

    /**
     * Saves the answers; with $finish also checks them and marks the interview finished.
     *
     * @param array<string, mixed> $input posted fields
     *
     * @return array{errors: array<string, string>, changed: bool, status: string}
     *
     * @throws DomainException refusals (friendly message)
     */
    public function save(int $registrationId, array $input, int $userId, bool $finish = false): array
    {
        $registration = $this->eligible($registrationId);
        $from         = (string) $registration['interview_status'];

        if ($from === 'selesai') {
            throw new DomainException(lang('Wawancara.lockedFinished'));
        }

        $guardians = self::guardians((int) $registration['student_id']);

        if ($guardians === []) {
            throw new DomainException(lang('Wawancara.noGuardians'));
        }

        $interviews = model(InterviewModel::class, false);
        $answers    = model(InterviewGuardianModel::class, false);
        $interview  = $interviews->forRegistration($registrationId);
        $existing   = $interview === null ? [] : $answers->forInterview((int) $interview['id']);

        [$rows, $errors] = $this->checkAnswers($guardians, (array) ($input['guardians'] ?? []), $existing, $finish);
        $notes           = trim(is_scalar($input['notes'] ?? null) ? (string) $input['notes'] : '');

        if (mb_strlen($notes) > self::NOTES_MAX) {
            $errors['notes'] = lang('Wawancara.error.notesTooLong', [self::NOTES_MAX]);
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'changed' => false, 'status' => $from];
        }

        $to = match (true) {
            $finish           => 'selesai',
            $from === 'belum' => 'dalam_proses',
            default           => $from,
        };

        return $this->transaction(function () use ($registrationId, $interview, $existing, $rows, $notes, $userId, $from, $to, $finish, $interviews, $answers): array {
            $now = Time::now()->toDateTimeString();

            if ($interview === null) {
                $interviews->insert(['registration_id' => $registrationId, 'status' => 'belum']);
                $interview = $interviews->find((int) $interviews->getInsertID());
            }

            $interviewId = (int) $interview['id'];
            $markers     = [];

            foreach ($rows as $guardianId => $row) {
                $before = $existing[$guardianId] ?? null;
                $empty  = array_filter($row, static fn ($v): bool => $v !== null) === [];

                if ($empty) {
                    if ($before !== null) {
                        $answers->delete((int) $before['id']);
                        $markers += self::markers($before, array_fill_keys(self::ANSWER_FIELDS, null));
                    }

                    continue;
                }

                $values = $row;
                $values['income_status'] ??= 'unknown';

                if ($before === null) {
                    $answers->insert($values + ['interview_id' => $interviewId, 'guardian_id' => $guardianId]);
                    $markers += self::markers(array_fill_keys(self::ANSWER_FIELDS, null), $values);
                } elseif (($changed = self::markers($before, $values)) !== []) {
                    $answers->update((int) $before['id'], $values);
                    $markers += $changed;
                }
            }

            if ((string) ($interview['notes'] ?? '') !== $notes) {
                $markers['notes'] = self::MARKER;
            }

            if (! $finish && $markers === [] && $from === $to) {
                return ['errors' => [], 'changed' => false, 'status' => $from];
            }

            $interviews->update($interviewId, [
                'status'         => $to,
                'interviewer_id' => $userId,
                'notes'          => $notes === '' ? null : $notes,
                'started_at'     => $interview['started_at'] ?? $now,
                'finished_at'    => $finish ? $now : null,
            ]);

            if ($from !== $to) {
                $this->status->change($registrationId, 'interview_status', $to, null, $userId);
            }

            service('audit')->log(
                $finish ? 'interview_finished' : 'interview_saved',
                'interviews',
                $interviewId,
                ['status' => $from],
                ['status' => $to] + $markers,
                lang($finish ? 'Wawancara.audit.finished' : 'Wawancara.audit.saved'),
                $userId,
            );

            return ['errors' => [], 'changed' => true, 'status' => $to];
        });
    }

    /**
     * Returns a finished interview to "dalam_proses" so its answers can be changed.
     *
     * @throws DomainException
     */
    public function reopen(int $registrationId, string $reason, int $userId): void
    {
        $reason       = self::reason($reason);
        $registration = $this->eligible($registrationId);

        if ($registration['interview_status'] !== 'selesai') {
            throw new DomainException(lang('Wawancara.notFinished'));
        }

        $this->transaction(function () use ($registrationId, $reason, $userId): void {
            $interviews = model(InterviewModel::class, false);
            $interview  = $interviews->forRegistration($registrationId);

            if ($interview === null) {
                $interviews->insert(['registration_id' => $registrationId, 'status' => 'dalam_proses']);
                $interview = $interviews->find((int) $interviews->getInsertID());
            }

            $interviews->update((int) $interview['id'], ['status' => 'dalam_proses', 'finished_at' => null]);
            $this->status->change($registrationId, 'interview_status', 'dalam_proses', $reason, $userId);

            service('audit')->log(
                'interview_reopened',
                'interviews',
                (int) $interview['id'],
                ['status' => 'selesai'],
                ['status' => 'dalam_proses'],
                lang('Wawancara.audit.reopened', [$reason]),
                $userId,
            );
        });
    }

    /**
     * Approves going ahead without the interview (daftar-ulang.setujui), with a reason.
     *
     * @throws DomainException
     */
    public function exception(int $registrationId, string $reason, int $userId): void
    {
        $reason       = self::reason($reason);
        $registration = $this->eligible($registrationId);
        $from         = (string) $registration['interview_status'];

        if ($from === 'selesai') {
            throw new DomainException(lang('Wawancara.alreadyDone'));
        }

        if ($from === 'pengecualian_disetujui') {
            throw new DomainException(lang('Wawancara.alreadyExcepted'));
        }

        $this->transaction(function () use ($registrationId, $reason, $userId, $from): void {
            $interviews = model(InterviewModel::class, false);
            $interview  = $interviews->forRegistration($registrationId);

            if ($interview === null) {
                $interviews->insert(['registration_id' => $registrationId, 'status' => $from]);
                $interview = $interviews->find((int) $interviews->getInsertID());
            }

            $interviews->update((int) $interview['id'], ['status' => 'pengecualian_disetujui', 'exception_reason' => $reason]);
            $this->status->change($registrationId, 'interview_status', 'pengecualian_disetujui', $reason, $userId);

            service('audit')->log(
                'interview_exception',
                'interviews',
                (int) $interview['id'],
                ['status' => $from],
                ['status' => 'pengecualian_disetujui', 'exception_reason' => $reason],
                lang('Wawancara.audit.exception', [$reason]),
                $userId,
            );
        });
    }

    /**
     * The registration when it exists and may re-register.
     *
     * @return array<string, mixed>
     *
     * @throws DomainException
     */
    private function eligible(int $registrationId): array
    {
        $registration = self::registration($registrationId);

        if ($registration === null) {
            throw new DomainException(lang('Wawancara.notFound'));
        }

        if (! Eligibility::allows($registration)) {
            throw new DomainException(lang('Wawancara.notEligible'));
        }

        return $registration;
    }

    /**
     * Checks the posted answers of every guardian of the student (other keys are ignored).
     *
     * @param list<array<string, mixed>>       $guardians
     * @param list<mixed>                      $posted    guardian id => fields
     * @param array<int, array<string, mixed>> $existing  saved answers by guardian id
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, string>} rows by guardian id (columns, null = empty), errors
     */
    private function checkAnswers(array $guardians, array $posted, array $existing, bool $finish): array
    {
        $kept = static fn (string $column): array => array_values(array_filter(array_map(
            static fn (array $row): int => (int) ($row[$column] ?? 0),
            $existing,
        )));
        $occupations = InterviewLists::choosableIds('pekerjaan', $kept('occupation_id'));
        $educations  = InterviewLists::choosableIds('pendidikan', $kept('education_level_id'));
        $bands       = InterviewLists::choosableIds('penghasilan', $kept('income_band_id'));
        $rows        = [];
        $errors      = [];

        foreach ($guardians as $guardian) {
            $id    = (int) $guardian['id'];
            $input = is_array($posted[$id] ?? null) ? $posted[$id] : [];
            $field = static fn (string $name): string => is_scalar($input[$name] ?? null) ? trim((string) $input[$name]) : '';
            $key   = static fn (string $name): string => "guardians.{$id}.{$name}";
            $row   = array_fill_keys(self::ANSWER_FIELDS, null);

            $occupation = $field('occupation');

            if ($occupation === self::OTHER) {
                $other = preg_replace('/\s+/u', ' ', $field('occupation_other')) ?? '';

                if ($other === '' && $finish) {
                    $errors[$key('occupation_other')] = lang('Wawancara.error.otherRequired');
                } elseif (mb_strlen($other) > self::OTHER_MAX) {
                    $errors[$key('occupation_other')] = lang('Wawancara.error.otherTooLong', [self::OTHER_MAX]);
                } elseif ($other !== '') {
                    $row['occupation_other'] = $other;
                }
            } elseif ($occupation !== '') {
                if (! ctype_digit($occupation) || ! in_array((int) $occupation, $occupations, true)) {
                    $errors[$key('occupation')] = lang('Wawancara.error.occupationInvalid');
                } else {
                    $row['occupation_id'] = (int) $occupation;
                }
            }

            $education = $field('education_level_id');

            if ($education !== '') {
                if (! ctype_digit($education) || ! in_array((int) $education, $educations, true)) {
                    $errors[$key('education_level_id')] = lang('Wawancara.error.educationInvalid');
                } else {
                    $row['education_level_id'] = (int) $education;
                }
            }

            $income = IncomeRules::check($input, $finish, $bands);
            $row    = $income['data'] + $row;

            foreach ($income['errors'] as $name => $message) {
                $errors[$key($name)] = $message;
            }

            $dependants = $field('dependants');

            if ($dependants !== '') {
                if (! ctype_digit($dependants) || (int) $dependants > self::DEPENDANTS_MAX) {
                    $errors[$key('dependants')] = lang('Wawancara.error.dependantsInvalid', [self::DEPENDANTS_MAX]);
                } else {
                    $row['dependants'] = (int) $dependants;
                }
            }

            $rows[$id] = $row;
        }

        return [$rows, $errors];
    }

    /**
     * "diubah" per changed answer field, the income columns folded into `income` (no values, D-126).
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     *
     * @return array<string, string>
     */
    private static function markers(array $before, array $after): array
    {
        $out = [];

        foreach (self::ANSWER_FIELDS as $column) {
            if (self::normal($before[$column] ?? null, $column) !== self::normal($after[$column] ?? null, $column)) {
                $out[in_array($column, self::INCOME_FIELDS, true) ? 'income' : $column] = self::MARKER;
            }
        }

        return $out;
    }

    private static function normal(mixed $value, string $column): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $column === 'income_amount' ? number_format((float) $value, 2, '.', '') : (string) $value;
    }

    /**
     * @throws DomainException
     */
    private static function reason(string $reason): string
    {
        $reason = trim(preg_replace('/\s+/u', ' ', $reason) ?? '');

        if (mb_strlen($reason) < self::REASON_MIN) {
            throw new DomainException(lang('Wawancara.error.reasonShort', [self::REASON_MIN]));
        }

        if (mb_strlen($reason) > self::REASON_MAX) {
            throw new DomainException(lang('Wawancara.error.reasonLong', [self::REASON_MAX]));
        }

        return $reason;
    }

    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    private function transaction(callable $work): mixed
    {
        $this->db->transBegin();

        try {
            $result = $work();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            throw new DomainException(lang('Wawancara.saveFailed'));
        }

        $this->db->transCommit();

        return $result;
    }
}
