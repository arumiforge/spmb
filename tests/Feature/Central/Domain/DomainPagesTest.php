<?php

declare(strict_types=1);

use App\Central\Domains\Cloudflare\CloudflareClient;
use App\Central\Domains\Cloudflare\FakeCloudflareClient;
use App\Central\Domains\Dns\DnsAnswer;
use App\Central\Domains\Dns\DnsResolver;
use App\Central\Domains\Dns\FakeDnsResolver;
use App\Central\Domains\DomainProof;
use App\Central\Models\Domain;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Enums\DomainStatus;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\CentralAuditLog;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The domain page of a school (`/sekolah/{slug}/domain` @central): list with checklist and history, add, check now,
 * connect through Cloudflare, make primary and remove. Every change leaves a central audit row with the school's id.
 */
beforeEach(function (): void {
    $this->withoutVite();
    $this->school = school('a', false);
    $this->admin = PlatformUser::factory()->twoFactor()->create();
    $this->page = 'http://localhost/sekolah/'.$this->school->slug.'/domain';
});

function pageDomain(School $school, string $host, bool $primary = false): Domain
{
    return Domain::query()->create(['school_id' => $school->id, 'host' => $host, 'is_primary' => $primary]);
}

/**
 * @return list<CentralAuditLog>
 */
function domainAudit(Domain $domain): array
{
    return CentralAuditLog::query()
        ->where('auditable_type', $domain->getMorphClass())
        ->where('auditable_id', (string) $domain->id)
        ->orderBy('id')
        ->get()
        ->all();
}

function pagesCloudflareOn(): FakeCloudflareClient
{
    config([
        'spmb-settings.env.CLOUDFLARE_API_TOKEN' => 'token',
        'spmb-settings.env.CLOUDFLARE_ACCOUNT_ID' => 'acc',
        'spmb-settings.env.CLOUDFLARE_TUNNEL_ID' => 'tun',
        'services.cloudflare.origin' => 'http://app:8000',
    ]);
    $fake = new FakeCloudflareClient;
    app()->instance(CloudflareClient::class, $fake);

    return $fake;
}

it('shows the domains of the school with their checklist, Cloudflare state and the proof path', function (): void {
    $this->actingAs($this->admin, 'platform')->get($this->page)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Domain/Index')
            ->where('school.slug', $this->school->slug)
            ->where('cloudflare.configured', false)
            ->where('proofPath', DomainProof::PATH)
            ->has('domains', 1)
            ->where('domains.0.host', 'a.test')
            ->where('domains.0.isPrimary', true)
            ->where('domains.0.status', DomainStatus::Pending->value)
            ->has('domains.0.items', 6)
            ->where('domains.0.items.0.state', null)
            ->has('domains.0.history', 0));
});

it('adds a domain from a pasted address and audits it with the school', function (): void {
    $response = $this->actingAs($this->admin, 'platform')->post($this->page, ['host' => 'HTTPS://Spmb.Contoh.sch.id/daftar?x=1'])
        ->assertRedirect('/sekolah/'.$this->school->slug.'/domain');

    $domain = Domain::query()->where('host', 'spmb.contoh.sch.id')->firstOrFail();
    $audit = domainAudit($domain);

    expect($domain->school_id)->toBe($this->school->id)
        ->and($domain->is_primary)->toBeFalse()
        ->and($audit)->toHaveCount(1)
        ->and($audit[0]->event)->toBe(AuditEvent::Created)
        ->and($audit[0]->school_id)->toBe($this->school->id)
        ->and(StaffAccounts::flash($response)['success'] ?? null)->toContain('spmb.contoh.sch.id');
});

it('refuses a wrong, taken or central host', function (string $host, string $message): void {
    school('b', false);

    $this->actingAs($this->admin, 'platform')->from($this->page)->post($this->page, ['host' => $host])
        ->assertRedirect($this->page)
        ->assertSessionHasErrors(['host' => $message]);

    expect(Domain::query()->where('school_id', $this->school->id)->count())->toBe(1);
})->with([
    'empty' => ['', 'Isi nama domain.'],
    'no dot' => ['sekolah', 'Periksa lagi penulisan domain, misalnya spmb.namasekolah.sch.id.'],
    'bad characters' => ['spmb_sekolah!.id', 'Periksa lagi penulisan domain, misalnya spmb.namasekolah.sch.id.'],
    'other school' => ['b.test', 'Domain ini sudah dipakai sekolah lain atau sudah ada di daftar.'],
    'central' => ['localhost', 'Domain ini dipakai portal pusat, tidak bisa untuk sekolah.'],
]);

