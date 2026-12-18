<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * The last number issued in a counter scope (data dictionary C.3, D-031, D-242): `year:<academic_year_id>`, or `all`
 * when numbers never restart. Read and incremented only by App\Modules\Pendaftaran\Numbering\PatternNumberStrategy,
 * with `SELECT … FOR UPDATE` inside the transaction that issues the number. Not applicant data, so not audited (the
 * registration that receives the number is).
 *
 * @property string $scope
 * @property int $last_number
 * @property Carbon|null $updated_at
 */
#[Connection('tenant')]
#[Table(name: 'registration_counters', key: 'scope', keyType: 'string', incrementing: false)]
#[Fillable(['scope', 'last_number'])]
final class RegistrationCounter extends Model
{
    public const null CREATED_AT = null;

    /** The scope of numbers that never restart. */
    public const string ALL_SCOPE = 'all';

    /** The scope of numbers that count per academic year. */
    public static function yearScope(int $academicYearId): string
    {
        return 'year:'.$academicYearId;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }
}
