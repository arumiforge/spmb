<?php

declare(strict_types=1);

namespace App\Models;

use App\Central\Support\SupportSessionMarker;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\ProvidesAuditActor;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * A staff account of the current school (school database, D-165, D-206). Signs in with the `web` guard on the
 * school's hosts by email or username; never deleted, only deactivated (D-208). A user with
 * `support_platform_user_id` is the hidden support user of one Platform Admin (D-209): it has no usable password,
 * is left out of staff lists and counts (scope `staff()`), and its changes are audited as that Platform Admin.
 *
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string|null $email
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property bool $password_change_required
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $last_login_at
 * @property int|null $support_platform_user_id
 */
#[Connection('tenant')]
#[Fillable(['name', 'username', 'email', 'password', 'password_change_required'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements Auditable, PasskeyUser, ProvidesAuditActor
{
    use AuditsChanges;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use PasskeyAuthenticatable;
    use TwoFactorAuthenticatable;

    /**
     * The guard whose roles and permissions this model holds (laravel-permission).
     */
    protected string $guard_name = 'web';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'password_change_required' => 'boolean',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'support_platform_user_id' => 'integer',
        ];
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    public function isSupportUser(): bool
    {
        return $this->support_platform_user_id !== null;
    }

    /**
     * Accounts that are not deactivated.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * The school's own staff: every account except the hidden support users (D-209).
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function staff(Builder $query): void
    {
        $query->whereNull('support_platform_user_id');
    }

    public function auditActor(): AuditActor
    {
        if ($this->support_platform_user_id !== null) {
            return AuditActor::platformUser($this->support_platform_user_id, $this->name, SupportSessionMarker::current());
        }

        return AuditActor::user($this->id, $this->name);
    }

    /**
     * Secrets are hidden, so they are logged as "diubah" without values.
     *
     * @return list<string>
     */
    public function auditSensitiveAttributes(): array
    {
        return ['password', 'two_factor_secret', 'two_factor_recovery_codes'];
    }

    /**
     * Sign-in bookkeeping that changes on every sign-in or sign-out is not a change to the account.
     *
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return ['remember_token', 'last_login_at'];
    }
}
