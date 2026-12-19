<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Models;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A card token (D-247; data dictionary C.5): the random value behind the card's QR code, one active row
 * (`revoked_at` null) per registration. Writes go through CardTokenService only, which logs one meaningful event on
 * the registration for each (`card_issued`, `card_revoked`, `card_printed`, D-035) instead of generic row changes;
 * the token is never logged and `last_seen_at` (a scan time) is not audited (D-170).
 *
 * @property int $id
 * @property int $registration_id
 * @property string $token
 * @property int|null $created_by
 * @property Carbon|null $revoked_at
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Registration $registration
 */
#[Connection('tenant')]
#[Table(name: 'card_tokens')]
#[Fillable(['registration_id', 'token', 'created_by', 'revoked_at', 'last_seen_at'])]
#[Hidden(['token'])]
final class CardToken extends Model
{
    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Tokens that still open the check page (not revoked).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'created_by' => 'integer',
            'revoked_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }
}
