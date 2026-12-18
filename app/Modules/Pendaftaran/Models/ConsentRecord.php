<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models;

use App\Modules\Pendaftaran\Models\Concerns\AppendOnlyRows;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Platform\Audit\Models\AppendOnlyBuilder;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A statement the applicant answered at submit, with a snapshot of its code, text and version (D-116, D-240).
 * Append-only and never deleted.
 *
 * @property int $id
 * @property int $registration_id
 * @property int|null $statement_id
 * @property string $statement_code
 * @property string $text
 * @property int $version
 * @property bool $answer
 * @property Carbon $answered_at
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $created_at
 * @property-read Registration $registration
 * @property-read ClassStatement|null $statement
 */
#[Connection('tenant')]
#[Table(name: 'consent_records')]
#[Fillable(['registration_id', 'statement_id', 'statement_code', 'text', 'version', 'answer', 'answered_at', 'ip_address', 'user_agent'])]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
final class ConsentRecord extends Model
{
    use AppendOnlyRows;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<ClassStatement, $this>
     */
    public function statement(): BelongsTo
    {
        return $this->belongsTo(ClassStatement::class, 'statement_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'statement_id' => 'integer',
            'version' => 'integer',
            'answer' => 'boolean',
            'answered_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
