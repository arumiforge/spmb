<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data\Staff;

use App\Modules\Situs\Models\SiteQnaItem;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One question with its answer, as the staff page edits it (D-104, D-264). */
#[TypeScript]
final class SiteQnaItemData extends Data
{
    public function __construct(
        public int $id,
        public string $topic,
        public ?string $topicEn,
        public ?string $topicAr,
        public string $question,
        public ?string $questionEn,
        public ?string $questionAr,
        public string $answer,
        public ?string $answerEn,
        public ?string $answerAr,
        public bool $isPublished,
    ) {}

    public static function fromModel(SiteQnaItem $item): self
    {
        return new self(
            id: $item->id,
            topic: $item->topic,
            topicEn: $item->topic_en,
            topicAr: $item->topic_ar,
            question: $item->question,
            questionEn: $item->question_en,
            questionAr: $item->question_ar,
            answer: $item->answer,
            answerEn: $item->answer_en,
            answerAr: $item->answer_ar,
            isPublished: $item->is_published,
        );
    }
}
