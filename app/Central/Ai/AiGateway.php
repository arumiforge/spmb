<?php

declare(strict_types=1);

namespace App\Central\Ai;

use App\Central\Ai\Models\AiConnection;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Failover over the platform's AI connections (D-110, D-278): round robin over the active ones that are not resting.
 * A failing connection rests REST_MINUTES for every school and the next one is tried in the same request, until
 * TOTAL_SECONDS are spent. Error texts are cleaned of the key before they are stored.
 */
final readonly class AiGateway
{
    public const int REST_MINUTES = 5;

    public const int TOTAL_SECONDS = 25;

    public function __construct(private AiConnector $connector, private PlatformSettings $settings) {}

    /** The platform switch is on and at least one connection is active (resting ones count: they come back). */
    public function available(): bool
    {
        return $this->settings->get('platform.ai.enabled') === true
            && AiConnection::query()->where('is_active', true)->exists();
    }

    /**
     * The first answer, or null when no connection answered.
     *
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     */
    public function ask(string $system, array $messages): ?AiReply
    {
        if ($this->settings->get('platform.ai.enabled') !== true) {
            return null;
        }

        $started = microtime(true);

        foreach (AiConnection::query()->rotation()->get() as $connection) {
            $left = self::TOTAL_SECONDS - (int) ceil(microtime(true) - $started);

            if ($left < 3) {
                return null;
            }

            $this->touch($connection);

            try {
                $reply = $this->connector->send($connection, $system, $messages, $left);
                $this->state($connection, ['rested_until' => null]);

                return $reply;
            } catch (Throwable $exception) {
                $this->state($connection, [
                    'rested_until' => now()->addMinutes(self::REST_MINUTES),
                    'last_error_at' => now(),
                    'last_error' => self::describe($exception, $connection),
                ]);
            }
        }

        return null;
    }

    /** "Tes koneksi": a tiny question; null when it works, else the cleaned error. Changes nothing in the rotation. */
    public function test(AiConnection $connection): ?string
    {
        try {
            $this->connector->send($connection, 'Reply with the single word OK.', [['role' => 'user', 'content' => 'OK?']]);

            return null;
        } catch (Throwable $exception) {
            return self::describe($exception, $connection);
        }
    }

    private static function describe(Throwable $exception, AiConnection $connection): string
    {
        $text = $exception->getMessage();
        $key = $connection->api_key ?? '';

        if ($key !== '') {
            $text = str_replace([$key, rawurlencode($key)], '***', $text);
        }

        return Str::limit((string) preg_replace('/\s+/u', ' ', trim($text)), 290);
    }

    private function touch(AiConnection $connection): void
    {
        $this->state($connection, [
            'used_seq' => DB::connection('central')->raw('(SELECT COALESCE(MAX(used_seq), 0) + 1 FROM ai_connections)'),
            'last_used_at' => now(),
        ]);
    }

    /**
     * Rotation state is not an administrative change, so it is written without model events (no audit entry).
     *
     * @param  array<string, mixed>  $values
     */
    private function state(AiConnection $connection, array $values): void
    {
        AiConnection::query()->toBase()->where('id', $connection->id)->update($values);
    }
}
