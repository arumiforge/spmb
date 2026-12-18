<?php

declare(strict_types=1);

namespace App\Central\Admins;

use App\Central\Models\PlatformUser;
use Illuminate\Auth\Access\Response;

/**
 * What a Platform Admin may do to Platform Admin accounts (D-206, D-207). All Platform Admins are equal (no
 * platform roles), so every signed-in Platform Admin may manage the others, with these limits:
 *
 * - never deactivate their own account, and never the last active one;
 * - their own password and two-step verification are changed on their own pages (`/ganti-kata-sandi`,
 *   `/atur-verifikasi`), not here.
 *
 * Only a PlatformUser passes the type check of the first parameter; school staff are refused by the gate itself.
 */
final class AdminPolicy
{
    public function viewAny(PlatformUser $actor): bool
    {
        return $actor->isActive();
    }

    public function create(PlatformUser $actor): bool
    {
        return $actor->isActive();
    }

    public function update(PlatformUser $actor): bool
    {
        return $actor->isActive();
    }

    public function deactivate(PlatformUser $actor, PlatformUser $target): Response
    {
        if ($actor->is($target)) {
            return Response::deny(Copy::get('policy.self'));
        }

        if (! $target->isActive()) {
            return Response::deny(Copy::get('policy.alreadyInactive'));
        }

        if (self::isLastActive($target)) {
            return Response::deny(Copy::get('policy.lastAdmin'));
        }

        return Response::allow();
    }

    public function activate(PlatformUser $actor, PlatformUser $target): Response
    {
        return $target->isActive() ? Response::deny(Copy::get('policy.alreadyActive')) : Response::allow();
    }

    public function resetPassword(PlatformUser $actor, PlatformUser $target): Response
    {
        return $actor->is($target) ? Response::deny(Copy::get('policy.selfSecurity')) : Response::allow();
    }

    public function disableTwoFactor(PlatformUser $actor, PlatformUser $target): Response
    {
        if ($actor->is($target)) {
            return Response::deny(Copy::get('policy.selfSecurity'));
        }

        if ($target->two_factor_secret === null) {
            return Response::deny(Copy::get('policy.twoFactorOff'));
        }

        return Response::allow();
    }

    /**
     * Whether `$target` is the only active Platform Admin left.
     */
    public static function isLastActive(PlatformUser $target): bool
    {
        return $target->isActive() && PlatformUser::query()->active()->whereKeyNot($target->id)->doesntExist();
    }
}
