<?php

declare(strict_types=1);

use App\Central\Ai\AiGateway;
use App\Central\Ai\Models\AiConnection;
use App\Central\Models\PlatformUser;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\CentralAuditLog;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Asisten\FakeAiConnector;

/**
 * "Koneksi AI" (`/koneksi-ai`, D-278): the page and its actions for Platform Admins. The key is write-only: no prop,
 * flash, error, session value or log line ever holds it. No AI service is called (FakeAiConnector).
 */
const NEW_KEY = 'sk-rahasia-0123456789';

beforeEach(function (): void {
    $this->withoutVite();
    config(['spmb-settings.env' => []]);
    $this->admin = PlatformUser::factory()->twoFactor()->create();
});

/**
 * @param  array<string, mixed>  $data
 */
function koneksi(string $method, string $path = '', array $data = []): TestResponse
{
    return test()->actingAs(test()->admin, 'platform')
        ->from('http://localhost/koneksi-ai')
        ->call($method, 'http://localhost/koneksi-ai'.$path, $data);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function connectionInput(array $overrides = []): array
{
    return [
        'name' => 'Utama',
        'provider' => 'anthropic',
        'base_url' => null,
        'model' => 'model-uji',
        'api_key' => NEW_KEY,
        'timeout_seconds' => 15,
        'max_tokens' => 500,
        'temperature' => null,
        'is_active' => true,
        ...$overrides,
    ];
}

/**
 * @return Collection<int, CentralAuditLog>
 */
function connectionAudit(): Collection
{
    return CentralAuditLog::query()->where('auditable_type', (new AiConnection)->getMorphClass())->oldest('id')->get();
}

it('shows the connections in order, and never their keys', function (): void {
    FakeAiConnector::on('Satu', 'Dua');
    AiConnection::query()->where('name', 'Dua')->sole()->forceFill([
        'sort_order' => -1, 'rested_until' => now()->addMinutes(3), 'last_error_at' => now(), 'last_error' => 'Saldo habis',
    ])->save();

    $response = koneksi('GET')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
        ->component('Platform/KoneksiAi/Index')
        ->where('enabled', true)
        ->where('actions', ['store' => '/koneksi-ai', 'reorder' => '/koneksi-ai/urutan', 'settings' => '/pengaturan-platform#pengaturan-ai'])
        ->where('connections.0.name', 'Dua')
        ->where('connections.0.keyStored', true)
        ->where('connections.0.lastError', 'Saldo habis')
        ->whereNot('connections.0.restedUntil', null)
        ->where('connections.1.name', 'Satu')
        ->where('connections.1.restedUntil', null)
        ->missing('connections.0.api_key')
        ->missing('connections.0.apiKey')
        ->has('providers', 8));

    expect($response->getContent())->not->toContain('kunci-uji');
});

it('says when AI is off for the platform', function (): void {
    FakeAiConnector::on('Satu');
    resolve(PlatformSettings::class)->set('platform.ai.enabled', false);

    koneksi('GET')->assertInertia(fn (Assert $page): Assert => $page->where('enabled', false));
});

it('is for active Platform Admins only', function (): void {
    $this->get('http://localhost/koneksi-ai')->assertRedirect();
    $this->admin->forceFill(['deactivated_at' => now()])->save();

    expect(koneksi('GET')->status())->not->toBe(200);
});

it('adds a connection at the end, with an encrypted key', function (): void {
    FakeAiConnector::on('Satu');
    koneksi('POST', '', connectionInput(['name' => ' Cadangan ', 'temperature' => 0.3, 'base_url' => 'https://ai.contoh.com']))
        ->assertRedirect('http://localhost/koneksi-ai')->assertSessionHasNoErrors();

    $connection = AiConnection::query()->where('name', 'Cadangan')->sole();
    expect($connection->api_key)->toBe(NEW_KEY)
        // Only a service that needs an address keeps one.
        ->and($connection->base_url)->toBeNull()
        ->and($connection->temperature)->toEqual(0.3)
        ->and($connection->sort_order)->toBeGreaterThan(AiConnection::query()->where('name', 'Satu')->sole()->sort_order)
        ->and($connection->getRawOriginal('api_key'))->not->toContain(NEW_KEY);
});

