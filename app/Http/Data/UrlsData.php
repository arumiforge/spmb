<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Shared prop `urls` (App\Http\Frontend\Urls); `#` until the route exists. */
#[TypeScript]
final class UrlsData extends Data
{
    public function __construct(
        public string $home,
        public string $dashboard,
        public string $profile,
        public string $password,
        public string $login,
        public string $logout,
        /** The guide (`/panduan`). */
        public string $guide,
    ) {}
}
