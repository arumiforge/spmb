<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The signed-in staff member in the shared prop `auth.user` (sign-in arrives in R5). */
#[TypeScript]
final class AuthUserData extends Data
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $username,
        public array $roles,
    ) {}
}
