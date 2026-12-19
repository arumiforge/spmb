<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Analitik\Support\UserAgent;
use App\Modules\Analitik\Support\VisitBuffer;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Redis;
use Tests\Feature\Analitik\AnalitikFixtures as Fx;
use Tests\Support\StaffAccounts;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 03:00:00', 'UTC'));
});

it('counts a page view, a visitor and the breakdowns of a public page', function (): void {
    $school = school('a');

    Fx::visit('http://a.test/jadwal', ['Referer' => 'https://www.google.com/search?q=spmb'])->assertOk();

    expect(Fx::buffer($school))->toEqualCanonicalizing([
        'views' => '1',
        'visitors' => '1',
        'page|situs.jadwal' => '1',
        'referrer|google.com' => '1',
        'device|desktop' => '1',
        'language|id' => '1',
    ]);
});

it('counts one visitor per browser and day, and every page view', function (): void {
    $school = school('a');

    Fx::visit('http://a.test/')->assertOk();
    Fx::visit('http://a.test/jadwal', ['Referer' => 'http://a.test/'])->assertOk();
    Fx::visit('http://a.test/', [], '198.51.100.20', Fx::PHONE)->assertOk();

    $buffer = Fx::buffer($school);

    expect($buffer['views'])->toBe('3')
        ->and($buffer['visitors'])->toBe('2')
        ->and($buffer['page|beranda'])->toBe('2')
        ->and($buffer['page|situs.jadwal'])->toBe('1')
        ->and($buffer['referrer|langsung'])->toBe('2')
        ->and($buffer)->not->toHaveKey('referrer|a.test')
        ->and($buffer['device|desktop'])->toBe('2')
        ->and($buffer['device|mobile'])->toBe('1');

    // The next day the same browser is a new visitor.
    $this->travelTo(CarbonImmutable::parse('2027-01-11 03:00:00', 'UTC'));
    Fx::visit('http://a.test/')->assertOk();

    expect(Fx::buffer($school, '2027-01-11')['visitors'])->toBe('1');
});

it('counts the page by its route name and the page language', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    $school = school('a');

    Fx::visit('http://a.test/en/jadwal')->assertOk();
    Fx::visit('http://a.test/ar')->assertOk();

    $buffer = Fx::buffer($school);

    expect($buffer['page|situs.jadwal'])->toBe('1')
        ->and($buffer['page|beranda'])->toBe('1')
        ->and($buffer['language|en'])->toBe('1')
        ->and($buffer['language|ar'])->toBe('1');
});

it('counts an Inertia page visit but no partial reload or prefetch', function (): void {
    $school = school('a');
    $version = Fx::visit('http://a.test/')->viewData('page')['version'] ?? '';

    Fx::visit('http://a.test/jadwal', ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version])->assertOk();
    Fx::visit('http://a.test/jadwal', [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'Situs/Jadwal',
        'X-Inertia-Partial-Data' => 'waves',
    ])->assertOk();
    Fx::visit('http://a.test/jadwal', ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version, 'Purpose' => 'prefetch'])->assertOk();
    Fx::visit('http://a.test/', ['Sec-Purpose' => 'prefetch;prerender'])->assertOk();

    $buffer = Fx::buffer($school);

    expect($buffer['views'])->toBe('2')
        ->and($buffer['page|situs.jadwal'])->toBe('1');
});

it('does not count bots, empty user agents or HEAD requests', function (string $agent): void {
    $school = school('a');

    Fx::visit('http://a.test/', [], Fx::IP, $agent)->assertOk();

    expect(Fx::buffer($school))->toBe([]);
})->with([
    'Googlebot' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    'WhatsApp preview' => 'WhatsApp/2.23.20.0',
    'headless browser' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0 Safari/537.36',
    'curl' => 'curl/8.5.0',
    'empty' => '',
]);

it('does not count a HEAD request', function (): void {
    $school = school('a');

    test()->withHeaders(['User-Agent' => Fx::BROWSER])->call('HEAD', 'http://a.test/');
    $school->makeCurrent();

    expect(Fx::buffer($school))->toBe([]);
});

