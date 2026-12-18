<?php

declare(strict_types=1);

namespace App\Central\Models;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Laravel\Passkeys\Passkey;

/**
 * A passkey of a Platform Admin (D-207), in the central database. App\Auth\AuthContext makes it the passkey model
 * on central hosts. The package resolves `user()` and `PlatformUser::passkeys()` through Passkeys::userModel() and
 * passkeyModel(); outside a central request call AuthContext::usePlatform() first.
 */
#[Connection('central')]
#[Table(name: 'platform_passkeys')]
class PlatformPasskey extends Passkey {}