it('checks a domain now and shows the result in the history', function (): void {
    $dns = new FakeDnsResolver;
    $dns->set('a.test', new DnsAnswer('A', '203.0.113.7'));
    app()->instance(DnsResolver::class, $dns);
    Http::fake([
        'https://a.test/up' => Http::response('ok'),
        'https://a.test'.DomainProof::PATH => Http::response(['proof' => resolve(DomainProof::class)->for($this->school)]),
    ]);
    $domain = $this->school->domains()->firstOrFail();

    $response = $this->actingAs($this->admin, 'platform')->post($this->page.'/'.$domain->id.'/periksa')->assertRedirect();

    expect($domain->fresh()?->status)->toBe(DomainStatus::Ok)
        ->and($domain->fresh()?->checked_at)->not->toBeNull()
        ->and(StaffAccounts::flash($response)['success'] ?? null)->toBe('Domain a.test sudah berjalan.');

    $this->actingAs($this->admin, 'platform')->get($this->page)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('domains.0.status', 'ok')
            ->where('domains.0.items.0.state', 'ok')
            ->where('domains.0.items.1.state', 'skipped')
            ->has('domains.0.history', 1)
            ->where('domains.0.history.0.ok', true));
});

it('connects a domain through Cloudflare and audits the change', function (): void {
    $fake = pagesCloudflareOn();
    $domain = pageDomain($this->school, 'spmb.contoh.sch.id');

    $response = $this->actingAs($this->admin, 'platform')->post($this->page.'/'.$domain->id.'/hubungkan')->assertRedirect();

    expect(StaffAccounts::flash($response)['success'] ?? null)->toContain('spmb.contoh.sch.id')
        ->and($fake->ingress())->toHaveCount(2)
        ->and(collect(domainAudit($domain))->pluck('event')->all())->toBe([AuditEvent::Updated]);
});

it('tells why connecting failed and changes nothing', function (): void {
    $fake = pagesCloudflareOn();
    $fake->failNext('Token Cloudflare ditolak.');
    $domain = pageDomain($this->school, 'spmb.contoh.sch.id');

    $response = $this->actingAs($this->admin, 'platform')->post($this->page.'/'.$domain->id.'/hubungkan')->assertRedirect();

    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Domain spmb.contoh.sch.id belum terhubung: Token Cloudflare ditolak.')
        ->and(domainAudit($domain))->toBe([]);
});

it('says to set the DNS by hand when Cloudflare is not set up', function (): void {
    $domain = pageDomain($this->school, 'spmb.contoh.sch.id');

    $response = $this->actingAs($this->admin, 'platform')->post($this->page.'/'.$domain->id.'/hubungkan')->assertRedirect();

    expect(StaffAccounts::flash($response)['success'] ?? null)->toContain('perlu diatur sendiri')
        ->and(domainAudit($domain))->toBe([]);
});

it('moves the primary flag to another domain and audits both', function (): void {
    $old = $this->school->domains()->firstOrFail();
    $new = pageDomain($this->school, 'spmb.contoh.sch.id');

    $this->actingAs($this->admin, 'platform')->post($this->page.'/'.$new->id.'/utama')->assertRedirect();

    expect($old->fresh()?->is_primary)->toBeFalse()
        ->and($new->fresh()?->is_primary)->toBeTrue()
        ->and(domainAudit($old))->toHaveCount(1)
        ->and(domainAudit($new))->toHaveCount(1);
});

it('removes a domain that is not primary and keeps the primary one', function (): void {
    $primary = $this->school->domains()->firstOrFail();
    $other = pageDomain($this->school, 'spmb.contoh.sch.id');

    $this->actingAs($this->admin, 'platform')->delete($this->page.'/'.$other->id)->assertRedirect();
    $kept = $this->actingAs($this->admin, 'platform')->delete($this->page.'/'.$primary->id)->assertRedirect();

    expect(Domain::query()->find($other->id))->toBeNull()
        ->and(domainAudit($other)[0]->event ?? null)->toBe(AuditEvent::Deleted)
        ->and($primary->fresh())->not->toBeNull()
        ->and(StaffAccounts::flash($kept)['error'] ?? null)->toStartWith('Domain utama a.test tidak bisa dihapus.');
});

it('never reaches a domain of another school through this school\'s page', function (string $method, string $suffix): void {
    $other = school('b', false)->domains()->firstOrFail();

    $this->actingAs($this->admin, 'platform')->json($method, $this->page.'/'.$other->id.$suffix)->assertNotFound();

    expect($other->fresh()?->is_primary)->toBeTrue();
})->with([
    'check' => ['post', '/periksa'],
    'connect' => ['post', '/hubungkan'],
    'primary' => ['post', '/utama'],
    'remove' => ['delete', ''],
]);
