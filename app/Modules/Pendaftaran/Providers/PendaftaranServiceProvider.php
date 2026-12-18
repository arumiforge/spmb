<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Providers;

use App\Modules\Pendaftaran\Contracts\OpenRegistrationGate;
use App\Modules\Pendaftaran\Contracts\RegistrationGate;
use App\Platform\Modules\ModuleServiceProvider;
use Override;

/**
 * Core module Pendaftaran (rewrite plan §13 R11; D-240…D-243): the public registration form (`/daftar`), its drafts,
 * submit, registration numbers, duplicate checks and closing rules. Applicants have no account (D-008); the private
 * link is App\Modules\Pendaftaran\Access\ApplicantAccessToken (D-241).
 *
 * The subscription gate (RegistrationGate) defaults to OpenRegistrationGate; the subscription module binds its own
 * class with `bind`, which wins over the `bindIf` here. Public routes live in Routes/public.php.
 */
final class PendaftaranServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'pendaftaran';

    #[Override]
    public function register(): void
    {
        parent::register();

        // Stateless default, so a plain (non-shared) binding is Octane-safe.
        $this->app->bindIf(RegistrationGate::class, OpenRegistrationGate::class);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Pendaftaran';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function routes(): void
    {
        $path = __DIR__.'/../Routes/public.php';

        if (is_file($path)) {
            require $path;
        }
    }
}
