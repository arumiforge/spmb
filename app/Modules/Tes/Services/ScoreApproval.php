<?php

declare(strict_types=1);

namespace Modules\Tes\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use Modules\Tes\Libraries\PublishedScores;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestResultVersionModel;
use Modules\Tes\Models\TestSummaryModel;
use Throwable;

/**
 * Approves, announces and reopens test results and keeps the committee note (D-123, overhaul stage 12),
 * permission nilai.setujui. Together with ScoreEntry the only writer of test_results.status.
 *
 * - approve: only draft results with a value (score or grade) of an active component;
 * - publish: only approved results;
 * - reopen: an approved or published result goes back to draft, with a reason of at least 5 characters;
 *   approved_by, approved_at and published_at are cleared;
 * - a cancelled or deleted registration is refused; any invalid id fails the whole call (nothing written).
 *
 * Every status change raises `version`, copies the row into test_result_versions, writes one audit event per
 * registration (score_approved, score_published, score_reopened; subject `registrations`) and recomputes the
 * summaries (ScoreSummary), all in one transaction. The approver may be the same person who entered the value
 * (no four-eyes rule, D-123 does not ask for one). Refusals throw DomainException with a friendly Indonesian
 * message.
 */
class ScoreApproval
{
    public const REASON_MIN = 5;
    public const TEXT_MAX   = 255;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Draft → approved.
     *
     * @param list<int> $resultIds
     *
     * @return int how many results were approved
     *
     * @throws DomainException
     */
    public function approve(array $resultIds, int $staffId): int
    {
        return $this->change($resultIds, $staffId, TestResultModel::APPROVED);
    }

    /**
     * Approved → published (the applicant sees the scores once every active component is published).
     *
     * @param list<int> $resultIds
     *
     * @return int how many results were published
     *
     * @throws DomainException
     */
    public function publish(array $resultIds, int $staffId): int
    {
        return $this->change($resultIds, $staffId, TestResultModel::PUBLISHED);
    }

