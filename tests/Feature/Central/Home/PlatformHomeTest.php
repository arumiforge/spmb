<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Home\PlatformDashboard;
use App\Central\Models\Domain;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\RunStatus;
use App\Enums\DomainStatus;
use App\Enums\SchoolStatus;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * `/` on a central host (D-166, D-167): the portal's front page for visitors in three languages (D-109, SSR), and
 * the Platform Admin home with central figures only.
 */
beforeEach(function (): void {
    $this->withoutVite();
    config(['inertia.ssr.enabled' => false]);
});

it('shows the front page to visitors in Indonesian, English and Arabic', function (string $path, string $locale, string $dir, string $heading): void {
    $this->get('http://localhost'.$path)
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false)
        ->assertSee('hreflang="ar"', false)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Landing', shouldExist: false)
            ->where('locale', $locale)
            ->where('dir', $dir)
            ->where('t.PlatformLanding.hero.heading', $heading)
            ->where('title', fn (string $title): bool => str_starts_with($title, (string) config('app.name')))
            ->where('contact', ['name' => '', 'email' => '', 'phone' => '', 'phoneHref' => ''])
            ->where('auth.user', null)
            ->where('menu', [])
            ->where('languages.0.url', '/')
            ->where('languages.1.url', '/en')
            ->where('languages.2.url', '/ar')
            ->where('languages.2.dir', 'rtl')
            ->missing('schools')
            ->missing('runs')
            ->etc());
})->with([
    'Indonesian' => ['/', 'id', 'ltr', 'Penerimaan murid baru yang mudah, untuk sekolah Anda'],
    'English' => ['/en', 'en', 'ltr', 'Easy new student admission for your school'],
    'Arabic' => ['/ar', 'ar', 'rtl', 'قبول الطلاب الجدد بسهولة لمدرستكم'],
]);

it('shows the platform contact details from the platform settings', function (): void {
    $settings = resolve(PlatformSettings::class);
    $settings->set('platform.identity.name', 'Tim Layanan Uji');
    $settings->set('platform.identity.email', 'halo@layanan.test');
    $settings->set('platform.identity.phone', '0812-3456-7890');

    $this->get('http://localhost/en')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('contact', [
                'name' => 'Tim Layanan Uji',
                'email' => 'halo@layanan.test',
                'phone' => '0812-3456-7890',
                'phoneHref' => 'tel:081234567890',
            ])
            ->etc());
});

it('renders the front page on the server and the Platform Admin home in the browser', function (): void {
    config(['inertia.ssr.enabled' => true, 'inertia.ssr.ensure_bundle_exists' => false]);
    Http::fake(['*' => Http::response(['head' => ['<meta name="ssr" content="on">'], 'body' => '<div id="app">SSR</div>'])]);

    foreach (['/', '/en', '/ar'] as $path) {
        $this->get('http://localhost'.$path)->assertOk()->assertSee('<div id="app">SSR</div>', false);
    }

    Http::assertSentCount(3);

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')
        ->get('http://localhost/')
        ->assertOk()
        ->assertDontSee('<div id="app">SSR</div>', false);

    Http::assertSentCount(3);
});

it('shows a Platform Admin the schools per status, the latest provisioning runs and failed domains', function (): void {
    $a = school('a', makeCurrent: false);
    $b = school('b', makeCurrent: false);
    $b->forceFill(['status' => SchoolStatus::Suspended])->save();

    $older = ProvisioningRun::query()->forceCreate(['school_id' => $a->id, 'status' => RunStatus::Done, 'options' => []]);
    $newer = ProvisioningRun::query()->forceCreate(['school_id' => $b->id, 'status' => RunStatus::Failed, 'options' => []]);

    $failed = Domain::query()->create(['school_id' => $b->id, 'host' => 'rusak.b.test', 'is_primary' => false]);
    $failed->forceFill(['status' => DomainStatus::Failed, 'checked_at' => now()])->save();

    $admin = PlatformUser::factory()->twoFactor()->create(['name' => 'Admin Uji']);

    $this->actingAs($admin, 'platform')->get('http://localhost/')
        ->assertOk()
        ->assertSee('<html lang="id" dir="ltr"', false)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Beranda')
            ->where('title', 'Beranda')
            ->where('name', 'Admin Uji')
            ->where('schools', [
                ['status' => 'active', 'count' => 1],
                ['status' => 'provisioning', 'count' => 0],
                ['status' => 'suspended', 'count' => 1],
                ['status' => 'archived', 'count' => 0],
            ])
            ->where('schoolsUrl', 'http://localhost/sekolah')
            ->has('runs', 2)
            ->where('runs.0.id', $newer->id)
            ->where('runs.0.status', 'failed')
            ->where('runs.0.school', $b->name)
            ->where('runs.0.url', 'http://localhost/sekolah/b')
            ->where('runs.1.id', $older->id)
            ->where('failedDomains.total', 1)
            ->where('failedDomains.items.0.host', 'rusak.b.test')
            ->where('failedDomains.items.0.school', $b->name)
            ->where('failedDomains.items.0.url', 'http://localhost/sekolah/b/domain')
            ->where('links', [
                ['key' => 'newSchool', 'url' => 'http://localhost/sekolah/baru'],
                ['key' => 'server', 'url' => 'http://localhost/kondisi-server'],
            ])
            ->where('menu.0.items.0.active', true)
            ->has('t.PlatformBeranda')
            ->missing('t.PlatformLanding')
            ->missing('contact'));
});

it('limits the lists and counts every failed domain', function (): void {
    $a = school('a', makeCurrent: false);

    foreach (range(1, PlatformDashboard::RUNS + 2) as $index) {
        ProvisioningRun::query()->forceCreate(['school_id' => $a->id, 'status' => RunStatus::Done, 'options' => []]);
    }

    foreach (range(1, PlatformDashboard::DOMAINS + 3) as $index) {
        Domain::query()->create(['school_id' => $a->id, 'host' => 'rusak'.$index.'.a.test', 'is_primary' => false])
            ->forceFill(['status' => DomainStatus::Failed])->save();
    }

    Domain::query()->create(['school_id' => $a->id, 'host' => 'beres.a.test', 'is_primary' => false])
        ->forceFill(['status' => DomainStatus::Ok])->save();

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')->get('http://localhost/')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('runs', PlatformDashboard::RUNS)
            ->has('failedDomains.items', PlatformDashboard::DOMAINS)
            ->where('failedDomains.total', PlatformDashboard::DOMAINS + 3)
            ->etc());
});

it('shows the front page, not the Platform Admin home, to a school account on the central host', function (): void {
    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->get('http://localhost/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Landing', shouldExist: false)
            ->where('auth.user', null)
            ->missing('schools')
            ->etc());
});

it('leaves the home page of a school host as it is', function (): void {
    school('a', makeCurrent: false);

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Demo/Beranda', shouldExist: false)
            ->missing('schools')
            ->missing('contact')
            ->etc());
});
