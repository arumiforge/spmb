<?php

declare(strict_types=1);

use App\Central\Ai\AiGateway;
use App\Central\Ai\Models\AiConnection;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Asisten\FakeAiConnector;

const ASK = [['role' => 'user', 'content' => 'Halo']];

function gateway(): AiGateway
{
    return resolve(AiGateway::class);
}

it('is available only with the platform switch and an active connection', function (): void {
    expect(gateway()->available())->toBeFalse();

    FakeAiConnector::on('Satu');
    expect(gateway()->available())->toBeTrue();

    AiConnection::query()->update(['is_active' => false]);
    expect(gateway()->available())->toBeFalse();

    AiConnection::query()->update(['is_active' => true]);
    resolve(PlatformSettings::class)->set('platform.ai.enabled', false);
    expect(gateway()->available())->toBeFalse()->and(gateway()->ask('s', ASK))->toBeNull();
});

it('takes the connections in turn', function (): void {
    $fake = FakeAiConnector::on('Satu', 'Dua');

    foreach (range(1, 3) as $_) {
        gateway()->ask('s', ASK);
    }

    expect(array_column($fake->calls, 'connection'))->toBe(['Satu', 'Dua', 'Satu']);
});

it('rests a failing connection for five minutes and tries the next one', function (): void {
    $this->freezeTime();
    $fake = FakeAiConnector::on('Satu', 'Dua');
    $fake->failing = ['Satu' => 'Ditolak untuk kunci-uji-Satu'];

    expect(gateway()->ask('s', ASK)?->connection)->toBe('Dua');

    $rested = AiConnection::query()->where('name', 'Satu')->sole();
    expect($rested->isResting())->toBeTrue()
        ->and($rested->last_error)->toBe('Ditolak untuk ***');

    gateway()->ask('s', ASK);
    expect(array_column($fake->calls, 'connection'))->toBe(['Satu', 'Dua', 'Dua']);

    $this->travel(AiGateway::REST_MINUTES)->minutes();
    $fake->failing = [];
    expect(gateway()->ask('s', ASK)?->connection)->toBe('Satu')
        ->and($rested->fresh()?->rested_until)->toBeNull();
});

it('answers null when every connection fails', function (): void {
    $fake = FakeAiConnector::on('Satu', 'Dua');
    $fake->failing = ['Satu' => 'x', 'Dua' => 'y'];

    expect(gateway()->ask('s', ASK))->toBeNull()->and($fake->calls)->toHaveCount(2);
});

it('stores the key encrypted and never serialises it', function (): void {
    FakeAiConnector::on('Satu');
    $connection = AiConnection::query()->sole();

    expect(DB::connection('central')->table('ai_connections')->value('api_key'))->not->toContain('kunci-uji')
        ->and($connection->api_key)->toBe('kunci-uji-Satu')
        ->and($connection->hasKey())->toBeTrue()
        ->and(json_encode($connection))->not->toContain('kunci-uji');
});
