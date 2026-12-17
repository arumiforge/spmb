<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\I18n\Time;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationStatus;
use Modules\Pendaftaran\Services\WhatsAppLinks;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestSessionModel;

/**
 * Who a send-out on Kirim Pesan goes to (D-125, D-158): registrations of one academic year (default: the current
 * one), either by filters or by picked registration ids. Cancelled and deleted registrations are left out, unless
 * the status filter asks for cancelled ones.
 *
 * Filters (all whitelisted against options()): gelombang (wave id), sesi (test session id, Tes on), kelas (class
 * id), status (registration status), berkas (document status, Berkas on), tes (test status, Tes on) and hasil
 * (outcome code of a result the applicant can see, Pengumuman on). Rows come joined like
 * RegistrationModel::listing() so PlaceholderValues can read them; they stay on the server.
 */
final class RecipientQuery
{
    public const FILTERS  = ['gelombang', 'sesi', 'kelas', 'status', 'berkas', 'tes', 'hasil'];
    public const MAX_IDS  = 2000;
    public const SEARCH_N = 20;

    private readonly int $yearId;
    private readonly bool $tes;
    private readonly bool $berkas;
    private readonly bool $pengumuman;

    /**
     * @var array<string, list<array{value: string, label: string}>>|null
     */
    private ?array $options = null;

    public function __construct(?int $yearId = null, ?bool $tes = null, ?bool $berkas = null, ?bool $pengumuman = null)
    {
        $modules          = service('modules');
        $this->yearId     = $yearId ?? (int) model(AcademicYearModel::class, false)->currentId();
        $this->tes        = $tes ?? $modules->isEnabled('Tes');
        $this->berkas     = $berkas ?? $modules->isEnabled('Berkas');
        $this->pengumuman = $pengumuman ?? $modules->isEnabled('Pengumuman');
    }

    public function yearId(): int
    {
        return $this->yearId;
    }

