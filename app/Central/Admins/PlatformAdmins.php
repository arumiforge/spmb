<?php

declare(strict_types=1);

namespace App\Central\Admins;

use App\Auth\TemporaryPassword;
use App\Central\Models\PlatformUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Changes to Platform Admin accounts made on the "Admin platform" pages (D-206, D-207). Authorisation is the
 * caller's job (AdminPolicy); this class only writes. Every change is audited by the PlatformUser model itself
 * (central audit log, actor = the signed-in Platform Admin); secrets are masked there.
 */
final readonly class PlatformAdmins
{
    /**
     * A new Platform Admin with a temporary password (shown once). At the first sign-in they must choose a new
     * password and switch on two-step verification (EnsurePasswordChanged, EnsureTwoFactorEnrolled).
     *
     * @param  array{name: string, email: string}  $fields
     * @return array{0: PlatformUser, 1: string}
     */
    public function create(array $fields): array
    {
        $password = TemporaryPassword::generate();

        $admin = PlatformUser::query()->create([
            ...$fields,
            'password' => $password,
            'password_change_required' => true,
        ]);

        return [$admin, $password];
    }

    /**
     * @param  array{name: string, email: string}  $fields
     */
    public function update(PlatformUser $admin, array $fields): void
    {
        $admin->fill($fields)->save();
    }

    /**
     * Deactivates `$admin` unless that would leave no active Platform Admin. The active rows are locked, so two
     * admins deactivating each other at the same moment cannot both succeed. The admin's open sessions end at their
     * next request (EnsureAccountActive); "remember me" sign-ins end now.
     *
     * @return bool false when `$admin` is the last active one (or `$by` is no longer active)
     */
    public function deactivate(PlatformUser $admin, PlatformUser $by): bool
    {
        return DB::connection('central')->transaction(function () use ($admin, $by): bool {
            $active = PlatformUser::query()->active()->lockForUpdate()->pluck('id')->all();

            if (! in_array($admin->id, $active, true) || ! in_array($by->id, $active, true) || count($active) < 2) {
                return false;
            }

            $admin->forceFill(['deactivated_at' => now(), 'remember_token' => Str::random(60)])->save();

            return true;
        });
    }

    public function activate(PlatformUser $admin): void
    {
        $admin->forceFill(['deactivated_at' => null])->save();
    }

    /**
     * A new temporary password; the old one stops working, "remember me" sign-ins end and the admin must choose a
     * new password at the next sign-in.
     */
    public function resetPassword(PlatformUser $admin): string
    {
        $password = TemporaryPassword::generate();

        $admin->forceFill([
            'password' => $password,
            'password_change_required' => true,
            'remember_token' => Str::random(60),
        ])->save();

        return $password;
    }

    /**
     * Switches two-step verification off for an admin who lost their phone and recovery codes (D-207). Platform
     * Admins always need it, so they are sent to set it up again at their next request (EnsureTwoFactorEnrolled).
     * Passkeys stay: they are removed on the admin's own page.
     */
    public function disableTwoFactor(PlatformUser $admin): void
    {
        $admin->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }
}