it('refuses wrong fields with plain messages', function (array $input, string $field, string $message): void {
    FakeAiConnector::on('Satu');
    koneksi('POST', '', connectionInput($input))->assertSessionHasErrors([$field => trans('PlatformAi.validation.'.$message)]);

    expect(AiConnection::query()->count())->toBe(1);
})->with([
    'no name' => [['name' => ' '], 'name', 'name'],
    'name taken' => [['name' => 'Satu'], 'name', 'nameTaken'],
    'unknown service' => [['provider' => 'lain'], 'provider', 'provider'],
    'model with a space' => [['model' => 'model uji'], 'model', 'model'],
    'no key' => [['api_key' => ''], 'api_key', 'keyRequired'],
    'short key' => [['api_key' => 'abc'], 'api_key', 'keyFormat'],
    'key with a line break' => [['api_key' => "sk-rahasia\r\nX-Lain: 1"], 'api_key', 'keyFormat'],
    'too short a time' => [['timeout_seconds' => 4], 'timeout_seconds', 'timeout'],
    'too many tokens' => [['max_tokens' => 4001], 'max_tokens', 'maxTokens'],
    'too high a temperature' => [['temperature' => 2.1], 'temperature', 'temperature'],
    'no address' => [['provider' => 'compatible'], 'base_url', 'addressRequired'],
    'http address' => [['provider' => 'compatible', 'base_url' => 'http://ai.contoh.com'], 'base_url', 'addressRefused'],
    'localhost' => [['provider' => 'compatible', 'base_url' => 'https://localhost/v1'], 'base_url', 'addressRefused'],
    'private address' => [['provider' => 'compatible', 'base_url' => 'https://10.0.0.5/v1'], 'base_url', 'addressRefused'],
]);

it('never keeps the key of a refused form in the session', function (): void {
    koneksi('POST', '', connectionInput(['name' => '']))->assertSessionHasErrors('name');

    expect(session()->getOldInput())->toHaveKey('model')->not->toHaveKey('api_key')
        ->and(json_encode(session()->all()))->not->toContain(NEW_KEY);
});

it('keeps the saved key when the field is left empty', function (): void {
    FakeAiConnector::on('Satu');
    $connection = AiConnection::query()->sole();
    $connection->forceFill(['last_error' => 'Saldo habis', 'last_error_at' => now(), 'rested_until' => now()->addMinutes(5)])->save();

    koneksi('PUT', '/'.$connection->id, connectionInput(['name' => 'Baru', 'api_key' => '']))->assertSessionHasNoErrors();

    $connection->refresh();
    expect($connection->name)->toBe('Baru')
        ->and($connection->api_key)->toBe('kunci-uji-Satu')
        ->and($connection->last_error)->toBe('Saldo habis')
        ->and($connection->isResting())->toBeTrue();
});

it('replaces the key, and ends the rest and the last error with it', function (): void {
    FakeAiConnector::on('Satu');
    $connection = AiConnection::query()->sole();
    $connection->forceFill(['last_error' => 'Saldo habis', 'last_error_at' => now(), 'rested_until' => now()->addMinutes(5)])->save();

    koneksi('PUT', '/'.$connection->id, connectionInput(['name' => 'Satu']))->assertSessionHasNoErrors();

    $connection->refresh();
    expect($connection->api_key)->toBe(NEW_KEY)
        ->and($connection->last_error)->toBeNull()
        ->and($connection->last_error_at)->toBeNull()
        ->and($connection->isResting())->toBeFalse();
});

