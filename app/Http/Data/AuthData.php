<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Shared prop `auth`; `user` is null for visitors. */
#[TypeScript]
final class AuthData extends Data
{
    public function __construct(
        public ?AuthUserData $user,
    ) {}
}
