<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Libraries;

use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * What an applicant may see of their admission result (D-124, D-156): only a result that
 * AdmissionResultModel::visibleForRegistration returns, i.e. approved or published and attached to a visible
 * result announcement. Drafts, results on a draft, future or deleted announcement and results without one
 * give null, so nothing of them reaches the status page props. Never on a cancelled registration. Read by
 * /cek-status/data after the access check; the card PDF and /kartu/<token> never show results.
 */
class PublishedResult
{
    /**
     * @param array<string, mixed> $registration registrations row (id, status)
     *
     * @return array{outcome: string, outcomeLabel: string, placed: bool, className: string|null, note: string|null, resultNote: string|null, announcement: array{title: string, url: string, date: string}}|null
     */
    public static function forRegistration(array $registration): ?array
    {
        if (($registration['status'] ?? '') === 'cancelled') {
            return null;
        }

        $result = model(AdmissionResultModel::class, false)->visibleForRegistration((int) $registration['id']);

        if ($result === null) {
            return null;
        }

        $class = $result['class_type_id'] === null ? null : model(ClassTypeModel::class, false)->withDeleted()->find((int) $result['class_type_id']);
        /** @var array<string, mixed> $announcement */
        $announcement = $result['announcement'];
        $note         = trim((string) ($result['note'] ?? ''));
        $resultNote   = trim((string) setting('Pengumuman.resultNote'));

        helper('ui');

        return [
            'outcome'      => (string) $result['outcome'],
            'outcomeLabel' => AdmissionResultModel::outcomeLabel((string) $result['outcome']),
            'placed'       => $class !== null,
            'className'    => $class === null ? null : localized($class, 'name'),
            'note'         => $note === '' ? null : $note,
            'resultNote'   => $resultNote === '' ? null : $resultNote,
            'announcement' => [
                'title' => AnnouncementModel::localized($announcement, 'title', function_exists('locale_current') ? locale_current() : 'id'),
                'url'   => site_url('pengumuman/' . $announcement['slug']),
                'date'  => tanggal_indo(substr((string) $announcement['publish_at'], 0, 10)),
            ],
        ];
    }
}
