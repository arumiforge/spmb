<?php

declare(strict_types=1);

namespace App\Central\Ai;

use App\Central\Ai\Models\AiConnection;
use App\Central\Domains\Dns\DnsAnswer;
use App\Central\Domains\Dns\DnsResolver;
use Override;
use Prism\Prism\Facades\Prism;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;
use RuntimeException;

/** Talks to the AI services through Prism (D-278). Server side only; the key always comes from the connection. */
final readonly class PrismConnector implements AiConnector
{
    public function __construct(private DnsResolver $dns) {}

    #[Override]
    public function send(AiConnection $connection, string $system, array $messages, ?int $timeout = null): AiReply
    {
        $config = ['api_key' => $connection->api_key ?? ''];
        $options = [];

        // Only a service without an address of its own uses the stored one; the others always use Prism's.
        if ($connection->provider->needsBaseUrl()) {
            $address = AiBaseUrl::parse($connection->base_url ?? '') ?? throw new RuntimeException(AiCopy::get('errors.address'));
            $config['url'] = $address->url;
            $options = ['curl' => [CURLOPT_RESOLVE => [$this->pinned($address)]]];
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
            ->withClientOptions(['timeout' => $seconds, 'connect_timeout' => min(5, $seconds), 'allow_redirects' => false, ...$options]);

        if ($connection->temperature !== null) {
            $request->usingTemperature($connection->temperature);
        }

        $response = $request->asText();
        $text = trim($response->text);

        if ($text === '') {
            throw new RuntimeException(AiCopy::get('errors.empty'));
        }

        return new AiReply($text, $response->usage->promptTokens, $response->usage->completionTokens, $connection->name);
    }

    /**
     * Looks the host up and fixes the connection to the addresses that were checked, so a public name that points
     * (or is switched) to an internal address gets neither the key nor the question. curl's CURLOPT_RESOLVE format.
     */
    private function pinned(AiBaseUrl $address): string
    {
        $ips = filter_var($address->host, FILTER_VALIDATE_IP) !== false
            ? [$address->host]
            : array_values(array_unique(array_map(
                static fn (DnsAnswer $answer): string => $answer->value,
                array_filter($this->dns->lookup($address->host), static fn (DnsAnswer $answer): bool => $answer->type !== 'CNAME'),
            )));

        if ($ips === []) {
            throw new RuntimeException(AiCopy::get('errors.notFound'));
        }

        foreach ($ips as $ip) {
            if (! AiBaseUrl::publicAddress($ip)) {
                throw new RuntimeException(AiCopy::get('errors.internal'));
            }
        }

        return $address->host.':'.$address->port.':'.implode(',', array_map(
            static fn (string $ip): string => str_contains($ip, ':') ? '['.$ip.']' : $ip,
            $ips,
        ));
    }
}
