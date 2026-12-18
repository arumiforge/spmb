<?php

declare(strict_types=1);

use App\Central\Domains\Cloudflare\CloudflareClient;
use App\Central\Domains\Cloudflare\FakeCloudflareClient;
use App\Central\Domains\Dns\DnsAnswer;
use App\Central\Domains\Dns\DnsResolver;
use App\Central\Domains\Dns\FakeDnsResolver;
use App\Central\Domains\DomainChecker;
use App\Central\Domains\DomainProof;
use App\Central\Domains\Jobs\CheckDomain;
use App\Central\Domains\Models\DomainCheck;
use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Enums\DomainStatus;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * DomainChecker (D-220): the six checklist items with a fake Cloudflare, a fake DNS resolver and Http::fake for
 * `/up` and the school proof; the stored history, its pruning and the daily schedule.
 */
beforeEach(function (): void {
    $this->dns = (new FakeDnsResolver)->strict();
    app()->instance(DnsResolver::class, $this->dns);
    $this->cloudflare = new FakeCloudflareClient;
    app()->instance(CloudflareClient::class, $this->cloudflare);
});

function checkerCloudflareOn(FakeCloudflareClient $fake): void
{
    config([
        'spmb-settings.env.CLOUDFLARE_API_TOKEN' => 'test-token',
        'spmb-settings.env.CLOUDFLARE_ACCOUNT_ID' => 'acc-1',
        'spmb-settings.env.CLOUDFLARE_TUNNEL_ID' => 'tun-1',
    ]);
    $fake->addZone('contoh.sch.id');
}

/**
 * @return array<string, string>
 */
function checkerStates(DomainCheck $check): array
{
    return array_column($check->results, 'state', 'key');
}

function checkerAnswers(School $school, string $host): void
{
    Http::fake([
        'https://'.$host.'/up' => Http::response('ok'),
        'https://'.$host.'/.well-known/spmb-sekolah' => Http::response(['proof' => resolve(DomainProof::class)->for($school)]),
    ]);
}

it('passes every item for a connected domain that answers as its school', function (): void {
    checkerCloudflareOn($this->cloudflare);
    $school = school('a', false);
    $domain = $school->domains()->create(['host' => 'spmb.contoh.sch.id']);
    $this->dns->set('spmb.contoh.sch.id', new DnsAnswer('A', '104.16.0.1'));
    $this->cloudflare->addRecord('contoh.sch.id', 'CNAME', 'spmb.contoh.sch.id', 'tun-1.cfargotunnel.com');
    $this->cloudflare->ensureIngress('spmb.contoh.sch.id', 'http://127.0.0.1:8150');
    checkerAnswers($school, 'spmb.contoh.sch.id');

    $check = resolve(DomainChecker::class)->check($domain);

    expect($check->ok)->toBeTrue()
        ->and(checkerStates($check))->toBe([
            'resolves' => 'ok', 'zone' => 'ok', 'dns' => 'ok', 'ingress' => 'ok', 'https' => 'ok', 'school' => 'ok',
        ])
        ->and($domain->fresh()?->status)->toBe(DomainStatus::Ok)
        ->and($domain->fresh()?->checked_at)->not->toBeNull();
});

it('skips the Cloudflare items when Cloudflare is not configured and still passes', function (): void {
    $school = school('a', false);
    $domain = $school->domains()->first();
    $this->dns->set('a.test', new DnsAnswer('A', '127.0.0.1'));
    checkerAnswers($school, 'a.test');

    $check = resolve(DomainChecker::class)->check($domain);

    expect(checkerStates($check))->toBe([
        'resolves' => 'ok', 'zone' => 'skipped', 'dns' => 'skipped', 'ingress' => 'skipped', 'https' => 'ok', 'school' => 'ok',
    ])->and($check->ok)->toBeTrue();
});

