<?php

declare(strict_types=1);

namespace Modules\Pengumuman\Services;

use App\Libraries\DataTable\TableParams;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * The registrations Hasil Seleksi works on (overhaul stage 13, D-124, D-156): every registration of one
 * academic year that is not cancelled or deleted, with its admission result, the announcement it is attached
 * to, and (Tes on) its test session and score summary. Used by the list, the bulk actions "for every row of
 * the filter" and their preview counts, so all three see the same rows.
 *
 * Filters (query string `filter[<key>]`): gelombang (wave id), kelas (chosen class id), sesi (test session id,
 * Tes on), hasil (outcome code or `belum` = no result yet), status (`belum`, `draf`, `disetujui`, `diumumkan`),
 * pengumuman (announcement id or `tanpa` = a result not attached yet). Search: number and name.
 */
class ResultQuery
{
    /**
     * Values of filter[status] => admission_results.status (`belum` = no result row).
     */
    public const STATUS_FILTER = [
        'belum'     => 'none',
        'draf'      => AdmissionResultModel::DRAFT,
        'disetujui' => AdmissionResultModel::APPROVED,
        'diumumkan' => AdmissionResultModel::PUBLISHED,
    ];

    public const NO_RESULT = 'belum';
    public const DETACHED  = 'tanpa';

    private BaseConnection $db;

    private string $now;

    public function __construct(private readonly int $yearId, private readonly bool $tes, ?BaseConnection $db = null, ?string $now = null)
    {
        $this->db  = $db ?? db_connect();
        $this->now = $now ?? Time::now()->toDateTimeString();
    }

    public function tes(): bool
    {
        return $this->tes;
    }

    /**
     * The table parameters (sort, search, whitelisted filters).
     *
     * @param list<int>    $waveIds
     * @param list<int>    $classIds
     * @param list<int>    $sessionIds
     * @param list<string> $outcomes
     * @param list<int>    $announcementIds
     */
    public function table(array $waveIds, array $classIds, array $sessionIds, array $outcomes, array $announcementIds): TableParams
    {
        $sortable = ['nomor' => 'r.registration_number', 'nama' => 's.full_name'];

        if ($this->tes) {
            $sortable['nilai']  = 'ts.weighted_total';
            $sortable['jumlah'] = 'ts.total';
        }

        $outcomeValues = [self::NO_RESULT => self::NO_RESULT];

        foreach ($outcomes as $code) {
            $outcomeValues[$code] = $code;
        }

        $announcementValues = [self::DETACHED => 0];

        foreach ($announcementIds as $id) {
            $announcementValues[(string) $id] = $id;
        }

        $table = TableParams::make()
            ->sortable($sortable, default: 'nomor')
            ->searchable(['r.registration_number', 's.full_name'])
            ->filter('gelombang', 'r.wave_id', $waveIds)
            ->filter('kelas', 'r.class_type_id', $classIds)
            ->filter('hasil', static function (BaseBuilder $query, mixed $value): void {
                $value === self::NO_RESULT ? $query->where('ar.id IS NULL', null, false) : $query->where('ar.outcome', (string) $value);
            }, $outcomeValues)
            ->filter('status', static function (BaseBuilder $query, mixed $value): void {
                $value === 'none' ? $query->where('ar.id IS NULL', null, false) : $query->where('ar.status', (string) $value);
            }, self::STATUS_FILTER)
            ->filter('pengumuman', static function (BaseBuilder $query, mixed $value): void {
                if ((int) $value === 0) {
                    $query->where('ar.id IS NOT NULL', null, false)->where('ar.announcement_id IS NULL', null, false);
                } else {
                    $query->where('ar.announcement_id', (int) $value);
                }
            }, $announcementValues)
            ->tiebreaker('r.id');

        if ($this->tes) {
            $table->filter('sesi', 'ta.session_id', $sessionIds);
        }

        return $table;
    }

