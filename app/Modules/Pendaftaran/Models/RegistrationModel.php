<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Registrations: one per student and academic year (D-133), replacing `applicants` with the same ids.
 * Every write goes through this model so it is audited (D-015); area statuses change through
 * RegistrationStatus so registration_history follows.
 */
class RegistrationModel extends Model
{
    use Auditable;

    /**
     * Student columns that joined reads (withStudent(), listing()) add to a registration row.
     */
    public const STUDENT_COLUMNS = [
        'full_name', 'name_key', 'gender', 'birth_place', 'birth_date', 'nik', 'nisn', 'kk_number', 'religion',
        'address', 'rt', 'rw', 'village', 'district', 'regency', 'province',
        'village_code', 'district_code', 'regency_code', 'province_code', 'postal_code', 'child_order', 'siblings_count',
        'phone', 'achievements',
    ];

    protected $table          = 'registrations';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'student_id', 'academic_year_id', 'registration_number', 'wave_id', 'initial_wave_number', 'class_type_id', 'initial_class_code',
        'method', 'channel', 'origin_school_id', 'origin_school_name', 'origin_school_npsn', 'origin_school_type', 'graduation_year',
        'has_guardian', 'contact_phone', 'contact_phone_owner', 'alt_phone', 'contact_email',
        'status', 'document_status', 'test_status', 'result_status', 'reregistration_status', 'payment_status',
        'equipment_status', 'administration_status', 'interview_status',
        'possible_duplicate', 'access_token_hash', 'notes', 'created_by', 'registered_at',
    ];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Registrations joined with their student (student columns as in STUDENT_COLUMNS), the academic
     * year code, the wave name and number, and the class name and code. Deleted registrations are left
     * out unless $withDeleted.
     */
    public function listing(bool $withDeleted = false): BaseBuilder
    {
        $student = implode(', ', array_map(static fn (string $c): string => 's.' . $c, self::STUDENT_COLUMNS));
        $builder = $this->db->table($this->table . ' r')
            ->select('r.*, ' . $student . ', y.code AS academic_year, w.name AS wave_name, w.number AS wave_number, c.name AS class_name, c.code AS class_code')
            ->join('students s', 's.id = r.student_id')
            ->join('academic_years y', 'y.id = r.academic_year_id')
            ->join('registration_waves w', 'w.id = r.wave_id')
            ->join('class_types c', 'c.id = r.class_type_id');

        if (! $withDeleted) {
            $builder->where('r.deleted_at', null);
        }

        return $builder;
    }

    /**
     * One registration with its student columns (see listing()), or null.
     *
     * @return array<string, mixed>|null
     */
    public function withStudent(int $id, bool $withDeleted = false): ?array
    {
        $row = $this->listing($withDeleted)->where('r.id', $id)->get(1)->getRowArray();

        return $row ?: null;
    }

    /**
     * The registration with this number and the student's date of birth (public status check, D-008,
     * D-122), joined as withStudent(), or null. Case and spaces in the number are ignored.
     *
     * @return array<string, mixed>|null
     */
    public function findByNumberAndBirthDate(string $number, string $date): ?array
    {
        $number = strtoupper(preg_replace('/\s+/', '', $number) ?? '');

        if ($number === '' || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1) {
            return null;
        }

        $row = $this->listing()->where('r.registration_number', $number)->where('s.birth_date', $date)->get(1)->getRowArray();

        return $row ?: null;
    }

    /**
     * A registration by its number (exact; the column collation ignores letter case), joined as
     * withStudent(), or null. Cancelled ones are included; deleted ones are not.
     *
     * @return array<string, mixed>|null
     */
    public function findByNumber(string $number): ?array
    {
        $row = $this->listing()->where('r.registration_number', trim($number))->get(1)->getRowArray();

        return $row ?: null;
    }

    /**
     * The registration whose private link carries $token (stored as SHA-256, D-034), joined as
     * withStudent(), or null.
     *
     * @return array<string, mixed>|null
     */
    public function findByAccessToken(string $token): ?array
    {
        if (preg_match('/\A[A-Za-z0-9_-]{20,100}\z/', $token) !== 1) {
            return null;
        }

        $row = $this->listing()->where('r.access_token_hash', hash('sha256', $token))->get(1)->getRowArray();

        return $row ?: null;
    }

    /**
     * True when a registration (deleted ones too) already uses this number: numbers are never reused.
     */
    public function numberExists(string $number): bool
    {
        return $this->db->table($this->table)->where('registration_number', $number)->countAllResults() > 0;
    }
}
