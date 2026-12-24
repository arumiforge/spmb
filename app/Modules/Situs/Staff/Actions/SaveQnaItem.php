<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Actions;

use App\Modules\Pengaturan\Actions\Concerns\TranslatedFields;
use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Situs\Models\SiteQnaItem;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes a question of the public "Tanya jawab" page (D-104, D-264). A topic is only a name on the
 * question; when other questions already have it (upper and lower case count as the same), their spelling and
 * translations are kept, so one topic never shows up twice.
 */
final class SaveQnaItem
{
    use ValidatesInput;

    public const int TOPIC_MAX = 80;

    public const int QUESTION_MAX = 300;

    public const int ANSWER_MAX = 3000;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...TranslatedFields::rules('topic', required: true, max: self::TOPIC_MAX),
            ...TranslatedFields::rules('question', required: true, max: self::QUESTION_MAX),
            ...TranslatedFields::rules('answer', required: true, max: self::ANSWER_MAX),
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /** @var array<string, string> $fields */
        $fields = (array) __('SitusAdmin.field');

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $data  topic, question, answer (each with _en and _ar), is_published
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?SiteQnaItem $current = null): SiteQnaItem
    {
        $values = $this->validateInput($data, $this->rules());
        $topic = TranslatedFields::values($values, 'topic');
        $same = SiteQnaItem::query()
            ->whereRaw('lower(topic) = lower(?)', [$topic['topic']])
            ->when($current instanceof SiteQnaItem, static fn ($query) => $query->whereKeyNot($current?->id))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        if ($same instanceof SiteQnaItem) {
            $topic = ['topic' => $same->topic, 'topic_en' => $same->topic_en, 'topic_ar' => $same->topic_ar];
        }

        $item = $current ?? new SiteQnaItem;
        $item->fill([
            ...$topic,
            ...TranslatedFields::values($values, 'question'),
            ...TranslatedFields::values($values, 'answer'),
            'is_published' => (bool) ($values['is_published'] ?? $current->is_published ?? true),
        ]);

        if (! $item->exists) {
            $item->sort_order = self::int(SiteQnaItem::query()->max('sort_order')) + 1;
        }

        $item->save();

        return $item;
    }
}
