<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Students: the child's identity, kept across academic years (D-133). Every write is audited (D-015).
 */
class StudentModel extends Model
{
    use Auditable;

    public const FIELDS = [
        'full_name', 'name_key', 'gender', 'birth_place', 'birth_date', 'nik', 'nisn', 'kk_number', 'religion',
        'address', 'rt', 'rw', 'village', 'district', 'regency', 'province',
        'village_code', 'district_code', 'regency_code', 'province_code',
        'postal_code', 'child_order', 'siblings_count', 'phone', 'achievements',
    ];

    protected $table          = 'students';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = self::FIELDS;

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * NIK for lists: first 4 and last 4 digits only ("3319••••••••0001").
     */
    public static function maskNik(?string $nik): string
    {
        $nik = (string) $nik;

        if ($nik === '') {
            return '-';
        }

        return strlen($nik) <= 8 ? str_repeat('•', strlen($nik)) : substr($nik, 0, 4) . str_repeat('•', strlen($nik) - 8) . substr($nik, -4);
    }

    /**
     * NISN on the card: the last 4 digits only ("••••••6789").
     */
    public static function maskNisn(?string $nisn): string
    {
        $nisn = (string) $nisn;

        if ($nisn === '') {
            return '-';
        }

        return strlen($nisn) <= 4 ? str_repeat('•', strlen($nisn)) : str_repeat('•', strlen($nisn) - 4) . substr($nisn, -4);
    }
}