it('does not count signed-in staff', function (): void {
    $school = school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web');
    Fx::visit('http://a.test/')->assertOk();

    expect(Fx::buffer($school))->toBe([]);
});

it('does not count pages that are not public, missing pages or redirects', function (): void {
    $school = school('a');

    Fx::visit('http://a.test/masuk')->assertOk();
    Fx::visit('http://a.test/tidak-ada')->assertNotFound();
    Fx::visit('http://a.test/en/jadwal')->assertRedirect();
    Fx::visit('http://a.test/sitemap.xml')->assertOk();

    expect(Fx::buffer($school))->toBe([]);
});

it('counts nothing while the Analitik module is off', function (): void {
    $school = school('a');
    resolve(ModuleManager::class)->disable('analitik');

    Fx::visit('http://a.test/')->assertOk();

    expect(Fx::buffer($school))->toBe([])
        ->and(Fx::keys($school))->toBe([]);
});

it('caps the distinct values of a dimension per day and counts the rest as lainnya', function (): void {
    $school = school('a');

    for ($i = 1; $i <= VisitBuffer::VALUE_CAP + 2; $i++) {
        Fx::visit('http://a.test/', ['Referer' => "https://spam{$i}.example.org/"])->assertOk();
    }

    Fx::visit('http://a.test/', ['Referer' => 'https://spam1.example.org/again'])->assertOk();
    Fx::visit('http://a.test/', ['Referer' => 'not a url'])->assertOk();

    $referrers = array_filter(Fx::buffer($school), static fn (string $field): bool => str_starts_with($field, 'referrer|'), ARRAY_FILTER_USE_KEY);

    expect($referrers)->toHaveCount(VisitBuffer::VALUE_CAP + 1)
        ->and($referrers['referrer|spam1.example.org'])->toBe('2')
        ->and($referrers['referrer|lainnya'])->toBe('3');
});

it('tells bots and device classes apart from the user agent', function (): void {
    expect(UserAgent::isBot(Fx::BROWSER))->toBeFalse()
        ->and(UserAgent::isBot(null))->toBeTrue()
        ->and(UserAgent::isBot('Symfony'))->toBeTrue()
        ->and(UserAgent::isBot('Mozilla/5.0 (compatible; bingbot/2.0)'))->toBeTrue()
        ->and(UserAgent::device(Fx::PHONE))->toBe(UserAgent::MOBILE)
        ->and(UserAgent::device('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15'))->toBe(UserAgent::TABLET)
        ->and(UserAgent::device('Mozilla/5.0 (Linux; Android 13; SM-X200) AppleWebKit/537.36 Chrome/120.0 Safari/537.36'))->toBe(UserAgent::TABLET)
        ->and(UserAgent::device('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)'))->toBe(UserAgent::MOBILE)
        ->and(UserAgent::device(Fx::BROWSER))->toBe(UserAgent::DESKTOP);
});

it('keeps no IP address or user agent in Valkey, only a daily salted hash', function (): void {
    $school = school('a');

    Fx::visit('http://a.test/')->assertOk();

    $redis = Redis::connection();
    $prefix = VisitBuffer::prefix($school->id);
    $seen = $redis->smembers($prefix.'seen:'.Fx::DAY);

    expect($seen)->toHaveCount(1)
        ->and($seen[0])->toMatch('/\A[0-9a-f]{32}\z/')
        ->and($seen[0])->not->toBe(substr(hash('sha256', "\n".Fx::IP."\n".Fx::BROWSER), 0, 32))
        ->and($redis->ttl($prefix.'seen:'.Fx::DAY))->toBeGreaterThan(0)->toBeLessThanOrEqual(VisitBuffer::TTL)
        ->and($redis->ttl($prefix.'salt:'.Fx::DAY))->toBeGreaterThan(0);

    expect(Fx::dump($school))->not->toContain(Fx::IP)->not->toContain('Chrome')->not->toContain('Windows');
});
