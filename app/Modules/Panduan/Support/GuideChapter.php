<?php

declare(strict_types=1);

namespace App\Modules\Panduan\Support;

/**
 * One section of a role's guide page: a module's GuideSection with its rendered parts (D-263). `key` is the anchor
 * of the section on the page.
 */
final readonly class GuideChapter
{
    /**
     * @param  list<GuidePart>  $parts
     */
    public function __construct(
        public string $key,
        public string $title,
        public array $parts,
    ) {}

    /**
     * @return array{key: string, title: string, parts: list<array{id: string, title: string|null, html: string}>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'parts' => array_map(static fn (GuidePart $part): array => $part->toArray(), $this->parts),
        ];
    }
}
