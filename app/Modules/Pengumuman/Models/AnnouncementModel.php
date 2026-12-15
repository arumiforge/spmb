<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\I18n\Time;
use CodeIgniter\Model;

/**
 * Announcements (table announcements, D-124, D-156). Status draft → approved → published. An announcement is
 * visible to the public and to applicants when it is approved or published AND publish_at has passed; the
 * check runs at query time (visible()), so a scheduled one appears on the minute even between the hourly
 * `pengumuman:terbitkan` runs, which only mark due ones published and sync the results.
 *
 * Shared interface of overhaul stage 13: packages use the constants and the documented methods.
 */
class AnnouncementModel extends Model
{
    use Auditable;

    public const DRAFT     = 'draft';
    public const APPROVED  = 'approved';
    public const PUBLISHED = 'published';

    /**
     * @var list<string>
     */
    public const STATUSES = [self::DRAFT, self::APPROVED, self::PUBLISHED];

    public const GENERAL = 'general';
    public const RESULT  = 'result';

    /**
     * @var list<string>
     */
    public const KINDS = [self::GENERAL, self::RESULT];

    public const TITLE_MAX = 200;
    public const SLUG_MAX  = 120;

    protected $table          = 'announcements';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'academic_year_id', 'wave_id', 'kind', 'slug', 'title', 'title_en', 'title_ar', 'body', 'body_en',
        'body_ar', 'audience', 'status', 'approved_by', 'approved_at', 'publish_at', 'published_at', 'created_by',
    ];

    /**
     * Limits the next query to visible announcements (approved or published, publish_at reached).
     */
    public function visible(?string $now = null): static
    {
        $now ??= Time::now()->toDateTimeString();

        return $this->whereIn($this->table . '.status', [self::APPROVED, self::PUBLISHED])
            ->where($this->table . '.publish_at IS NOT NULL')
            ->where($this->table . '.publish_at <=', $now);
    }

    /**
     * Whether one row (as returned by find) is visible now.
     *
     * @param array<string, mixed>|null $row
     */
    public static function isVisible(?array $row, ?string $now = null): bool
    {
        if ($row === null || ! in_array($row['status'] ?? null, [self::APPROVED, self::PUBLISHED], true)) {
            return false;
        }

        $publishAt = (string) ($row['publish_at'] ?? '');

        return $publishAt !== '' && $publishAt <= ($now ?? Time::now()->toDateTimeString());
    }

    /**
     * A visible announcement by slug, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findVisibleBySlug(string $slug): ?array
    {
        $row = $this->visible()->where('slug', $slug)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Approved announcements whose publish_at has passed but are not yet marked published.
     *
     * @return list<array<string, mixed>>
     */
    public function due(?string $now = null): array
    {
        return $this->where('status', self::APPROVED)
            ->where('publish_at IS NOT NULL')
            ->where('publish_at <=', $now ?? Time::now()->toDateTimeString())
            ->orderBy('publish_at')
            ->findAll();
    }

    /**
     * Decoded audience filter of a result announcement.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function audience(array $row): array
    {
        $value = $row['audience'] ?? null;

        if (is_array($value)) {
            return $value;
        }

        $decoded = is_string($value) && $value !== '' ? json_decode($value, true) : null;

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Title or body in the given locale, falling back to Indonesian.
     *
     * @param array<string, mixed> $row
     */
    public static function localized(array $row, string $field, string $locale): string
    {
        if ($locale !== 'id') {
            $value = trim((string) ($row[$field . '_' . $locale] ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return (string) ($row[$field] ?? '');
    }
}