it('fails when the host answers as another school', function (): void {
    $school = school('a', false);
    $other = school('b', false);
    $domain = $school->domains()->first();
    $this->dns->set('a.test', new DnsAnswer('A', '127.0.0.1'));
    checkerAnswers($other, 'a.test');

    $check = resolve(DomainChecker::class)->check($domain);

    expect(checkerStates($check)['school'])->toBe('failed')
        ->and($check->results[5]['hint'])->toContain('sekolah lain')
        ->and($check->ok)->toBeFalse()
        ->and($domain->fresh()?->status)->toBe(DomainStatus::Failed);
});

it('fails the DNS items and skips what depends on them', function (): void {
    checkerCloudflareOn($this->cloudflare);
    $domain = school('a', false)->domains()->create(['host' => 'spmb.lain.sch.id']);
    Http::fake();

    $check = resolve(DomainChecker::class)->check($domain);

    expect(checkerStates($check))->toBe([
        'resolves' => 'failed', 'zone' => 'failed', 'dns' => 'skipped', 'ingress' => 'failed', 'https' => 'skipped', 'school' => 'skipped',
    ]);
    Http::assertNothingSent();
});

it('reports an unproxied CNAME, a refused Cloudflare call and an HTTPS error', function (): void {
    checkerCloudflareOn($this->cloudflare);
    $school = school('a', false);
    $domain = $school->domains()->create(['host' => 'spmb.contoh.sch.id']);
    $this->dns->set('spmb.contoh.sch.id', new DnsAnswer('CNAME', 'tun-1.cfargotunnel.com'));
    $this->cloudflare->addRecord('contoh.sch.id', 'CNAME', 'spmb.contoh.sch.id', 'tun-1.cfargotunnel.com', false);
    Http::fake(['https://spmb.contoh.sch.id/up' => Http::response('', 502)]);

    $results = resolve(DomainChecker::class)->run($domain);
    expect($results[2]->hint)->toContain('proxy')
        ->and($results[3]->state->value)->toBe('failed')
        ->and($results[4]->hint)->toContain('502')
        ->and($results[5]->state->value)->toBe('skipped');

    $this->cloudflare->failNext('Cloudflare tidak bisa dihubungi.');
    expect(resolve(DomainChecker::class)->run($domain)[1]->hint)->toBe('Cloudflare tidak bisa dihubungi.');
});

it('keeps only the newest runs per domain', function (): void {
    $school = school('a', false);
    $domain = $school->domains()->first();
    $other = school('b', false)->domains()->first();
    Http::fake();
    $checker = resolve(DomainChecker::class);

    $checker->check($other);
    foreach (range(1, DomainChecker::KEEP + 3) as $ignored) {
        $checker->check($domain);
    }

    expect(DomainCheck::query()->where('domain_id', $domain->id)->count())->toBe(DomainChecker::KEEP)
        ->and(DomainCheck::query()->where('domain_id', $other->id)->count())->toBe(1)
        ->and($domain->checks()->first()?->id)->toBe(DomainCheck::query()->max('id'));
});

it('queues one maintenance job per domain from the command and checks inline with --sync', function (): void {
    school('a', false);
    school('b', false);
    Queue::fake();

    $this->artisan('spmb:domains:check')->assertSuccessful();

    Queue::assertPushed(CheckDomain::class, 2);
    Queue::assertPushed(CheckDomain::class, fn (CheckDomain $job): bool => $job->queue === 'maintenance');

    Http::fake();
    $this->artisan('spmb:domains:check', ['--sync' => true])->expectsOutputToContain('[!!] a.test')->assertSuccessful();
    expect(Domain::query()->where('status', DomainStatus::Failed)->count())->toBe(2);
});

it('runs the queued job for one domain', function (): void {
    $domain = school('a', false)->domains()->first();
    Http::fake();

    new CheckDomain($domain->id)->handle(resolve(DomainChecker::class));

    expect($domain->checks()->count())->toBe(1);
});

it('schedules the daily check of every domain', function (): void {
    $events = collect(resolve(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'spmb:domains:check'));

    expect($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('17 3 * * *');
});
