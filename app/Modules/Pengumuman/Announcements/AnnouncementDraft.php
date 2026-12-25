<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Announcements;

use App\Modules\Pengumuman\Enums\AnnouncementKind;
use Carbon\CarbonInterface;

/** What staff typed for an announcement, before it is checked (Announcements). Texts are by locale: id, en, ar. */
final readonly class AnnouncementDraft
{
    /**
     * @param  array<string, string|null>  $title
     * @param  array<string, string|null>  $body  Markdown
     * @param  CarbonInterface|null  $publishAt  the proposed time; the person who approves decides
     */
    public function __construct(
        public AnnouncementKind $kind,
        public array $title,
        public array $body,
        public ?int $waveId = null,
        public ?CarbonInterface $publishAt = null,
    ) {}
}
