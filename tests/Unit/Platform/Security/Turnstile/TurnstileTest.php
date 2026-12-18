<?php

declare(strict_types=1);

use App\Platform\Security\Turnstile\CloudflareTurnstileVerifier;
use App\Platform\Security\Turnstile\FakeTurnstileVerifier;
use App\Platform\Security\Turnstile\TurnstileRequirement;
use App\Platform\Security\Turnstile\TurnstileServiceProvider;
use App\Platform\Security\Turnstile\TurnstileVerifier;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $values
 */
function turnstilePlatform(array $values): PlatformSettings
{
    $settings = Mockery::mock(PlatformSettings::class);
    $settings->allows('get')->andReturnUsing(fn (string $key): mixed => $values[$key] ?? null);

    return $settings;
}

function cloudflareVerifier(?string $secret = 'rahasia'): CloudflareTurnstileVerifier
{
    return new CloudflareTurnstileVerifier(
        resolve(Factory::class),
        turnstilePlatform(['platform.turnstile.secret_key' => $secret]),
        new Repository(['services' => ['turnstile' => ['timeout' => 3]]]),
    );
}

it('passes every token but "fail" in the fake', function (): void {
    $fake = new FakeTurnstileVerifier;

    expect($fake->verify('token-apa-saja'))->toBeTrue()
        ->and($fake->verify('fail', '127.0.0.1'))->toBeFalse()
        ->and($fake->verify(''))->toBeFalse();
});

it('asks Cloudflare with the secret, token and address', function (): void {
    Http::fake([CloudflareTurnstileVerifier::ENDPOINT => Http::response(['success' => true])]);

    expect(cloudflareVerifier()->verify('token-benar', '203.0.113.9'))->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->url() === CloudflareTurnstileVerifier::ENDPOINT
        && $request->method() === 'POST'
        && $request->isForm()
        && $request['secret'] === 'rahasia'
        && $request['response'] === 'token-benar'
        && $request['remoteip'] === '203.0.113.9');
});

it('leaves the address out when unknown', function (): void {
    Http::fake([CloudflareTurnstileVerifier::ENDPOINT => Http::response(['success' => true])]);

    cloudflareVerifier()->verify('token-benar');

    Http::assertSent(fn (Request $request): bool => ! array_key_exists('remoteip', $request->data()));
});

it('fails when Cloudflare refuses the token or answers oddly', function (mixed $answer, int $status): void {
    Http::fake([CloudflareTurnstileVerifier::ENDPOINT => Http::response($answer, $status)]);

    expect(cloudflareVerifier()->verify('token-salah'))->toBeFalse();
})->with([
    'refused' => [['success' => false, 'error-codes' => ['invalid-input-response']], 200],
    'no answer' => [[], 200],
    'success as text' => [['success' => 'true'], 200],
    'server error' => [['success' => true], 500],
]);

it('fails closed when Cloudflare cannot be reached', function (): void {
    Http::fake(fn (): never => throw new ConnectionException('timeout'));

    expect(cloudflareVerifier()->verify('token-benar'))->toBeFalse();
});

it('never calls Cloudflare without a token or secret', function (?string $secret, string $token): void {
    Http::fake();

    expect(cloudflareVerifier($secret)->verify($token))->toBeFalse();

    Http::assertNothingSent();
})->with([
    'no secret' => [null, 'token'],
    'empty secret' => ['', 'token'],
    'empty token' => ['rahasia', ''],
    'token too long' => ['rahasia', str_repeat('a', 2049)],
]);

it('binds the fake only when switched on in local or testing', function (bool $fake, string $environment, bool $expected): void {
    $config = new Repository(['services' => ['turnstile' => ['fake' => $fake]]]);

    expect(TurnstileServiceProvider::fakeEnabled($config, $environment))->toBe($expected);
})->with([
    'testing' => [true, 'testing', true],
    'local' => [true, 'local', true],
    'production' => [true, 'production', false],
    'off' => [false, 'testing', false],
]);

it('binds a verifier through its provider', function (): void {
    app()->register(TurnstileServiceProvider::class, force: true);

    expect(resolve(TurnstileVerifier::class))->toBeInstanceOf(FakeTurnstileVerifier::class);

    config(['services.turnstile.fake' => false]);
    app()->register(TurnstileServiceProvider::class, force: true);

    expect(resolve(TurnstileVerifier::class))->toBeInstanceOf(CloudflareTurnstileVerifier::class);
});

it('asks for a token only when the school wants it and both keys exist', function (mixed $school, ?string $site, ?string $secret, bool $required): void {
    $schoolSettings = Mockery::mock(SchoolSettings::class);
    $schoolSettings->allows('get')->with('registration.turnstile')->andReturn($school);
    $requirement = new TurnstileRequirement($schoolSettings, turnstilePlatform([
        'platform.turnstile.site_key' => $site,
        'platform.turnstile.secret_key' => $secret,
    ]));

    expect($requirement->required())->toBe($required)
        ->and($requirement->siteKey())->toBe($required ? '0x4AAAAcontoh' : null);
})->with([
    'on with keys' => [true, ' 0x4AAAAcontoh ', 'rahasia', true],
    'off' => [false, '0x4AAAAcontoh', 'rahasia', false],
    'no site key' => [true, null, 'rahasia', false],
    'blank site key' => [true, '  ', 'rahasia', false],
    'no secret' => [true, '0x4AAAAcontoh', null, false],
]);
