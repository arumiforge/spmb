<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Answers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The AI turns of one chat, already masked, kept for a short time in the school's cache under a random id the server
 * hands out. So a visitor can ask on ("dan berapa biayanya?") without a session, and nobody can put words in the
 * assistant's mouth by sending their own history.
 *
 * @phpstan-type Message array{role: 'user'|'assistant', content: string}
 */
final readonly class Conversation
{
    /**
     * @param  list<Message>  $messages
     */
    private function __construct(public string $id, public array $messages) {}

    public static function open(?string $id): self
    {
        if ($id !== null && Str::isUuid($id)) {
            $stored = Cache::get(self::name($id));

            if (is_array($stored)) {
                /** @var list<Message> $stored */
                return new self($id, $stored);
            }
        }

        return new self((string) Str::uuid(), []);
    }

    public function remember(string $question, string $answer): void
    {
        $messages = [...$this->messages, ['role' => 'user', 'content' => $question], ['role' => 'assistant', 'content' => $answer]];

        Cache::put(
            self::name($this->id),
            array_slice($messages, -1 * config()->integer('asisten.history_messages')),
            now()->addMinutes(config()->integer('asisten.history_minutes')),
        );
    }

    private static function name(string $id): string
    {
        return 'asisten:chat:'.$id;
    }
}
