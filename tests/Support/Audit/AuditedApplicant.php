<?php

declare(strict_types=1);

namespace Tests\Support\Audit;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A fake school record for the audit tests: an encrypted NIK (logged as "diubah"), a note listed as sensitive and an
 * income attribute that must never be logged (D-126/D-161).
 *
 * @property int $id
 * @property string $nama
 * @property string|null $nik
 * @property string|null $penghasilan
 * @property string|null $catatan
 * @property array<string, mixed>|null $pilihan
 */
#[Connection('tenant')]
#[Table(name: 'audit_test_applicants')]
#[Fillable(['nama', 'nik', 'penghasilan', 'catatan', 'pilihan'])]
final class AuditedApplicant extends Model implements Auditable
{
    use AuditsChanges;
    use SoftDeletes;

    public function auditSensitiveAttributes(): array
    {
        return ['catatan'];
    }

    public function auditExcludedAttributes(): array
    {
        return ['penghasilan'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'pilihan' => 'array',
        ];
    }
}
