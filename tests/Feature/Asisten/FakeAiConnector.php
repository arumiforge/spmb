<?php

declare(strict_types=1);

namespace Tests\Feature\Asisten;

use App\Central\Ai\AiConnector;
use App\Central\Ai\AiProvider;
use App\Central\Ai\AiReply;
use App\Central\Ai\Models\AiConnection;
use App\Platform\Settings\Contracts\PlatformSettings;
use RuntimeException;

/** Stands in for every AI service in tests: answers `$text`, or fails for the connections in `$failing`. */
final class FakeAiConnector implements AiConnector
{
    /** @var list<array{connection: string, system: string, messages: list<array{role: string, content: string}>}> */
    public array $calls = [];

    /** @var array<string, string> connection name => error text */
    public array $failing = [];

    public function __construct(public string $text = 'Silakan lihat [Jadwal](/jadwal).') {}

    /** Binds the fake, switches AI on for the platform and adds the named connections. */
    public static function on(string ...$names): self
    {
        $fake = new self;
        app()->instance(AiConnector::class, $fake);
        resolve(PlatformSettings::class)->set('platform.ai.enabled', true);

        foreach ($names === [] ? ['Utama'] : array_values($names) as $order => $name) {
            AiConnection::query()->create(['name' => $name, 'provider' => AiProvider::Anthropic, 'model' => 'uji', 'api_key' => 'kunci-uji-'.$name, 'sort_order' => $order]);
        }

        return $fake;
    }

    public function send(AiConnection $connection, string $system, array $messages, ?int $timeout = null): AiReply
    {
        $this->calls[] = ['connection' => $connection->name, 'system' => $system, 'messages' => $messages];

        if (isset($this->failing[$connection->name])) {
            throw new RuntimeException($this->failing[$connection->name]);
        }

        return new AiReply($this->text, 100, 20, $connection->name);
    }
}
