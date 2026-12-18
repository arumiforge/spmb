<?php

declare(strict_types=1);

use App\Central\Domains\Cloudflare\CloudflareClient;
use App\Central\Domains\Cloudflare\CloudflareException;
use App\Central\Domains\Cloudflare\FakeCloudflareClient;
use App\Central\Domains\Cloudflare\IngressRule;
use App\Central\Domains\DomainConnector;
use App\Central\Models\Domain;

/**
 * DomainConnector (D-220): a proxied CNAME to the tunnel and a tunnel ingress rule, both idempotent; without
 * Cloudflare settings nothing changes and the log line says the DNS is set by hand.
 */
function connectorCloudflare(): FakeCloudflareClient
{
    config([
        'spmb-settings.env.CLOUDFLARE_API_TOKEN' => 'test-token',
        'spmb-settings.env.CLOUDFLARE_ACCOUNT_ID' => 'acc-1',
        'spmb-settings.env.CLOUDFLARE_TUNNEL_ID' => 'TUN-1',
    ]);

    $fake = new FakeCloudflareClient;
    $fake->addZone('contoh.sch.id');
    $fake->setIngress([
        ['hostname' => 'localhost', 'service' => 'http://127.0.0.1:8150'],
        ['hostname' => 'lain.example', 'service' => 'http://127.0.0.1:9000'],
        ['service' => 'http_status:404'],
    ]);
    app()->instance(CloudflareClient::class, $fake);

    return $fake;
}

it('creates the CNAME and the ingress rule once, then leaves them alone', function (): void {
    $fake = connectorCloudflare();
    $domain = school('a', false)->domains()->create(['host' => 'spmb.contoh.sch.id']);

    $line = resolve(DomainConnector::class)->connect($domain);

    expect($line)->toContain('spmb.contoh.sch.id')->toContain('dibuat')
        ->and($fake->writes())->toBe(2);

    $zone = $fake->findZone('spmb.contoh.sch.id');
    $records = $fake->dnsRecords($zone, 'spmb.contoh.sch.id');
    expect($records)->toHaveCount(1)
        ->and($records[0]->type)->toBe('CNAME')
        ->and($records[0]->content)->toBe('tun-1.cfargotunnel.com')
        ->and($records[0]->proxied)->toBeTrue();

    // The new rule sits before the catch-all and copies the central host's service.
    expect(array_map(static fn (IngressRule $rule): ?string => $rule->hostname, $fake->ingress()))
        ->toBe(['localhost', 'lain.example', 'spmb.contoh.sch.id', null])
        ->and($fake->ingress()[2]->service)->toBe('http://127.0.0.1:8150');

    $again = resolve(DomainConnector::class)->connect($domain);
    expect($again)->toContain('sudah ada')->and($fake->writes())->toBe(2)
        ->and($fake->ingress())->toHaveCount(4);
});

it('uses the configured origin and repairs a CNAME that points elsewhere', function (): void {
    $fake = connectorCloudflare();
    config(['services.cloudflare.origin' => 'http://web:8000']);
    $fake->addRecord('contoh.sch.id', 'CNAME', 'spmb.contoh.sch.id', 'old.example', false);
    $domain = school('a', false)->domains()->create(['host' => 'spmb.contoh.sch.id']);

    expect(resolve(DomainConnector::class)->connect($domain))->toContain('diperbarui');

    $record = $fake->dnsRecords($fake->findZone('spmb.contoh.sch.id'), 'spmb.contoh.sch.id')[0];
    expect($record->content)->toBe('tun-1.cfargotunnel.com')->and($record->proxied)->toBeTrue()
        ->and($fake->ingress()[2]->service)->toBe('http://web:8000');
});

it('refuses when an A record uses the name or the zone is not in the account', function (): void {
    $fake = connectorCloudflare();
    $fake->addRecord('contoh.sch.id', 'A', 'spmb.contoh.sch.id', '203.0.113.5');
    $taken = school('a', false)->domains()->create(['host' => 'spmb.contoh.sch.id']);
    $outside = school('a', false)->domains()->create(['host' => 'spmb.lain.sch.id']);

    expect(fn () => resolve(DomainConnector::class)->connect($taken))
        ->toThrow(CloudflareException::class, 'Sudah ada catatan A')
        ->and(fn () => resolve(DomainConnector::class)->connect($outside))
        ->toThrow(CloudflareException::class, 'belum ada di akun Cloudflare');
});

it('writes nothing when the app\'s tunnel service cannot be found', function (): void {
    $fake = connectorCloudflare();
    $fake->setIngress([['service' => 'http_status:404']]);
    $domain = school('a', false)->domains()->create(['host' => 'spmb.contoh.sch.id']);

    expect(fn () => resolve(DomainConnector::class)->connect($domain))
        ->toThrow(CloudflareException::class, 'CLOUDFLARE_TUNNEL_ORIGIN')
        ->and($fake->writes())->toBe(0);
});

it('says the DNS must be set by hand when Cloudflare is not configured', function (): void {
    $fake = new FakeCloudflareClient;
    app()->instance(CloudflareClient::class, $fake);
    $domain = school('a', false)->domains()->first();

    expect($domain)->toBeInstanceOf(Domain::class);
    expect(resolve(DomainConnector::class)->connect($domain))->toContain('perlu diatur sendiri')
        ->and($fake->writes())->toBe(0);
});
