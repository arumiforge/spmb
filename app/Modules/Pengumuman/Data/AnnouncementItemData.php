<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One announcement in the public list /pengumuman, in the page language. */
#[TypeScript]
final class AnnouncementItemData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $excerpt,
        public string $date,
        public string $isoDate,
        public bool $isResult,
        public string $url,
    ) {}
}
