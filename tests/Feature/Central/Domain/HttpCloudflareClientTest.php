<?php

declare(strict_types=1);

use App\Central\Domains\Cloudflare\CloudflareException;
use App\Central\Domains\Cloudflare\HttpCloudflareClient;
use App\Central\Domains\Cloudflare\Zone;
use App\Platform\Settings\EnvironmentOverrides;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * HttpCloudflareClient (D-220): the shape of each Cloudflare API v4 request, and plain errors without the token.
 */
const CF_API = 'https://api.cloudflare.com/client/v4';

beforeEach(function (): void {
    config([
        'spmb-settings.env.CLOUDFLARE_API_TOKEN' => 'secret-token-123',
        'spmb-settings.env.CLOUDFLARE_ACCOUNT_ID' => 'acc-1',
        'spmb-settings.env.CLOUDFLARE_TUNNEL_ID' => 'tun-1',
    ]);
});

/**
 * @return array<string, mixed>
 */
function cfOk(mixed $result): array
{
    return ['success' => true, 'errors' => [], 'messages' => [], 'result' => $result];
}

it('finds the zone from the longest name down, in the account, with the bearer token', function (): void {
    Http::fake([
        CF_API.'/zones?name=spmb.contoh.sch.id*' => Http::response(cfOk([])),
        CF_API.'/zones?name=contoh.sch.id*' => Http::response(cfOk([['id' => 'z1', 'name' => 'contoh.sch.id']])),
    ]);

    $zone = resolve(HttpCloudflareClient::class)->findZone('SPMB.contoh.sch.id.');

    expect($zone)->toEqual(new Zone('z1', 'contoh.sch.id'));
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->hasHeader('Authorization', 'Bearer secret-token-123')
        && ($request->data()['account.id'] ?? null) === 'acc-1'
        && ($request->data()['name'] ?? null) === 'contoh.sch.id');
});

it('creates a proxied CNAME when the name is free and leaves a correct one alone', function (): void {
    $zone = new Zone('z1', 'contoh.sch.id');
    Http::fakeSequence(CF_API.'/zones/z1/dns_records*')
        ->push(cfOk([]))
        ->push(cfOk(['id' => 'r1']))
        ->push(cfOk([['id' => 'r1', 'type' => 'CNAME', 'name' => 'spmb.contoh.sch.id', 'content' => 'tun-1.cfargotunnel.com', 'proxied' => true]]));
    $client = resolve(HttpCloudflareClient::class);

    expect($client->ensureCname($zone, 'spmb.contoh.sch.id', 'tun-1.cfargotunnel.com'))->toBe('created')
        ->and($client->ensureCname($zone, 'spmb.contoh.sch.id', 'tun-1.cfargotunnel.com'))->toBe('unchanged');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === CF_API.'/zones/z1/dns_records'
        && $request['type'] === 'CNAME'
        && $request['name'] === 'spmb.contoh.sch.id'
        && $request['content'] === 'tun-1.cfargotunnel.com'
        && $request['proxied'] === true);
    Http::assertSentCount(3);
});

it('changes a CNAME that points elsewhere with PATCH', function (): void {
    Http::fakeSequence(CF_API.'/zones/z1/dns_records*')
        ->push(cfOk([['id' => 'r9', 'type' => 'CNAME', 'name' => 'spmb.contoh.sch.id', 'content' => 'old.example', 'proxied' => false]]))
        ->push(cfOk(['id' => 'r9']));

    expect(resolve(HttpCloudflareClient::class)->ensureCname(new Zone('z1', 'contoh.sch.id'), 'spmb.contoh.sch.id', 'tun-1.cfargotunnel.com'))
        ->toBe('updated');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->url() === CF_API.'/zones/z1/dns_records/r9'
        && $request['proxied'] === true);
});

it('adds the hostname rule before the catch-all and keeps the rest of the tunnel configuration', function (): void {
    $url = CF_API.'/accounts/acc-1/cfd_tunnel/tun-1/configurations';
    Http::fake([$url => Http::sequence()
        ->push(cfOk(['config' => [
            'ingress' => [
                ['hostname' => 'portal.example', 'service' => 'http://127.0.0.1:8150', 'originRequest' => ['noTLSVerify' => false]],
                ['service' => 'http_status:404'],
            ],
            'warp-routing' => ['enabled' => false],
        ]]))
        ->push(cfOk(['config' => []])),
    ]);

    expect(resolve(HttpCloudflareClient::class)->ensureIngress('spmb.contoh.sch.id', 'http://127.0.0.1:8150'))->toBe('created');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === $url
        && $request['config']['warp-routing'] === ['enabled' => false]
        && $request['config']['ingress'] === [
            ['hostname' => 'portal.example', 'service' => 'http://127.0.0.1:8150', 'originRequest' => ['noTLSVerify' => false]],
            ['hostname' => 'spmb.contoh.sch.id', 'service' => 'http://127.0.0.1:8150'],
            ['service' => 'http_status:404'],
        ]);
});

it('does not write when the rule is already there', function (): void {
    Http::fake([CF_API.'/accounts/*' => Http::response(cfOk(['config' => ['ingress' => [
        ['hostname' => 'spmb.contoh.sch.id', 'service' => 'http://127.0.0.1:8150'],
        ['service' => 'http_status:404'],
    ]]]))]);

    expect(resolve(HttpCloudflareClient::class)->ensureIngress('spmb.contoh.sch.id', 'http://127.0.0.1:8150'))->toBe('unchanged');
    Http::assertSentCount(1);
});

it('turns failures into plain messages without the token', function (int $status, array $body, string $message): void {
    Http::fake([CF_API.'/*' => Http::response($body, $status)]);

    try {
        resolve(HttpCloudflareClient::class)->ingress();
        $this->fail('No exception');
    } catch (CloudflareException $exception) {
        expect($exception->getMessage())->toContain($message)->not->toContain('secret-token-123')
            ->and($exception->getPrevious())->toBeNull();
    }
})->with([
    'refused token' => [403, ['success' => false, 'errors' => [['code' => 10000, 'message' => 'Authentication error']]], 'Token Cloudflare ditolak'],
    'api error' => [400, ['success' => false, 'errors' => [['code' => 1003, 'message' => 'Invalid tunnel']]], 'Invalid tunnel'],
    'locally managed tunnel' => [200, ['success' => true, 'result' => ['config' => null]], 'file di server'],
]);

it('says Cloudflare cannot be reached on a connection error', function (): void {
    Http::fake([CF_API.'/*' => Http::failedConnection()]);

    expect(fn () => resolve(HttpCloudflareClient::class)->ingress())->toThrow(CloudflareException::class, 'tidak bisa dihubungi');
});

it('sends nothing while the Cloudflare settings are empty', function (): void {
    Http::fake();
    config(['spmb-settings.env.CLOUDFLARE_API_TOKEN' => null]);
    app()->forgetInstance(EnvironmentOverrides::class);
    app()->forgetScopedInstances();

    expect(fn () => resolve(HttpCloudflareClient::class)->ingress())->toThrow(CloudflareException::class, 'belum diisi');
    Http::assertNothingSent();
});
