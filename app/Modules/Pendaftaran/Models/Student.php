<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models;

use App\Modules\Pendaftaran\Enums\Gender;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Support\Security\BlindIndex;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * The master identity of a child (D-240, data dictionary C.3). NIK, NISN and KK number are encrypted; their blind
 * indexes (`*_bidx`) and the normalised name (`name_key`) are set here on every save, so lookups and duplicate checks
 * never need the plain number. Every change is audited; the numbers and their indexes as "diubah" only.
 *
 * @property int $id
 * @property string $full_name
 * @property string $name_key
 * @property Gender $gender
 * @property string $birth_place
 * @property Carbon $birth_date
 * @property string|null $nik
 * @property string|null $nik_bidx
 * @property string|null $nisn
 * @property string|null $nisn_bidx
 * @property string|null $kk_number
 * @property string|null $kk_bidx
 * @property string|null $religion
 * @property string|null $address
 * @property string|null $rt
 * @property string|null $rw
 * @property string|null $village
 * @property string|null $district
 * @property string|null $regency
 * @property string|null $province
 * @property string|null $village_code
 * @property string|null $district_code
 * @property string|null $regency_code
 * @property string|null $province_code
 * @property string|null $postal_code
 * @property int|null $child_order
 * @property int|null $siblings_count
 * @property string|null $phone
 * @property string|null $achievements
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Connection('tenant')]
#[Table(name: 'students')]
#[Fillable([
    'full_name', 'gender', 'birth_place', 'birth_date', 'nik', 'nisn', 'kk_number', 'religion', 'address', 'rt', 'rw',
    'village', 'district', 'regency', 'province', 'village_code', 'district_code', 'regency_code', 'province_code',
    'postal_code', 'child_order', 'siblings_count', 'phone', 'achievements',
])]
final class Student extends Model implements Auditable
{
    use AuditsChanges;
    use SoftDeletes;

    /** Encrypted identity numbers and the column of their blind index. */
    public const array BLIND_INDEXED = ['nik' => 'nik_bidx', 'nisn' => 'nisn_bidx', 'kk_number' => 'kk_bidx'];

    /**
     * @return HasMany<Guardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function auditSensitiveAttributes(): array
    {
        return ['nik', 'nik_bidx', 'nisn', 'nisn_bidx', 'kk_number', 'kk_bidx'];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    #[Override]
    protected static function booted(): void
    {
        self::saving(static function (self $student): void {
            if ($student->isDirty('full_name') || $student->name_key === null) {
                $student->name_key = BlindIndex::normalisedName($student->full_name);
            }

            foreach (self::BLIND_INDEXED as $column => $index) {
                if ($student->isDirty($column) || ($student->getAttribute($index) === null && $student->getAttribute($column) !== null)) {
                    $value = $student->getAttribute($column);
                    $student->setAttribute($index, BlindIndex::forNullable(is_string($value) ? $value : null));
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'birth_date' => 'date',
            'nik' => 'encrypted',
            'nisn' => 'encrypted',
            'kk_number' => 'encrypted',
            'child_order' => 'integer',
            'siblings_count' => 'integer',
        ];
    }
}
