<?php

declare(strict_types=1);

use App\Central\Ai\AiBaseUrl;
use App\Central\Ai\AiErrorText;
use App\Central\Ai\AiProvider;
use App\Central\Ai\Models\AiConnection;
use App\Central\Ai\PrismConnector;
use App\Central\Domains\Dns\DnsAnswer;
use App\Central\Domains\Dns\DnsResolver;
use App\Central\Domains\Dns\FakeDnsResolver;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** The server never sends a key or a question into its own network, and an error never repeats a key. */
beforeEach(function (): void {
    Http::preventStrayRequests();
    app()->instance(DnsResolver::class, $this->dns = new FakeDnsResolver);
});

function compatible(string $address, AiProvider $provider = AiProvider::Compatible): AiConnection
{
    return new AiConnection([
        'name' => 'Uji', 'provider' => $provider, 'base_url' => $address, 'model' => 'model-uji',
        'api_key' => 'sk-uji-0123456789', 'timeout_seconds' => 15, 'max_tokens' => 50,
    ]);
}

it('accepts public https addresses in one spelling', function (string $address, string $url): void {
    expect(AiBaseUrl::parse($address)?->url)->toBe($url);
})->with([
    ['https://ai.contoh.com', 'https://ai.contoh.com'],
    [' https://AI.Contoh.com./v1/ ', 'https://ai.contoh.com/v1'],
    ['https://ai.contoh.com:443/v1', 'https://ai.contoh.com/v1'],
    ['https://ai.contoh.com:8443', 'https://ai.contoh.com:8443'],
    ['https://8.8.8.8/v1', 'https://8.8.8.8/v1'],
]);

it('refuses everything else', function (string $address): void {
    expect(AiBaseUrl::parse($address))->toBeNull();
})->with([
    '', 'ai.contoh.com', 'http://ai.contoh.com', 'ftp://ai.contoh.com', '//ai.contoh.com',
    'https://localhost', 'https://localhost.', 'https://ai.localhost', 'https://postgres', 'https://valkey:6379',
    'https://app.internal', 'https://app.local', 'https://host.docker.internal',
    'https://127.0.0.1', 'https://127.1', 'https://2130706433', 'https://0x7f000001', 'https://0x7f.1', 'https://0177.0.0.1',
    'https://0.0.0.0', 'https://10.0.0.1', 'https://172.16.0.1', 'https://192.168.1.1', 'https://100.64.0.1',
    'https://169.254.169.254', 'https://224.0.0.1', 'https://255.255.255.255',
    'https://[::1]', 'https://[fd00::1]', 'https://[fe80::1]', 'https://[::ffff:10.0.0.1]',
    'https://ai.contoh.com@10.0.0.1', 'https://user:pass@ai.contoh.com', 'https://ai.contoh.com?x=1', 'https://ai.contoh.com#x',
    'https://ai.contoh.com\\@10.0.0.1', "https://ai.contoh.com/\nx", 'https://ai.contöh.com',
]);

it('knows internal IP addresses', function (string $ip, bool $public): void {
    expect(AiBaseUrl::publicAddress($ip))->toBe($public);
})->with([
    ['8.8.8.8', true], ['2606:4700::1111', true], ['10.1.2.3', false], ['169.254.169.254', false], ['100.64.0.1', false],
    ['224.0.0.1', false], ['::1', false], ['fd00::1', false], ['ff02::1', false], ['::ffff:10.0.0.1', false],
    ['64:ff9b::a00:1', false], ['2002:a00:1::', false], ['2001:0:a00:1::', false], ['bukan-ip', false],
]);

it('does not call a public name that points to an internal address', function (string $ip): void {
    Http::fake();
    $this->dns->set('ai.contoh.com', new DnsAnswer('A', '8.8.8.8'), new DnsAnswer(str_contains($ip, ':') ? 'AAAA' : 'A', $ip));

    expect(fn () => resolve(PrismConnector::class)->send(compatible('https://ai.contoh.com/v1'), 's', [['role' => 'user', 'content' => 'Halo']]))
        ->toThrow(RuntimeException::class, trans('PlatformAi.errors.internal'));
    Http::assertNothingSent();
})->with(['10.0.0.5', '127.0.0.1', '169.254.169.254', 'fd00::1']);

it('does not call an address that is no longer allowed', function (): void {
    Http::fake();

    expect(fn () => resolve(PrismConnector::class)->send(compatible('https://10.0.0.5/v1'), 's', [['role' => 'user', 'content' => 'Halo']]))
        ->toThrow(RuntimeException::class, trans('PlatformAi.errors.address'));
    Http::assertNothingSent();
});

it('calls a checked address, and only the service that needs one', function (): void {
    Http::fake(['*' => Http::response([
        'id' => 'x', 'model' => 'model-uji',
        'choices' => [['message' => ['role' => 'assistant', 'content' => 'Halo juga'], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 3, 'completion_tokens' => 2],
    ])]);
    $this->dns->set('ai.contoh.com', new DnsAnswer('A', '8.8.8.8'));
    $connector = resolve(PrismConnector::class);

    $reply = $connector->send(compatible('https://ai.contoh.com/v1'), 's', [['role' => 'user', 'content' => 'Halo']]);
    expect($reply->text)->toBe('Halo juga');
    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://ai.contoh.com/v1/'));

    // A leftover address on another service is ignored.
    $connector->send(compatible('https://ai.contoh.com/v1', AiProvider::Groq), 's', [['role' => 'user', 'content' => 'Halo']]);
    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://api.groq.com/'));
});

it('masks the key in an error, also half hidden', function (string $text, string $shown): void {
    expect(AiErrorText::of(new RuntimeException($text), compatible('https://ai.contoh.com')))->toBe($shown);
})->with([
    ['Bad key sk-uji-0123456789.', 'Bad key ***.'],
    ['Bad key "sk-u****6789", check it', 'Bad key "***", check it'],
    ['Bad key ********6789', 'Bad key ***'],
    ["Quota\n  exceeded", 'Quota exceeded'],
]);
