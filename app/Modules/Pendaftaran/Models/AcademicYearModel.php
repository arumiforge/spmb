<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;
use RuntimeException;

/**
 * Academic years (D-133). Exactly one row is current: registrations, waves, test sessions and counters
 * of new work belong to it. Replaces the old setting Pendaftaran.academicYear.
 */
class AcademicYearModel extends Model
{
    use Auditable;

    public const STATUSES = ['draft', 'active', 'archived'];

    protected $table         = 'academic_years';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['code', 'name', 'starts_on', 'ends_on', 'status', 'is_current'];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * The current academic year, or null on an installation without one (never after the migrations).
     *
     * @return array<string, mixed>|null
     */
    public function current(): ?array
    {
        return $this->where('is_current', 1)->orderBy('id', 'DESC')->first();
    }

    /**
     * The current academic year; throws when there is none.
     *
     * @return array<string, mixed>
     */
    public function currentOrFail(): array
    {
        return $this->current() ?? throw new RuntimeException('No current academic year.');
    }

    public function currentId(): int
    {
        return (int) $this->currentOrFail()['id'];
    }

    /**
     * Code of the current academic year ("2027/2028") for texts and placeholders; falls back to the
     * old setting Pendaftaran.academicYear before the academic_years table exists.
     */
    public static function currentCode(): string
    {
        if (db_connect()->tableExists('academic_years')) {
            $row = model(self::class, false)->current();

            if ($row !== null) {
                return (string) $row['code'];
            }
        }

        return (string) setting('Pendaftaran.academicYear');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function byCode(string $code): ?array
    {
        return $this->where('code', trim($code))->first();
    }

    /**
     * Makes $id the current year (the only one) and active.
     */
    public function makeCurrent(int $id): void
    {
        $this->db->transStart();
        $this->builder()->where('id !=', $id)->where('is_current', 1)->update(['is_current' => 0]);
        $this->update($id, ['is_current' => 1, 'status' => 'active']);
        $this->db->transComplete();
    }

    /**
     * Every year, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function newestFirst(): array
    {
        return $this->orderBy('code', 'DESC')->findAll();
    }

    /**
     * "2027/2028" when $code is a valid academic year (second year = first + 1), else null.
     */
    public static function validCode(string $code): ?string
    {
        $code = trim($code);

        if (preg_match('#\A(\d{4})/(\d{4})\z#', $code, $m) !== 1 || (int) $m[2] !== (int) $m[1] + 1) {
            return null;
        }

        return $code;
    }
}
