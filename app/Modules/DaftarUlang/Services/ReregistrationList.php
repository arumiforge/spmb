<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use App\Libraries\DataTable\TableParams;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\I18n\Time;
use Modules\DaftarUlang\Libraries\Eligibility;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\RegistrationStatus;

/**
 * The children Data Daftar Ulang works on (overhaul stage 15, D-160): the eligible registrations
 * (Libraries\Eligibility) of one academic year with their student, wave, the class they were accepted into
 * (the admission result's class, else the chosen one), the area statuses and the re-registration row (which
 * may not exist yet: the status always comes from registrations.reregistration_status, default "belum").
 * Used by the list, its XLSX download and the counts, so all of them see the same children.
 *
 * Filters (`filter[<key>]`): gelombang (wave id), kelas (accepted class id), status (re-registration), berkas
 * (administration / paper originals), wawancara (interview status only, never answers: D-126). Search: number
 * and name. Never selects anything from the interview tables.
 */
final class ReregistrationList
{
    /**
     * Columns of the list and the download. No economic data (D-126).
     */
    private const COLUMNS = 'r.id, r.registration_number, r.student_id, r.wave_id, r.contact_phone,'
        . ' r.reregistration_status, r.administration_status, r.interview_status, r.payment_status, r.equipment_status,'
        . ' s.full_name, s.gender, s.birth_place, s.birth_date, s.nisn, w.name AS wave_name,'
        . ' COALESCE(pc.name, c.name) AS class_name, COALESCE(er.class_type_id, r.class_type_id) AS accepted_class_id,'
        . ' rr.id AS reregistration_id, rr.confirmed_at, rr.proof_number, cu.full_name AS confirmed_by_name, cu.username AS confirmed_by_username';

    private BaseConnection $db;
    private string $now;

    public function __construct(private readonly int $yearId, ?BaseConnection $db = null, ?string $now = null)
    {
        $this->db  = $db ?? db_connect();
        $this->now = $now ?? Time::now()->toDateTimeString();
        // Read the setting before a builder exists: a query in between would reset the builder's aliases.
        Eligibility::placedOutcomes();
    }

    public function yearId(): int
    {
        return $this->yearId;
    }

    /**
     * Eligible registrations of the year with every joined table the list and the filters need. Without
     * $select the list columns are selected.
     */
    public function builder(?string $select = null): BaseBuilder
    {
        $builder = $this->db->table('registrations r');
        Eligibility::apply($builder, 'r', $this->now);

        return $builder
            ->join('students s', 's.id = r.student_id')
            ->join('registration_waves w', 'w.id = r.wave_id')
            ->join('class_types c', 'c.id = r.class_type_id')
            ->join('class_types pc', 'pc.id = er.class_type_id', 'left')
            ->join('reregistrations rr', 'rr.registration_id = r.id', 'left')
            ->join('users cu', 'cu.id = rr.confirmed_by', 'left')
            ->where('r.academic_year_id', $this->yearId)
            ->select($select ?? self::COLUMNS, false);
    }

    /**
     * The table parameters (sort, search, whitelisted filters), not yet read from a request.
     *
     * @param list<int> $waveIds
     * @param list<int> $classIds
     */
    public static function table(array $waveIds, array $classIds): TableParams
    {
        return TableParams::make()
            ->sortable([
                'nomor'      => 'r.registration_number',
                'nama'       => 's.full_name',
                'konfirmasi' => 'rr.confirmed_at',
            ], default: 'nomor')
            ->searchable(['r.registration_number', 's.full_name'])
            ->filter('gelombang', 'r.wave_id', $waveIds)
            ->filter('kelas', static function (BaseBuilder $query, mixed $value): void {
                $query->where('COALESCE(er.class_type_id, r.class_type_id) = ' . (int) $value, null, false);
            }, $classIds)
            ->filter('status', 'r.reregistration_status', RegistrationStatus::AREAS['reregistration_status'])
            ->filter('berkas', 'r.administration_status', RegistrationStatus::AREAS['administration_status'])
            ->filter('wawancara', 'r.interview_status', RegistrationStatus::AREAS['interview_status'])
            ->tiebreaker('r.id');
    }

    /**
     * Everything the list and the download share: the years, the chosen one (`?tahun=<id>`, else the current,
     * else the newest), its waves, the classes, the list and its table parameters read from the request.
     *
     * @return array{years: list<array<string, mixed>>, year: array<string, mixed>|null, waves: list<array<string, mixed>>, classes: list<array<string, mixed>>, list: self, table: TableParams}
     */
    public static function context(IncomingRequest $request): array
    {
        $years   = model(AcademicYearModel::class, false)->newestFirst();
        $byId    = array_column($years, null, 'id');
        $year    = $byId[(int) $request->getGet('tahun')] ?? model(AcademicYearModel::class, false)->current() ?? ($years[0] ?? null);
        $yearId  = (int) ($year['id'] ?? 0);
        $waves   = $yearId === 0 ? [] : model(RegistrationWaveModel::class, false)->forYear($yearId);
        $classes = model(ClassTypeModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
        $table   = self::table(
            array_map(static fn (array $w): int => (int) $w['id'], $waves),
            array_map(static fn (array $c): int => (int) $c['id'], $classes),
        )->fromRequest($request);

        return [
            'years'   => $years,
            'year'    => $year,
            'waves'   => $waves,
            'classes' => $classes,
            'list'    => new self($yearId),
            'table'   => $table,
        ];
    }
}