it('asks for a new key when the service or the address changes', function (): void {
    FakeAiConnector::on('Satu');
    $connection = AiConnection::query()->sole();
    $needed = ['api_key' => trans('PlatformAi.validation.keyNeeded')];

    koneksi('PUT', '/'.$connection->id, ['provider' => 'openai'])->assertSessionHasErrors($needed);
    koneksi('PUT', '/'.$connection->id, ['provider' => 'compatible', 'base_url' => 'https://ai.contoh.com/v1'])->assertSessionHasErrors($needed);
    expect($connection->refresh()->provider->value)->toBe('anthropic');

    koneksi('PUT', '/'.$connection->id, ['provider' => 'compatible', 'base_url' => 'https://AI.contoh.com/v1/', 'api_key' => NEW_KEY])
        ->assertSessionHasNoErrors();
    expect($connection->refresh()->base_url)->toBe('https://ai.contoh.com/v1');

    // The same address in another spelling is not a change; another path or host is.
    koneksi('PUT', '/'.$connection->id, ['base_url' => 'https://ai.contoh.com:443/v1'])->assertSessionHasNoErrors();
    koneksi('PUT', '/'.$connection->id, ['base_url' => 'https://ai.lain.com/v1'])->assertSessionHasErrors($needed);
    koneksi('PUT', '/'.$connection->id, ['base_url' => 'https://ai.contoh.com/v2'])->assertSessionHasErrors($needed);
    expect($connection->refresh()->base_url)->toBe('https://ai.contoh.com/v1');
});

it('switches a connection off and on without the other fields', function (): void {
    FakeAiConnector::on('Satu');
    $connection = AiConnection::query()->sole();

    koneksi('PUT', '/'.$connection->id, ['is_active' => false])->assertSessionHasNoErrors();
    expect($connection->refresh()->is_active)->toBeFalse()->and($connection->api_key)->toBe('kunci-uji-Satu')
        ->and(resolve(AiGateway::class)->available())->toBeFalse();

    koneksi('PUT', '/'.$connection->id, ['is_active' => true])->assertSessionHasNoErrors();
    expect($connection->refresh()->is_active)->toBeTrue();
});

it('saves a new order as one audit entry', function (): void {
    FakeAiConnector::on('Satu', 'Dua', 'Tiga');
    [$one, $two, $three] = AiConnection::query()->orderBy('sort_order')->pluck('id')->all();
    $logged = connectionAudit()->count();

    koneksi('PUT', '/urutan', ['ids' => [$three, $one, $two]])->assertRedirect()->assertSessionHasNoErrors();

    expect(AiConnection::query()->orderBy('sort_order')->pluck('name')->all())->toBe(['Tiga', 'Satu', 'Dua'])
        ->and(connectionAudit())->toHaveCount($logged + 1)
        ->and(connectionAudit()->last()->old_values)->toBe(['order' => ['Satu', 'Dua', 'Tiga']])
        ->and(connectionAudit()->last()->new_values)->toBe(['order' => ['Tiga', 'Satu', 'Dua']]);

    // The same order again changes nothing and is not logged.
    koneksi('PUT', '/urutan', ['ids' => [$three, $one, $two]])->assertSessionHasNoErrors();
    expect(connectionAudit())->toHaveCount($logged + 1);
});

it('refuses an order that is not the exact list', function (Closure $ids): void {
    FakeAiConnector::on('Satu', 'Dua');
    $all = array_values(AiConnection::query()->orderBy('sort_order')->pluck('id')->all());

    koneksi('PUT', '/urutan', ['ids' => $ids($all)])->assertSessionHasErrors();

    expect(AiConnection::query()->orderBy('sort_order')->pluck('id')->all())->toBe($all);
})->with([
    'one missing' => [fn (array $all): array => [$all[1]]],
    'one unknown' => [fn (array $all): array => [$all[1], $all[0], 999999]],
    'another instead' => [fn (array $all): array => [$all[1], 999999]],
    'twice the same' => [fn (array $all): array => [$all[1], $all[1]]],
    'not numbers' => [fn (array $all): array => ['x', 'y']],
    'empty' => [fn (array $all): array => []],
]);

