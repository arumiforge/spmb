<?php

declare(strict_types=1);

namespace App\Central\Ai\Http;

use App\Central\Ai\AiProvider;
use App\Central\Ai\Models\AiConnection;

/** Page props of "Koneksi AI". The key is never part of them, only whether one is saved. */
final class AiConnectionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function row(AiConnection $connection): array
    {
        $path = AiConnectionController::PATH.'/'.$connection->id;

        return [
            'id' => $connection->id,
            'name' => $connection->name,
            'provider' => $connection->provider->value,
            'providerLabel' => $connection->provider->label(),
            'baseUrl' => $connection->base_url,
            'model' => $connection->model,
            'timeoutSeconds' => $connection->timeout_seconds,
            'maxTokens' => $connection->max_tokens,
            'temperature' => $connection->temperature,
            'active' => $connection->is_active,
            'keyStored' => $connection->hasKey(),
            'restedUntil' => $connection->isResting() ? $connection->rested_until?->toIso8601String() : null,
            'lastUsedAt' => $connection->last_used_at?->toIso8601String(),
            'lastErrorAt' => $connection->last_error_at?->toIso8601String(),
            'lastError' => $connection->last_error,
            'actions' => ['update' => $path, 'destroy' => $path, 'test' => $path.'/tes'],
        ];
    }

    /**
     * @return list<array{value: string, label: string, needsBaseUrl: bool}>
     */
    public static function providers(): array
    {
        return array_map(static fn (AiProvider $provider): array => [
            'value' => $provider->value,
            'label' => $provider->label(),
            'needsBaseUrl' => $provider->needsBaseUrl(),
        ], AiProvider::cases());
    }
}
