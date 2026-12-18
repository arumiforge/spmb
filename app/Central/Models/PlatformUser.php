<?php

declare(strict_types=1);

namespace App\Central\Models;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\ProvidesAuditActor;
use Database\Factories\PlatformUserFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Passkey;

/**
 * A Platform Admin (Arumi Studios, D-167, D-206): central database, `platform` guard, central hosts only. All
 * Platform Admins are equal for now (no platform roles); two-step verification is always required. They see no
 * children's data; inside a school they act only through a support session (D-209). Never deleted, only
 * deactivated. Changes are written to the central audit log.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $username
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property bool $password_change_required
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $last_login_at
 */
#[Connection('central')]
#[Table(name: 'platform_users')]
#[Fillable(['name', 'username', 'email', 'password', 'password_change_required'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
#[UseFactory(PlatformUserFactory::class)]
class PlatformUser extends Authenticatable implements Auditable, PasskeyUser, ProvidesAuditActor
{
    use AuditsChanges;

    /** @use HasFactory<PlatformUserFactory> */
    use HasFactory;

    use Notifiable;
    use PasskeyAuthenticatable;
    use TwoFactorAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'password_change_required' => 'boolean',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * The account's passkeys in central `platform_passkeys`, keyed by `user_id` like the package's own table (the
     * package default would look for `platform_user_id`).
     *
     * @return HasMany<Passkey, Model>
     */
    public function passkeys(): HasMany
    {
        $passkey = $this->passkeyModel();

        return $this->newHasMany($passkey::query(), $this->relationParent(), $passkey->getTable().'.user_id', $this->getKeyName());
    }

    private function passkeyModel(): Passkey
    {
        return new PlatformPasskey;
    }

    /**
     * The contract types the relation's parent as a plain model.
     */
    private function relationParent(): Model
    {
        return $this;
    }

    public function auditActor(): AuditActor
    {
        return AuditActor::platformUser($this->id, $this->name);
    }

    /**
     * @return list<string>
     */
    public function auditSensitiveAttributes(): array
    {
        return ['password', 'two_factor_secret', 'two_factor_recovery_codes'];
    }

    /**
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return ['remember_token', 'last_login_at'];
    }
}