    /**
     * Registrations of the year (not cancelled, not deleted) with every joined table the list and the filters
     * need. Without $select the list columns are selected.
     */
    public function builder(?string $select = null): BaseBuilder
    {
        $builder = $this->db->table('registrations r')
            ->join('students s', 's.id = r.student_id')
            ->join('registration_waves w', 'w.id = r.wave_id')
            ->join('class_types c', 'c.id = r.class_type_id')
            ->join('admission_results ar', 'ar.registration_id = r.id', 'left')
            ->join('class_types pc', 'pc.id = ar.class_type_id', 'left')
            ->join('announcements an', 'an.id = ar.announcement_id AND an.deleted_at IS NULL', 'left')
            ->where('r.academic_year_id', $this->yearId)
            ->where('r.deleted_at', null)
            ->where('r.status <>', 'cancelled');

        $columns = 'r.id, r.registration_number, r.class_type_id, r.wave_id, s.full_name, w.name AS wave_name, c.name AS class_name,'
            . ' ar.id AS result_id, ar.outcome, ar.class_type_id AS placed_class_id, pc.name AS placed_class_name, ar.note,'
            . ' ar.status AS admission_status, ar.announcement_id, an.title AS announcement_title, an.status AS announcement_status,'
            . ' an.publish_at AS announcement_publish_at';

        if ($this->tes) {
            $builder->join('test_assignments ta', 'ta.registration_id = r.id', 'left')
                ->join('test_sessions tss', 'tss.id = ta.session_id AND tss.deleted_at IS NULL', 'left')
                ->join('test_rooms trm', 'trm.id = tss.room_id', 'left')
                ->join('test_summaries ts', 'ts.registration_id = r.id', 'left');
            $columns .= ', tss.id AS session_id, tss.label AS session_label, tss.test_date AS session_date, trm.name AS room_name,'
                . ' ts.total AS score_total, ts.weighted_total AS score_weighted, ts.status AS score_status';
        }

        return $builder->select($select ?? $columns, $select === null);
    }

    /**
     * Ids of every registration that matches the table's filters and search (bulk "for the filter").
     *
     * @return list<int>
     */
    public function ids(TableParams $table): array
    {
        $builder = $this->builder('r.id');
        $table->applyWhere($builder);

        return array_map(static fn (array $row): int => (int) $row['id'], $builder->orderBy('r.id')->get()->getResultArray());
    }

    /**
     * Counts of the rows that match the table's filters and search, for the tiles and the previews of the
     * bulk actions: total, none (no result), draft, approved, published, attachable (approved and not on a
     * visible announcement) and draftOnVisible (drafts still attached to a visible announcement).
     *
     * @return array{total: int, none: int, draft: int, approved: int, published: int, attachable: int, draftOnVisible: int}
     */
    public function counts(TableParams $table): array
    {
        $visible = $this->visibleSql();
        $select  = 'COUNT(*) AS total,'
            . ' COALESCE(SUM(ar.id IS NULL), 0) AS none,'
            . " COALESCE(SUM(ar.status = 'draft'), 0) AS draft,"
            . " COALESCE(SUM(ar.status = 'approved'), 0) AS approved,"
            . " COALESCE(SUM(ar.status = 'published'), 0) AS published,"
            . " COALESCE(SUM(ar.status = 'approved' AND NOT ({$visible})), 0) AS attachable,"
            . " COALESCE(SUM(ar.status = 'draft' AND ({$visible})), 0) AS draftOnVisible";
        $builder = $this->builder($select);
        $table->applyWhere($builder);
        $row = $builder->get()->getRowArray() ?? [];

        $out = [];

        foreach (['total', 'none', 'draft', 'approved', 'published', 'attachable', 'draftOnVisible'] as $key) {
            $out[$key] = (int) ($row[$key] ?? 0);
        }

        return $out;
    }

    /**
     * SQL that is true when the joined announcement `an` is visible now (AnnouncementModel::visible()).
     */
    public function visibleSql(): string
    {
        return "(an.id IS NOT NULL AND an.status IN ('" . AnnouncementModel::APPROVED . "', '" . AnnouncementModel::PUBLISHED . "')"
            . ' AND an.publish_at IS NOT NULL AND an.publish_at <= ' . $this->db->escape($this->now) . ')';
    }

    public function now(): string
    {
        return $this->now;
    }
}