it('deletes a connection with its key', function (): void {
    FakeAiConnector::on('Satu', 'Dua');
    koneksi('DELETE', '/'.AiConnection::query()->where('name', 'Satu')->sole()->id)->assertRedirect('http://localhost/koneksi-ai');

    expect(AiConnection::query()->pluck('name')->all())->toBe(['Dua'])
        ->and(connectionAudit()->last()->event)->toBe(AuditEvent::Deleted);
});

it('tests a connection and says how long it took', function (): void {
    $fake = FakeAiConnector::on('Satu');
    // Also while AI is off for the platform, so a connection can be tried before it is used.
    resolve(PlatformSettings::class)->set('platform.ai.enabled', false);
    $connection = AiConnection::query()->sole();

    koneksi('POST', '/'.$connection->id.'/tes')->assertRedirect('http://localhost/koneksi-ai')
        ->assertInertiaFlash('aiTest.id', $connection->id)
        ->assertInertiaFlash('aiTest.ok', true)
        ->assertInertiaFlash('aiTest.detail', null);

    expect($fake->calls)->toHaveCount(1);
});

it('shows a failed test without the key', function (): void {
    $fake = FakeAiConnector::on('Satu');
    $fake->failing = ['Satu' => 'Incorrect API key provided: kunci-uji-Satu.'];

    $response = koneksi('POST', '/'.AiConnection::query()->sole()->id.'/tes')
        ->assertInertiaFlash('aiTest.ok', false)
        ->assertInertiaFlash('aiTest.detail', 'Incorrect API key provided: ***.');

    expect(json_encode(session()->all()).$response->getContent())->not->toContain('kunci-uji');
});

it('still works when a saved key cannot be read any more, and takes a new one', function (): void {
    $fake = FakeAiConnector::on('Satu');
    $fake->failing = ['Satu' => 'Layanan menolak.'];
    AiConnection::query()->toBase()->update(['api_key' => 'bukan-hasil-enkripsi']);
    $path = '/'.AiConnection::query()->sole()->id;

    koneksi('GET')->assertOk();
    koneksi('POST', $path.'/tes')->assertInertiaFlash('aiTest.detail', 'Layanan menolak.');
    koneksi('PUT', $path, ['is_active' => false])->assertRedirect();
    koneksi('PUT', $path, ['api_key' => NEW_KEY])->assertSessionHasNoErrors()->assertRedirect();

    expect(AiConnection::query()->sole()->api_key)->toBe(NEW_KEY)
        ->and(connectionAudit()->last()?->new_values)->toMatchArray(['api_key' => 'diubah']);
});

it('logs every change without the key', function (): void {
    koneksi('POST', '', connectionInput())->assertSessionHasNoErrors();
    $connection = AiConnection::query()->sole();
    koneksi('PUT', '/'.$connection->id, ['model' => 'model-lain', 'api_key' => 'sk-kunci-kedua-987654'])->assertSessionHasNoErrors();
    koneksi('DELETE', '/'.$connection->id)->assertSessionHasNoErrors();

    $log = connectionAudit();
    $raw = DB::connection('central')->table('central_audit_logs')->get()->toJson();
    expect($log->pluck('event')->all())->toBe([AuditEvent::Created, AuditEvent::Updated, AuditEvent::Deleted])
        ->and($log[1]->new_values)->toMatchArray(['model' => 'model-lain', 'api_key' => 'diubah'])
        ->and($raw)->not->toContain(NEW_KEY)->not->toContain('sk-kunci-kedua')
        ->not->toContain($connection->getRawOriginal('api_key'));
});

it('limits how often the actions can be used', function (): void {
    FakeAiConnector::on('Satu');
    $path = '/'.AiConnection::query()->sole()->id.'/tes';
    foreach (range(1, 30) as $_) {
        koneksi('POST', $path)->assertRedirect();
    }

    koneksi('POST', $path)->assertTooManyRequests();
});
