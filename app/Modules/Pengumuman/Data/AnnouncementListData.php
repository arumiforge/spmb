<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Props of the public list /pengumuman: one page of announcements and the links to the pages next to it. */
#[TypeScript]
final class AnnouncementListData extends Data
{
    /**
     * @param  list<AnnouncementItemData>  $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $lastPage,
        public ?string $previousUrl,
        public ?string $nextUrl,
        public ?string $checkStatusUrl,
    ) {}
}