    /**
     * Choices of every filter that is available, as value/label pairs (also the whitelist).
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    public function options(): array
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $status = static fn (string $group, array $codes): array => array_map(
            static fn (string $code): array => ['value' => $code, 'label' => lang('Status.' . $group . '.' . $code)],
            $codes,
        );

        $waves   = $this->yearId === 0 ? [] : model(RegistrationWaveModel::class, false)->forYear($this->yearId);
        $classes = model(ClassTypeModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();

        $options = [
            'gelombang' => array_map(static fn (array $w): array => ['value' => (string) $w['id'], 'label' => (string) $w['name']], $waves),
            'sesi'      => [],
            'kelas'     => array_map(static fn (array $c): array => ['value' => (string) $c['id'], 'label' => (string) $c['name']], $classes),
            'status'    => $status('applicant', RegistrationStatus::AREAS['status']),
            'berkas'    => $this->berkas ? $status('documents', RegistrationStatus::AREAS['document_status']) : [],
            'tes'       => $this->tes ? $status('test', RegistrationStatus::AREAS['test_status']) : [],
            'hasil'     => [],
        ];

        if ($this->tes && $this->yearId !== 0) {
            helper(['ui', 'locale']);
            $options['sesi'] = array_map(static fn (array $s): array => [
                'value' => (string) $s['id'],
                'label' => implode(' · ', array_filter([
                    trim((string) ($s['label'] ?? '')),
                    TestSchedule::dayLabel((string) $s['test_date']),
                    TestSchedule::timeLabel((string) $s['starts_at'], (string) $s['ends_at']),
                    trim((string) ($s['room_name'] ?? '')),
                ], static fn (string $part): bool => $part !== '')),
            ], model(TestSessionModel::class, false)->withStats(['academic_year_id' => $this->yearId]));
        }

        if ($this->pengumuman) {
            foreach ((array) setting('Pengumuman.outcomes') as $code => $label) {
                $options['hasil'][] = ['value' => (string) $code, 'label' => (string) $label];
            }
        }

        return $this->options = $options;
    }

    /**
     * The audience as posted or in the query string, cleaned: only known filters with allowed values, and
     * picked ids (positive integers, at most MAX_IDS). Picked ids win over filters.
     *
     * @param array<string, mixed> $input ['filter' => [key => value], 'pilih' => '1,2' or [1, 2]]
     *
     * @return array{filters: array<string, string>, ids: list<int>}
     */
    public function audience(array $input): array
    {
        $ids = $input['pilih'] ?? [];

        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        $ids = is_array($ids) ? $ids : [];
        $ids = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_scalar($id) ? (int) $id : 0, $ids),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids !== []) {
            return ['filters' => [], 'ids' => array_slice($ids, 0, self::MAX_IDS)];
        }

        $filters = [];
        $posted  = is_array($input['filter'] ?? null) ? $input['filter'] : [];

        foreach ($this->options() as $key => $choices) {
            $value = $posted[$key] ?? null;

            if (is_string($value) && in_array($value, array_column($choices, 'value'), true)) {
                $filters[$key] = $value;
            }
        }

        return ['filters' => $filters, 'ids' => []];
    }

    /**
     * The registrations of the audience (listing() columns), not yet ordered.
     *
     * @param array{filters: array<string, string>, ids: list<int>} $audience from audience()
     */
    public function builder(array $audience): BaseBuilder
    {
        $builder = model(RegistrationModel::class, false)->listing()
            ->where('r.academic_year_id', $this->yearId);
        $filters = $audience['filters'];

        if ($audience['ids'] !== []) {
            $builder->whereIn('r.id', $audience['ids']);
        }

        if (($filters['status'] ?? null) !== null) {
            $builder->where('r.status', $filters['status']);
        } else {
            $builder->where('r.status <>', 'cancelled');
        }

        foreach (['gelombang' => 'r.wave_id', 'kelas' => 'r.class_type_id'] as $key => $column) {
            if (isset($filters[$key])) {
                $builder->where($column, (int) $filters[$key]);
            }
        }

        if (isset($filters['berkas'])) {
            $builder->where('r.document_status', $filters['berkas']);
        }

        if (isset($filters['tes'])) {
            $builder->where('r.test_status', $filters['tes']);
        }

        $db = $builder->db();

        if (isset($filters['sesi'])) {
            $builder->where('r.id IN (SELECT ta.registration_id FROM ' . $db->prefixTable('test_assignments') . ' ta WHERE ta.session_id = ' . (int) $filters['sesi'] . ')', null, false);
        }

        if (isset($filters['hasil'])) {
            $now = $db->escape(Time::now()->toDateTimeString());
            // Only results the applicant can see (D-156): approved or published, on a visible result announcement.
            $builder->where(
                'r.id IN (SELECT ar.registration_id FROM ' . $db->prefixTable('admission_results') . ' ar'
                . ' JOIN ' . $db->prefixTable('announcements') . ' an ON an.id = ar.announcement_id AND an.deleted_at IS NULL'
                . " WHERE ar.outcome = {$db->escape($filters['hasil'])}"
                . " AND ar.status IN ('" . AdmissionResultModel::APPROVED . "', '" . AdmissionResultModel::PUBLISHED . "')"
                . " AND an.kind = 'result' AND an.status IN ('approved', 'published')"
                . " AND an.publish_at IS NOT NULL AND an.publish_at <= {$now})",
                null,
                false,
            );
        }

        return $builder;
    }

    /**
     * How many children the audience holds and how many of them have no valid WhatsApp number.
     *
     * @param array{filters: array<string, string>, ids: list<int>} $audience
     *
     * @return array{total: int, valid: int, skipped: int}
     */
    public function summary(array $audience): array
    {
        $phones = $this->builder($audience)->select('r.contact_phone', false)->get()->getResultArray();
        $valid  = count(array_filter($phones, static fn (array $r): bool => WhatsAppLinks::normalise((string) $r['contact_phone']) !== null));

        return ['total' => count($phones), 'valid' => $valid, 'skipped' => count($phones) - $valid];
    }

    /**
     * The rows of the audience by name then number (listing() columns).
     *
     * @param array{filters: array<string, string>, ids: list<int>} $audience
     *
     * @return list<array<string, mixed>>
     */
    public function rows(array $audience, ?int $limit = null, int $offset = 0): array
    {
        $builder = $this->builder($audience)->orderBy('s.full_name', 'ASC')->orderBy('r.registration_number', 'ASC');

        if ($limit !== null) {
            $builder->limit($limit, $offset);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Children of the year to pick by name or number (cancelled ones left out).
     *
     * @return list<array{id: int, name: string, number: string, className: string, hasNumber: bool}>
     */
    public function search(string $q): array
    {
        $q = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $q)), 0, 100);

        if (mb_strlen($q) < 2) {
            return [];
        }

        $builder = $this->builder(['filters' => [], 'ids' => []]);
        $escape  = $builder->db()->likeEscapeChar;

        // Every word in the name or the number; % and _ match literally (as TableParams does).
        foreach (array_slice(array_unique(explode(' ', $q)), 0, 5) as $word) {
            $word = str_replace([$escape, '%', '_'], [$escape . $escape, $escape . '%', $escape . '_'], $word);
            $builder->groupStart()->like('s.full_name', $word)->orLike('r.registration_number', $word)->groupEnd();
        }

        return array_map(self::pickedRow(...), $builder->orderBy('s.full_name', 'ASC')->limit(self::SEARCH_N)->get()->getResultArray());
    }

    /**
     * The picked children (for the chips on the screen), in name order.
     *
     * @param list<int> $ids
     *
     * @return list<array{id: int, name: string, number: string, className: string, hasNumber: bool}>
     */
    public function picked(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_map(self::pickedRow(...), $this->rows(['filters' => [], 'ids' => $ids]));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{id: int, name: string, number: string, className: string, hasNumber: bool}
     */
    public static function pickedRow(array $row): array
    {
        return [
            'id'        => (int) $row['id'],
            'name'      => (string) $row['full_name'],
            'number'    => (string) $row['registration_number'],
            'className' => (string) $row['class_name'],
            'hasNumber' => WhatsAppLinks::normalise((string) $row['contact_phone']) !== null,
        ];
    }
}
