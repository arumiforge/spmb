<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The signed-in account in the shared prop `auth.user`: a school's staff member, or a Platform Admin on a central
 * host (`isPlatform`). Never a secret (password, two-step key, recovery codes).
 */
#[TypeScript]
final class AuthUserData extends Data
{
    /**
     * @param  list<string>  $roles  role labels, e.g. "Admin Sekolah"; "Admin Platform" for a Platform Admin
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $username,
        public ?string $email,
        public bool $isSupport,
        public bool $isPlatform,
        public array $roles,
    ) {}
}
