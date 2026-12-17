<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DomainException;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Throwable;

/**
 * Attaches approved admission results to a result announcement (overhaul stage 13, D-124 "per group or per
 * applicant", D-156), permission pengumuman.setujui.
 *
 * Only approved results are attached; drafts must be approved first ("Setujui"), so nothing reaches parents
 * without an approval. A result that is already shown (approved or published on a visible announcement) is
 * not moved. Attaching sets admission_results.announcement_id, copies the announcement's publish_at and writes
 * `result_attached` per result. The announcement's `audience` records how results were attached: the filter
 * used (wave_id, class_type_id, session_id, outcome, status, q) and/or the applicants picked one by one
 * (registration_ids, collected over several attaches).
 *
 * When the announcement is already visible the attached results show at once and are marked published
 * (ResultPublisher::publishResults, which also sets registrations.result_status); otherwise they appear at its
 * publish_at and `pengumuman:terbitkan` marks them published.
 */
class ResultAudience
{
    private BaseConnection $db;

    public function __construct(private readonly int $yearId, ?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Result announcements of the year (any status, not deleted), newest first, with the number of results
     * attached and whether each is visible now.
     *
     * @return list<array<string, mixed>>
     */
    public function announcements(): array
    {
        $rows = model(AnnouncementModel::class, false)
            ->where('academic_year_id', $this->yearId)
            ->where('kind', AnnouncementModel::RESULT)
            ->orderBy('publish_at IS NULL', 'DESC', false)
            ->orderBy('publish_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();

        if ($rows === []) {
            return [];
        }

        $counts = [];
        $ids    = array_map(static fn (array $r): int => (int) $r['id'], $rows);

        foreach ($this->db->table('admission_results')->select('announcement_id, COUNT(*) AS n')->whereIn('announcement_id', $ids)->groupBy('announcement_id')->get()->getResultArray() as $row) {
            $counts[(int) $row['announcement_id']] = (int) $row['n'];
        }

        foreach ($rows as &$row) {
            $row['attached'] = $counts[(int) $row['id']] ?? 0;
            $row['visible']  = AnnouncementModel::isVisible($row);
        }

        return $rows;
    }

    /**
     * Attaches the approved results of the given registrations.
     *
     * @param list<int>            $registrationIds
     * @param array<string, mixed> $filter          the list filter used, empty when picked one by one
     *
     * @return array{attached: int, draft: int, none: int, shown: int, published: int, visible: bool}
     *
     * @throws DomainException
     */
    public function attach(int $announcementId, array $registrationIds, array $filter, int $userId): array
    {
        $announcement = model(AnnouncementModel::class, false)->find($announcementId);

        if (! is_array($announcement) || $announcement['kind'] !== AnnouncementModel::RESULT || (int) $announcement['academic_year_id'] !== $this->yearId) {
            throw new DomainException(lang('HasilSeleksi.announcementNotFound'));
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $registrationIds), static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            throw new DomainException(lang('HasilSeleksi.nothingChosen'));
        }

        $now     = Time::now()->toDateTimeString();
        $visible = AnnouncementModel::isVisible($announcement, $now);

        $this->db->transBegin();

        try {
            $count = $this->attachRows($announcement, $ids, $userId, $now);
            $this->recordAudience($announcement, $filter, $filter === [] ? $ids : []);

            if ($visible && $count['attached'] > 0) {
                $count['published'] = (new ResultPublisher())->publishResults($announcementId, $now);
            }
        } catch (Throwable $e) {
            $this->db->transRollback();
            ResultPublisher::forget();

            throw $e;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            ResultPublisher::forget();

            throw new DomainException(lang('HasilSeleksi.saveFailed'));
        }

        $this->db->transCommit();
        ResultPublisher::announce();

        return $count + ['visible' => $visible];
    }

    /**
     * @param array<string, mixed> $announcement
     * @param list<int>            $ids
     *
     * @return array{attached: int, draft: int, none: int, shown: int, published: int}
     */
    private function attachRows(array $announcement, array $ids, int $userId, string $now): array
    {
        $count = ['attached' => 0, 'draft' => 0, 'none' => 0, 'shown' => 0, 'published' => 0];
        $id    = (int) $announcement['id'];

        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = $this->db->table('admission_results ar')
                ->select('ar.*, r.registration_number, s.full_name, an.status AS an_status, an.publish_at AS an_publish_at, an.title AS an_title')
                ->join('registrations r', 'r.id = ar.registration_id')
                ->join('students s', 's.id = r.student_id')
                ->join('announcements an', 'an.id = ar.announcement_id AND an.deleted_at IS NULL', 'left')
                ->whereIn('ar.registration_id', $chunk)
                ->where('r.academic_year_id', $this->yearId)
                ->where('r.deleted_at', null)
                ->where('r.status <>', 'cancelled')
                ->get()->getResultArray();

            $count['none'] += count($chunk) - count($rows);

            foreach ($rows as $row) {
                $current = $row['an_status'] === null ? null : ['status' => $row['an_status'], 'publish_at' => $row['an_publish_at']];

                if ($row['status'] === AdmissionResultModel::DRAFT) {
                    $count['draft']++;

                    continue;
                }

                if ($row['status'] === AdmissionResultModel::PUBLISHED || AnnouncementModel::isVisible($current, $now)) {
                    // Already shown to the parent: never moved to another announcement.
                    $count['shown']++;

                    continue;
                }

                if ((int) ($row['announcement_id'] ?? 0) === $id) {
                    $count['attached']++;

                    continue;
                }

                model(AdmissionResultModel::class, false)->update((int) $row['id'], [
                    'announcement_id' => $id,
                    'publish_at'      => $announcement['publish_at'],
                ]);
                service('audit')->log(
                    'result_attached',
                    'admission_results',
                    (int) $row['id'],
                    ['announcement_id' => $row['an_title'] === null ? null : (string) $row['an_title']],
                    ['announcement_id' => (string) $announcement['title']],
                    lang('HasilSeleksi.auditAttached', [$row['registration_number'], $row['full_name'], $announcement['title']]),
                    $userId,
                );
                $count['attached']++;
            }
        }

        return $count;
    }

    /**
     * Writes how results were attached into the announcement's audience (see the class comment).
     *
     * @param array<string, mixed> $announcement
     * @param array<string, mixed> $filter
     * @param list<int>            $picked
     */
    private function recordAudience(array $announcement, array $filter, array $picked): void
    {
        $audience = AnnouncementModel::audience($announcement);

        if ($filter !== []) {
            $kept     = array_key_exists('registration_ids', $audience) ? ['registration_ids' => $audience['registration_ids']] : [];
            $audience = $filter + $kept;
        }

        if ($picked !== []) {
            $known = array_map('intval', (array) ($audience['registration_ids'] ?? []));
            $all   = array_values(array_unique([...$known, ...$picked]));
            sort($all);
            $audience['registration_ids'] = $all;
        }

        $encoded = json_encode($audience, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if ($encoded !== json_encode(AnnouncementModel::audience($announcement), JSON_UNESCAPED_UNICODE)) {
            model(AnnouncementModel::class)->update((int) $announcement['id'], ['audience' => $encoded]);
        }
    }
}
