<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Services;

use CodeIgniter\I18n\Time;
use DomainException;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * Writes of the announcements package (overhaul stage 13, D-124, D-156): create, edit, delete a draft, approve with
 * a publish time, return to draft with a reason and publish now. Every change writes one audit row: `created`,
 * `updated`, `deleted` with the changed columns, and the workflow events of Config/Audit.php
 * (`announcement_approved`, `announcement_returned`; `announcement_published` comes from ResultPublisher).
 *
 * The audit rows are written here because AnnouncementModel uses Auditable without registering its callbacks;
 * if the model starts registering them, drop the created/updated/deleted calls below to avoid double rows.
 *
 * Workflow: draft → approved (visible from publish_at, checked at query time) → published (marked by
 * ResultPublisher, hourly or "Terbitkan sekarang"). Editing an approved or published announcement sends it back to
 * draft, so a changed text is never shown before it is approved again.
 */
class AnnouncementService
{
    public const BODY_MAX   = 20000;
    public const REASON_MIN = 5;
    public const REASON_MAX = 255;

    /**
     * Columns written from the form.
     */
    public const FIELDS = ['kind', 'wave_id', 'title', 'title_en', 'title_ar', 'body', 'body_en', 'body_ar', 'publish_at'];

    private AnnouncementModel $model;

    public function __construct()
    {
        $this->model = model(AnnouncementModel::class, false);
    }

    /**
     * A new draft. Returns its id.
     *
     * @param array<string, mixed> $data FIELDS (checked by the controller)
     */
    public function create(int $academicYearId, array $data, ?int $userId): int
    {
        $row = [
            ...array_intersect_key($data, array_flip(self::FIELDS)),
            'academic_year_id' => $academicYearId,
            'slug'             => $this->uniqueSlug((string) $data['title']),
            'status'           => AnnouncementModel::DRAFT,
            'created_by'       => $userId,
        ];

        $id = (int) $this->model->insert($row);
        service('audit')->log('created', 'announcements', $id, null, $this->auditable($row), (string) $row['title']);

        return $id;
    }

    /**
     * Saves the form on an existing announcement. When something changed, an approved or published one goes back
     * to draft (approval cleared). The slug follows the title until the announcement has been shown on the website.
     *
     * @param array<string, mixed> $data FIELDS (checked by the controller)
     *
     * @return 'returned'|'saved'|'unchanged'
     */
    public function update(int $id, array $data): string
    {
        $before  = $this->findOrFail($id);
        $changes = array_intersect_key($data, array_flip(self::FIELDS));

        // The form sends minutes only: the same minute keeps the stored time (approval stores seconds).
        if (array_key_exists('publish_at', $changes) && $changes['publish_at'] !== null
            && substr((string) $changes['publish_at'], 0, 16) === substr((string) ($before['publish_at'] ?? ''), 0, 16)) {
            unset($changes['publish_at']);
        }

        if (service('audit')->diff($before, $changes)[1] === []) {
            return 'unchanged';
        }

        $returned = $before['status'] !== AnnouncementModel::DRAFT;

        if ($returned) {
            $changes += ['status' => AnnouncementModel::DRAFT, 'approved_by' => null, 'approved_at' => null, 'published_at' => null];
        }

        if (! self::hasBeenPublic($before) && ($changes['title'] ?? $before['title']) !== $before['title']) {
            $changes['slug'] = $this->uniqueSlug((string) $changes['title'], $id);
        }

        [$old, $new] = service('audit')->diff($before, $changes);

        $this->model->update($id, $changes);
        service('audit')->log(
            'updated',
            'announcements',
            $id,
            $old,
            $new,
            $returned ? lang('Pengumuman.audit.editedBackToDraft', [], 'id') : (string) ($changes['title'] ?? $before['title']),
        );

        return $returned ? 'returned' : 'saved';
    }

    /**
     * Soft-deletes a draft; an approved or published announcement must be returned to draft first.
     */
    public function delete(int $id): void
    {
        $row = $this->findOrFail($id);

        if ($row['status'] !== AnnouncementModel::DRAFT) {
            throw new DomainException(lang('Pengumuman.deleteOnlyDraft'));
        }

        $this->model->delete($id);
        service('audit')->log('deleted', 'announcements', $id, $this->auditable($row), null, (string) $row['title']);
    }

