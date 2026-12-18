<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models;

use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Support\Security\BlindIndex;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * Father, mother or guardian of a student (D-107, D-120, D-240), one row of each relation. NIK is encrypted with a
 * blind index set on save. No occupation, education or income: those belong to the interview only (D-126, D-161).
 *
 * @property int $id
 * @property int $student_id
 * @property GuardianRelation $relation
 * @property string|null $name
 * @property string|null $guardian_relation
 * @property bool|null $is_alive
 * @property string|null $nik
 * @property string|null $nik_bidx
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Student $student
 */
#[Connection('tenant')]
#[Table(name: 'guardians')]
#[Fillable(['student_id', 'relation', 'name', 'guardian_relation', 'is_alive', 'nik', 'phone', 'email', 'address'])]
final class Guardian extends Model implements Auditable
{
    use AuditsChanges;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function auditSensitiveAttributes(): array
    {
        return ['nik', 'nik_bidx'];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    #[Override]
    protected static function booted(): void
    {
        self::saving(static function (self $guardian): void {
            if ($guardian->isDirty('nik') || ($guardian->nik_bidx === null && $guardian->nik !== null)) {
                $guardian->nik_bidx = BlindIndex::forNullable($guardian->nik);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'relation' => GuardianRelation::class,
            'is_alive' => 'boolean',
            'nik' => 'encrypted',
        ];
    }
}
