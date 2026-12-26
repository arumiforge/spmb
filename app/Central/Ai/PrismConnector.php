<?php

declare(strict_types=1);

namespace App\Central\Ai;

use App\Central\Ai\Models\AiConnection;
use Override;
use Prism\Prism\Facades\Prism;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;
use RuntimeException;

/** Talks to the AI services through Prism (D-278). Server side only; the key always comes from the connection. */
final class PrismConnector implements AiConnector
{
    #[Override]
    public function send(AiConnection $connection, string $system, array $messages, ?int $timeout = null): AiReply
    {
        $config = ['api_key' => $connection->api_key ?? ''];

        if ($connection->base_url !== null && $connection->base_url !== '') {
            $config['url'] = rtrim($connection->base_url, '/');
        }

        $seconds = max(1, min($connection->timeout_seconds, $timeout ?? $connection->timeout_seconds));

        $request = Prism::text()
            ->using($connection->provider->prism(), $connection->model, $config)
            ->withSystemPrompt($system)
            ->withMessages(array_map(
                static fn (array $message): UserMessage|AssistantMessage => $message['role'] === 'assistant'
                    ? new AssistantMessage($message['content'])
                    : new UserMessage($message['content']),
                $messages,
            ))
            ->withMaxTokens($connection->max_tokens)
            // No redirects: a key must never follow one to another host.
            ->withClientOptions(['timeout' => $seconds, 'connect_timeout' => min(5, $seconds), 'allow_redirects' => false]);

        if ($connection->temperature !== null) {
            $request->usingTemperature($connection->temperature);
        }

        $response = $request->asText();
        $text = trim($response->text);

        if ($text === '') {
            throw new RuntimeException('Empty answer.');
        }

        return new AiReply($text, $response->usage->promptTokens, $response->usage->completionTokens, $connection->name);
    }
}
