<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Answers;

use App\Modules\Asisten\Enums\AnswerKind;
use JsonSerializable;
use Override;

/** What the widget gets for one question. `text` is Markdown; links in an AI answer only point into this website. */
final readonly class Answer implements JsonSerializable
{
    /**
     * @param  array{title: string, url: string|null}|null  $source  the Tanya Jawab entry that answered
     * @param  list<array{title: string, url: string|null}>  $related
     */
    public function __construct(
        public AnswerKind $kind,
        public string $text,
        public ?array $source = null,
        public array $related = [],
        public bool $canAskAi = false,
        public bool $showWhatsapp = false,
        public bool $masked = false,
        public ?string $conversation = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'kind' => $this->kind->value,
            'text' => $this->text,
            'source' => $this->source,
            'related' => $this->related,
            'canAskAi' => $this->canAskAi,
            'showWhatsapp' => $this->showWhatsapp,
            'masked' => $this->masked,
            'conversation' => $this->conversation,
        ];
    }
}
