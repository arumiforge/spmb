<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Models;

use CodeIgniter\Model;

/**
 * Admission results (table admission_results, D-124, D-156): one per registration. Status draft → approved →
 * published. An applicant sees a result only when it is attached to a visible result announcement
 * (visibleForRegistration); the status alone is never enough.
 *
 * Not Auditable: Services of the Hasil Seleksi package and Services\ResultPublisher write one meaningful audit
 * event per change and are the only writers. Shared interface of overhaul stage 13.
 */
class AdmissionResultModel extends Model
{
    public const DRAFT     = 'draft';
    public const APPROVED  = 'approved';
    public const PUBLISHED = 'published';

    /**
     * @var list<string>
     */
    public const STATUSES = [self::DRAFT, self::APPROVED, self::PUBLISHED];

    public const NOTE_MAX = 255;

    protected $table          = 'admission_results';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'registration_id', 'announcement_id', 'outcome', 'class_type_id', 'note', 'status', 'publish_at',
        'decided_by', 'approved_by', 'approved_at', 'published_at',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function forRegistration(int $registrationId): ?array
    {
        $row = $this->where('registration_id', $registrationId)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Results keyed by registration id.
     *
     * @param list<int> $registrationIds
     *
     * @return array<int, array<string, mixed>>
     */
    public function forRegistrations(array $registrationIds): array
    {
        if ($registrationIds === []) {
            return [];
        }

        $out = [];

        foreach ($this->whereIn('registration_id', $registrationIds)->findAll() as $row) {
            $out[(int) $row['registration_id']] = $row;
        }

        return $out;
    }

    /**
     * The result an applicant may see: approved or published, attached to a visible result announcement.
     * Returns the result row plus announcement_slug and announcement_title, or null.
     *
     * @return array<string, mixed>|null
     */
    public function visibleForRegistration(int $registrationId): ?array
    {
        $row = $this->where('registration_id', $registrationId)
            ->whereIn('status', [self::APPROVED, self::PUBLISHED])
            ->where('announcement_id IS NOT NULL')
            ->first();

        if (! is_array($row)) {
            return null;
        }

        $announcement = model(AnnouncementModel::class)->find((int) $row['announcement_id']);

        if (! is_array($announcement) || ($announcement['kind'] ?? '') !== AnnouncementModel::RESULT
                                      || ! AnnouncementModel::isVisible($announcement)) {
            return null;
        }

        $row['announcement_slug']  = $announcement['slug'];
        $row['announcement_title'] = $announcement['title'];
        $row['announcement']       = $announcement;

        return $row;
    }

    /**
     * Outcome label from settings, or the code itself when unknown.
     */
    public static function outcomeLabel(string $code): string
    {
        $outcomes = (array) setting('Pengumuman.outcomes');

        return (string) ($outcomes[$code] ?? $code);
    }
}
