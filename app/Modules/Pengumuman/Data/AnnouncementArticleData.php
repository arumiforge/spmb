<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Props of one public announcement /pengumuman/<slug>: safe HTML of its text, and where to go next. */
#[TypeScript]
final class AnnouncementArticleData extends Data
{
    public function __construct(
        public string $title,
        public string $html,
        public string $date,
        public string $isoDate,
        public bool $isResult,
        public string $listUrl,
        public ?string $checkStatusUrl,
    ) {}
}
