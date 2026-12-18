<?php

declare(strict_types=1);

namespace App\Central\Schools;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;

/**
 * What a Platform Admin may do on the "Sekolah" pages (D-219). All active Platform Admins are equal; the one limit
 * is the Super Admin's temporary password, which only the Platform Admin who started the provisioning may reveal.
 * Only a PlatformUser passes the type check of the first parameter; school staff are refused by the gate itself.
 */
final class SchoolPolicy
{
    public function viewAny(PlatformUser $actor): bool
    {
        return $actor->isActive();
    }

    public function view(PlatformUser $actor): bool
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

    public static function mayRevealPassword(PlatformUser $actor, ?ProvisioningRun $run): bool
    {
        return $run instanceof ProvisioningRun
            && $actor->isActive()
            && $run->started_by === $actor->id
            && $run->password_revealed_at === null
            && $run->getRawOriginal('temporary_password') !== null;
    }
}
