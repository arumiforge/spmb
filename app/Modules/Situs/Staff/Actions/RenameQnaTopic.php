<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Actions;

use App\Modules\Pengaturan\Actions\Concerns\TranslatedFields;
use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Situs\Models\SiteQnaItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes the name and translations of a topic on all its questions (each change audited). Renaming to a topic that
 * already exists puts the two together.
 */
final class RenameQnaTopic
{
    use ValidatesInput;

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
     * @param  array<string, mixed>  $data  current (the topic as stored), topic, topic_en, topic_ar
     *
     * @throws ValidationException under `row` when no question has the topic any more
     */
    public function handle(array $data): void
    {
        $values = $this->validateInput($data, [
            'current' => ['required', 'string'],
            ...TranslatedFields::rules('topic', required: true, max: SaveQnaItem::TOPIC_MAX),
        ]);
        $topic = TranslatedFields::values($values, 'topic');

        if (! SiteQnaItem::query()->where('topic', $values['current'])->exists()) {
            throw ValidationException::withMessages(['row' => (string) __('SitusAdmin.qna.topicGone')]);
        }

        DB::connection('tenant')->transaction(static function () use ($values, $topic): void {
            SiteQnaItem::query()
                ->where('topic', $values['current'])
                ->orWhereRaw('lower(topic) = lower(?)', [$topic['topic']])
                ->get()
                ->each(static fn (SiteQnaItem $item): bool => $item->fill($topic)->save());
        });
    }
}
