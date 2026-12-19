<?php

declare(strict_types=1);

namespace App\Modules\Panduan\Support;

/**
 * One searchable part of a guide page (D-263): the text under one `##` heading of a guide file, or the text before the
 * first heading (no title). `id` is the anchor on the page; `html` is safe HTML from GuideRenderer.
 */
final readonly class GuidePart
{
    public function __construct(
        public string $id,
        public ?string $title,
        public string $html,
    ) {}

    public function withId(string $id): self
    {
        return new self($id, $this->title, $this->html);
    }

    public function withHtml(string $html): self
    {
        return new self($this->id, $this->title, $html);
    }

    /** Visible text of the part, for the search. */
    public function text(): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $this->html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', ($this->title ?? '').' '.$text));
    }

    /**
     * @return array{id: string, title: string|null, html: string}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'html' => $this->html];
    }
}