    /**
     * Approved or published → draft, so the value can be changed again.
     *
     * @return array<string, mixed> the result row after the change
     *
     * @throws DomainException
     */
    public function reopen(int $resultId, string $reason, int $staffId): array
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < self::REASON_MIN) {
            throw new DomainException(lang('TesNilaiPersetujuan.reasonRequired'));
        }

        if (mb_strlen($reason) > self::TEXT_MAX) {
            throw new DomainException(lang('TesNilaiPersetujuan.reasonTooLong'));
        }

        return $this->transaction(function () use ($resultId, $reason, $staffId): array {
            $rows = $this->locked([$resultId]);

            if ($rows === []) {
                throw new DomainException(lang('TesNilaiPersetujuan.notFound'));
            }

            $row = $rows[0];
            self::checkRegistration($row);

            if (! in_array($row['status'], [TestResultModel::APPROVED, TestResultModel::PUBLISHED], true)) {
                throw new DomainException(lang('TesNilaiPersetujuan.notReopenable', [$row['component_name'], $row['full_name']]));
            }

            $updated = $this->save($row, [
                'status'       => TestResultModel::DRAFT,
                'approved_by'  => null,
                'approved_at'  => null,
                'published_at' => null,
            ], $staffId, $reason);

            service('audit')->log(
                'score_reopened',
                'registrations',
                (int) $row['registration_id'],
                [(string) $row['component_name'] => lang('Status.score.' . $row['status'])],
                [(string) $row['component_name'] => lang('Status.score.draft'), 'reason' => $reason],
                lang('TesNilaiPersetujuan.auditReopened', [$row['registration_number'], $row['component_name'], $reason]),
                $staffId,
            );

            (new ScoreSummary($this->db))->recompute((int) $row['registration_id']);

            return $updated;
        });
    }

    /**
     * Saves (or clears, with null or blank text) the committee note of a registration's score summary. Never
     * shown to applicants. Audited as `updated` on the registration when it changes.
     *
     * @return bool whether the note changed
     *
     * @throws DomainException
     */
    public function setRecommendation(int $registrationId, ?string $text, int $staffId): bool
    {
        $text = trim((string) $text);
        $text = $text === '' ? null : $text;

        if ($text !== null && mb_strlen($text) > self::TEXT_MAX) {
            throw new DomainException(lang('TesNilaiPersetujuan.noteTooLong'));
        }

        return $this->transaction(function () use ($registrationId, $text, $staffId): bool {
            $registration = $this->db->query(
                'SELECT r.id, r.status AS registration_status, r.deleted_at AS registration_deleted_at, r.registration_number FROM ' . $this->db->protectIdentifiers('registrations', true) . ' r'
                . ' WHERE r.id = ? FOR UPDATE',
                [$registrationId],
            )->getRowArray();

            if ($registration === null) {
                throw new DomainException(lang('TesNilaiPersetujuan.notFound'));
            }

            self::checkRegistration($registration);

            $summaries = new TestSummaryModel($this->db);
            $summary   = $summaries->forRegistration($registrationId) ?? (new ScoreSummary($this->db))->recompute($registrationId);
            $before    = $summary['recommendation'] ?? null;

            if ($before === $text) {
                return false;
            }

            $summaries->update((int) $summary['id'], ['recommendation' => $text]);

            service('audit')->log(
                'updated',
                'registrations',
                $registrationId,
                ['recommendation' => $before],
                ['recommendation' => $text],
                lang('TesNilaiPersetujuan.auditNote', [$registration['registration_number']]),
                $staffId,
            );

            return true;
        });
    }

    /**
     * approve() and publish(): checks every id first, then writes.
     *
     * @param list<int> $resultIds
     */
    private function change(array $resultIds, int $staffId, string $to): int
    {
        $ids = array_values(array_unique(array_map('intval', $resultIds)));

        if ($ids === [] || min($ids) < 1) {
            throw new DomainException(lang('TesNilaiPersetujuan.nothingChosen'));
        }

        return $this->transaction(function () use ($ids, $staffId, $to): int {
            $rows = $this->locked($ids);

            if (count($rows) !== count($ids)) {
                throw new DomainException(lang('TesNilaiPersetujuan.notFound'));
            }

            foreach ($rows as $row) {
                self::checkRegistration($row);
                $this->checkTransition($row, $to);
            }

            $now     = date('Y-m-d H:i:s');
            $changes = $to === TestResultModel::APPROVED
                ? ['status' => $to, 'approved_by' => $staffId, 'approved_at' => $now]
                : ['status' => $to, 'published_at' => $now];
            $perRegistration = [];

            foreach ($rows as $row) {
                $this->save($row, $changes, $staffId, null);
                $perRegistration[(int) $row['registration_id']][] = $row;
            }

            foreach ($perRegistration as $registrationId => $changed) {
                $names  = array_map(static fn (array $row): string => (string) $row['component_name'], $changed);
                $before = [];
                $after  = [];

                foreach ($changed as $row) {
                    $before[(string) $row['component_name']] = lang('Status.score.' . $row['status']);
                    $after[(string) $row['component_name']]  = lang('Status.score.' . $to);
                }

                service('audit')->log(
                    $to === TestResultModel::APPROVED ? 'score_approved' : 'score_published',
                    'registrations',
                    $registrationId,
                    $before,
                    $after,
                    lang($to === TestResultModel::APPROVED ? 'TesNilaiPersetujuan.auditApproved' : 'TesNilaiPersetujuan.auditPublished', [
                        $changed[0]['registration_number'],
                        implode(', ', $names),
                    ]),
                    $staffId,
                );
            }

            (new ScoreSummary($this->db))->recomputeMany(array_keys($perRegistration));

            return count($rows);
        });
    }

    /**
     * @param array<string, mixed> $row locked() row
     *
     * @throws DomainException
     */
    private function checkTransition(array $row, string $to): void
    {
        $component = (string) $row['component_name'];
        $name      = (string) $row['full_name'];

        if ($to === TestResultModel::APPROVED) {
            if ($row['status'] !== TestResultModel::DRAFT) {
                throw new DomainException(lang('TesNilaiPersetujuan.notDraft', [$component, $name]));
            }

            if ((int) $row['component_active'] !== 1) {
                throw new DomainException(lang('TesNilaiPersetujuan.inactive', [$component]));
            }

            if (! PublishedScores::hasValue($row)) {
                throw new DomainException(lang('TesNilaiPersetujuan.noValue', [$component, $name]));
            }

            return;
        }

        if ($row['status'] !== TestResultModel::APPROVED) {
            throw new DomainException(lang('TesNilaiPersetujuan.notApproved', [$component, $name]));
        }
    }

    /**
     * @param array<string, mixed> $row with registration_status, registration_deleted_at, registration_number
     *
     * @throws DomainException
     */
    private static function checkRegistration(array $row): void
    {
        if ($row['registration_deleted_at'] !== null) {
            throw new DomainException(lang('TesNilaiPersetujuan.deleted'));
        }

        if ($row['registration_status'] === 'cancelled') {
            throw new DomainException(lang('TesNilaiPersetujuan.cancelled', [$row['registration_number']]));
        }
    }

    /**
     * Updates one result (version + 1) and records the new version.
     *
     * @param array<string, mixed> $row     locked() row
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed> the test_results row after the change
     */
    private function save(array $row, array $changes, int $staffId, ?string $reason): array
    {
        $results = new TestResultModel($this->db);
        $results->update((int) $row['id'], $changes + ['version' => (int) $row['version'] + 1]);
        $updated = (array) $results->find((int) $row['id']);
        (new TestResultVersionModel($this->db))->record($updated, $staffId, $reason);

        return $updated;
    }

    /**
     * The results with their registration and component, locked for the transaction, in id order.
     *
     * @param list<int> $ids
     *
     * @return list<array<string, mixed>>
     */
    private function locked(array $ids): array
    {
        $sql = $this->db->table('test_results tr')
            ->select('tr.*, r.status AS registration_status, r.deleted_at AS registration_deleted_at, r.registration_number, s.full_name')
            ->select('c.name AS component_name, c.is_active AS component_active')
            ->join('registrations r', 'r.id = tr.registration_id')
            ->join('students s', 's.id = r.student_id')
            ->join('test_components c', 'c.id = tr.component_id')
            ->whereIn('tr.id', $ids)
            ->orderBy('tr.id', 'ASC')
            ->getCompiledSelect();

        return $this->db->query($sql . ' FOR UPDATE')->getResultArray();
    }

    /**
     * Runs $work in one transaction; a DomainException rolls everything back.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    private function transaction(callable $work): mixed
    {
        $this->db->transException(true)->transStart();

        try {
            $result = $work();
            $this->db->transComplete();

            return $result;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        } finally {
            $this->db->transException(false);
        }
    }
}
