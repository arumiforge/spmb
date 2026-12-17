<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Services;

use CodeIgniter\Events\Events;
use CodeIgniter\I18n\Time;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * Marks due announcements published (D-156): every approved announcement whose publish_at has passed becomes
 * published, and for a result announcement its attached approved results become published and their
 * registrations get result_status = published. Run hourly by `pengumuman:terbitkan`; visibility itself never
 * waits for this (AnnouncementModel::visible). Idempotent.
 */
class ResultPublisher
{
    /**
     * @return array{announcements: int, results: int}
     */
    public function publishDue(?string $now = null): array
    {
        $now ??= Time::now()->toDateTimeString();
        $announcements = model(AnnouncementModel::class);
        $count         = ['announcements' => 0, 'results' => 0];

        foreach ($announcements->due($now) as $row) {
            $count['results'] += $this->publish($row, $now);
            $count['announcements']++;
        }

        return $count;
    }

    /**
     * Publishes one announcement (approved, publish_at reached) and its attached results. Returns the number
     * of results published.
     *
     * @param array<string, mixed> $announcement
     */
    public function publish(array $announcement, ?string $now = null): int
    {
        $now ??= Time::now()->toDateTimeString();
        $id = (int) $announcement['id'];
        $db = db_connect();

        $db->transStart();
        model(AnnouncementModel::class)->update($id, [
            'status'       => AnnouncementModel::PUBLISHED,
            'published_at' => $now,
        ]);
        service('audit')->log('announcement_published', 'announcements', $id, ['status' => $announcement['status']], ['status' => AnnouncementModel::PUBLISHED], (string) $announcement['title']);

        $published = 0;

        if (($announcement['kind'] ?? '') === AnnouncementModel::RESULT) {
            $published = $this->publishResults($id, $now);
        }
        $db->transComplete();

        return $published;
    }

    /**
     * Marks the approved results of a result announcement published and syncs registrations.result_status.
     */
    public function publishResults(int $announcementId, string $now): int
    {
        $results = model(AdmissionResultModel::class);
        $rows    = $results->where('announcement_id', $announcementId)
            ->where('status', AdmissionResultModel::APPROVED)
            ->findAll();

        if ($rows === []) {
            return 0;
        }

        $ids    = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $regIds = array_map(static fn (array $r): int => (int) $r['registration_id'], $rows);

        $results->builder()->whereIn('id', $ids)->update([
            'status'       => AdmissionResultModel::PUBLISHED,
            'published_at' => $now,
            'updated_at'   => $now,
        ]);
        model(RegistrationModel::class)->builder()->whereIn('id', $regIds)->update([
            'result_status' => 'published',
            'updated_at'    => $now,
        ]);

        foreach ($rows as $row) {
            service('audit')->log('result_published', 'admission_results', (int) $row['id'], ['status' => AdmissionResultModel::APPROVED], ['status' => AdmissionResultModel::PUBLISHED]);
        }

        Events::trigger('results_published', $announcementId, $regIds);

        return count($rows);
    }
}