    /**
     * "Setujui dan jadwalkan": a draft becomes approved and is visible from $publishAt (Y-m-d H:i:s).
     */
    public function approve(int $id, string $publishAt, ?int $userId): void
    {
        $row = $this->findOrFail($id);

        if ($row['status'] !== AnnouncementModel::DRAFT) {
            throw new DomainException(lang('Pengumuman.approveOnlyDraft'));
        }

        $now = Time::now()->toDateTimeString();
        $this->model->update($id, [
            'status'      => AnnouncementModel::APPROVED,
            'approved_by' => $userId,
            'approved_at' => $now,
            'publish_at'  => $publishAt,
        ]);
        service('audit')->log(
            'announcement_approved',
            'announcements',
            $id,
            ['status' => $row['status'], 'publish_at' => $row['publish_at']],
            ['status' => AnnouncementModel::APPROVED, 'publish_at' => $publishAt],
            (string) $row['title'],
        );
    }

    /**
     * "Kembalikan ke draf": an approved or published announcement disappears from the website and can be edited
     * again. The reason is kept in the audit log.
     */
    public function returnToDraft(int $id, string $reason): void
    {
        $row = $this->findOrFail($id);

        if ($row['status'] === AnnouncementModel::DRAFT) {
            throw new DomainException(lang('Pengumuman.returnOnlyApproved'));
        }

        $this->model->update($id, [
            'status'       => AnnouncementModel::DRAFT,
            'approved_by'  => null,
            'approved_at'  => null,
            'published_at' => null,
        ]);
        service('audit')->log(
            'announcement_returned',
            'announcements',
            $id,
            ['status' => $row['status']],
            ['status' => AnnouncementModel::DRAFT, 'reason' => $reason],
            mb_substr($reason, 0, 255),
        );
    }

    /**
     * "Terbitkan sekarang": a draft or a scheduled announcement is approved (when it was not yet), its publish time
     * becomes now when it was later, and ResultPublisher marks it published (with the results of a result
     * announcement).
     */
    public function publishNow(int $id, ?int $userId): void
    {
        $row = $this->findOrFail($id);

        if ($row['status'] === AnnouncementModel::PUBLISHED) {
            throw new DomainException(lang('Pengumuman.alreadyPublished'));
        }

        $now = Time::now()->toDateTimeString();

        if ($row['status'] === AnnouncementModel::DRAFT) {
            $this->approve($id, $now, $userId);
        } elseif ((string) ($row['publish_at'] ?? '') === '' || $row['publish_at'] > $now) {
            $this->model->update($id, ['publish_at' => $now]);
        }

        (new ResultPublisher())->publish($this->findOrFail($id), $now);
    }

    /**
     * A slug from the title, unique among all announcements (deleted ones too: the column is unique).
     */
    public function uniqueSlug(string $title, ?int $exceptId = null): string
    {
        helper('text');
        $base = url_title(convert_accented_characters($title), '-', true);
        $base = trim(mb_substr($base, 0, AnnouncementModel::SLUG_MAX - 4), '-');

        if ($base === '' || ctype_digit($base)) {
            $base = 'pengumuman' . ($base === '' ? '' : '-' . $base);
        }

        $slug = $base;

        for ($n = 2; $this->slugTaken($slug, $exceptId); $n++) {
            $slug = $base . '-' . $n;
        }

        return $slug;
    }

    /**
     * Whether the announcement has been on the website (its address may be shared, so the slug stays).
     *
     * @param array<string, mixed> $row
     */
    public static function hasBeenPublic(array $row): bool
    {
        return ($row['published_at'] ?? null) !== null || AnnouncementModel::isVisible($row);
    }

    /**
     * @return array<string, mixed>
     */
    public function findOrFail(int $id): array
    {
        $row = $this->model->find($id);

        if (! is_array($row)) {
            throw new DomainException(lang('Pengumuman.notFound'));
        }

        return $row;
    }

    private function slugTaken(string $slug, ?int $exceptId): bool
    {
        $query = db_connect()->table('announcements')->where('slug', $slug);

        if ($exceptId !== null) {
            $query->where('id <>', $exceptId);
        }

        return $query->countAllResults() > 0;
    }

    /**
     * The columns worth keeping in the audit log (no empty translations).
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function auditable(array $row): array
    {
        $keep = ['academic_year_id', 'wave_id', 'kind', 'slug', 'title', 'title_en', 'title_ar', 'body', 'body_en', 'body_ar', 'status', 'publish_at'];

        return array_filter(array_intersect_key($row, array_flip($keep)), static fn ($v): bool => $v !== null && $v !== '');
    }
}
