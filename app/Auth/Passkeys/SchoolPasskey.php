<?php

declare(strict_types=1);

namespace App\Auth\Passkeys;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Laravel\Passkeys\Passkey;

/**
 * A passkey of a school staff account (D-207), in the school's database. App\Auth\AuthContext makes it the passkey
 * model on school hosts. The package resolves `user()` and `User::passkeys()` through Passkeys::userModel() and
 * passkeyModel(), which AuthContext sets per host (console default: school models).
 */
#[Connection('tenant')]
#[Table(name: 'passkeys')]
class SchoolPasskey extends Passkey {}
