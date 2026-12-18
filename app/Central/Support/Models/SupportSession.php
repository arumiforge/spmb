<?php

declare(strict_types=1);

namespace App\Central\Support\Models;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Support\SupportSessionEndReason;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\SupportSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One support session (D-209): a Platform Admin inside a school under a grant. Its UUID is kept in the school
 * session (App\Central\Support\SupportSessionMarker) and in every audit row of the session. The hand-over token is
 * stored only as a SHA-256 hash. Start and end are written to the central audit log; `last_seen_at` is not.
 *
 * @property string $id
 * @property int $support_grant_id
 * @property string $school_id
 * @property int $platform_user_id
 * @property string|null $handover_token_hash
 * @property Carbon|null $handover_expires_at
 * @property Carbon|null $started_at
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $ended_at
 * @property SupportSessionEndReason|null $end_reason
 * @property string|null $ip
 * @property string|null $user_agent
 * @property-read SupportGrant $grant required foreign key
 * @property-read School $school required foreign key
 * @property-read PlatformUser $platformUser required foreign key
 */
#[Connection('central')]
#[Table(name: 'support_sessions')]
#[Fillable([
    'support_grant_id', 'school_id', 'platform_user_id', 'handover_token_hash', 'handover_expires_at', 'started_at',
    'last_seen_at', 'ended_at', 'end_reason', 'ip', 'user_agent',
])]
#[Hidden(['handover_token_hash'])]
#[UseFactory(SupportSessionFactory::class)]
class SupportSession extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<SupportSessionFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'support_grant_id' => 'integer',
            'platform_user_id' => 'integer',
            'handover_expires_at' => 'datetime',
            'started_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'ended_at' => 'datetime',
            'end_reason' => SupportSessionEndReason::class,
        ];
    }

    /**
     * SHA-256 of a hand-over token, as stored in `handover_token_hash`.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return BelongsTo<SupportGrant, $this>
     */
    public function grant(): BelongsTo
    {
        return $this->belongsTo(SupportGrant::class, 'support_grant_id');
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<PlatformUser, $this>
     */
    public function platformUser(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class);
    }

    public function isOpen(): bool
    {
        return $this->started_at !== null && $this->ended_at === null;
    }

    /**
     * Sessions that started and have not ended.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNotNull('started_at')->whereNull('ended_at');
    }

    /**
     * @return list<string>
     */
    public function auditSensitiveAttributes(): array
    {
        return ['handover_token_hash'];
    }

    /**
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return ['last_seen_at'];
    }
}
