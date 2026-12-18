<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Events\SubscriptionStatusChanged;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Home\PlatformDashboard;
use App\Central\Models\Domain;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\RunStatus;
use App\Enums\DomainStatus;
use App\Enums\SchoolStatus;
use App\Platform\Settings\Contracts\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BillingFixtures;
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

// R9 billing overview
/** A payment row written directly (the payment rules are tested in Billing\Payments). */
function r9Payment(Subscription $subscription, PaymentStatus $status, string $amount, string $createdAt, ?string $decidedAt = null): Payment
{
    return Payment::query()->forceCreate([
        'school_id' => $subscription->school_id,
        'subscription_id' => $subscription->id,
        'source' => PaymentSource::School,
        'method' => PaymentMethod::Transfer,
        'amount' => $amount,
        'paid_on' => CarbonImmutable::parse($createdAt)->toDateString(),
        'status' => $status,
        'submitted_by' => 'uji',
        'decided_at' => $decidedAt === null ? null : CarbonImmutable::parse($decidedAt),
        'created_at' => CarbonImmutable::parse($createdAt),
        'updated_at' => CarbonImmutable::parse($createdAt),
    ]);
}

it('shows a Platform Admin the subscriptions, the ending ones, the held schools and the payments', function (): void {
    Event::fake([SubscriptionStatusChanged::class]);
    $this->travelTo(CarbonImmutable::parse('2027-03-20 10:00:00', 'UTC'));
    $changes = resolve(SubscriptionChanges::class);
    $a = school('a', makeCurrent: false);
    $b = school('b', makeCurrent: false);
    $c = school('c', makeCurrent: false);
    School::forgetCurrent();

    $day = static fn (string $date): CarbonImmutable => CarbonImmutable::parse($date);
    $subA = $changes->start($a, BillingFixtures::plan('dasar'), SubscriptionStatus::Active, $day('2026-03-26'), $day('2027-03-25'));
    $subB = $changes->start($b, null, SubscriptionStatus::Trial, $day('2027-03-04'), $day('2027-04-03'));
    $subC = $changes->start($c, BillingFixtures::plan('lengkap'), SubscriptionStatus::Active, $day('2026-03-11'), $day('2027-03-10'));
    $changes->transition($subC, SubscriptionStatus::Grace, 'Masa berlaku habis', $day('2027-03-11'));
    $changes->hold($subC->refresh(), 'Gelombang masih dibuka', $day('2027-03-11'));

    $older = r9Payment($subA, PaymentStatus::Pending, '1200000', '2027-03-18 08:00:00');
    $newer = r9Payment($subB, PaymentStatus::Pending, '600000', '2027-03-19 08:00:00');
    r9Payment($subA, PaymentStatus::Confirmed, '1200000', '2027-03-02 08:00:00', '2027-03-05 08:00:00');
    // 06:00 on 1 March in the platform's zone (Asia/Jakarta by default): this month.
    r9Payment($subB, PaymentStatus::Confirmed, '300000.50', '2027-02-27 08:00:00', '2027-02-28 23:00:00');
    // 23:00 on 28 February in the platform's zone: last month.
    r9Payment($subB, PaymentStatus::Confirmed, '999', '2027-02-27 08:00:00', '2027-02-28 16:00:00');
    r9Payment($subC, PaymentStatus::Rejected, '5000', '2027-03-10 08:00:00', '2027-03-11 08:00:00');

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')->get('http://localhost/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Beranda')
            ->has('t.BillingBeranda')
            ->where('billing.subscriptionsUrl', 'http://localhost/langganan')
            ->where('billing.paymentsUrl', 'http://localhost/pembayaran')
            ->where('billing.statuses', [
                ['status' => 'trial', 'label' => 'Masa coba', 'count' => 1, 'url' => 'http://localhost/langganan?filter[status]=trial'],
                ['status' => 'active', 'label' => 'Aktif', 'count' => 1, 'url' => 'http://localhost/langganan?filter[status]=active'],
                ['status' => 'grace', 'label' => 'Masa tenggang', 'count' => 1, 'url' => 'http://localhost/langganan?filter[status]=grace'],
                ['status' => 'read_only', 'label' => 'Hanya-baca', 'count' => 0, 'url' => 'http://localhost/langganan?filter[status]=read_only'],
                ['status' => 'suspended', 'label' => 'Dihentikan', 'count' => 0, 'url' => 'http://localhost/langganan?filter[status]=suspended'],
            ])
            ->where('billing.held', 1)
            ->where('billing.ending.days', PlatformDashboard::ENDING_DAYS)
            ->where('billing.ending.total', 2)
            ->where('billing.ending.items', [
                ['id' => $subA->id, 'school' => $a->name, 'plan' => $subA->plan?->name, 'endsOn' => '2027-03-25', 'status' => 'active', 'statusLabel' => 'Aktif', 'url' => 'http://localhost/langganan/a'],
                ['id' => $subB->id, 'school' => $b->name, 'plan' => null, 'endsOn' => '2027-04-03', 'status' => 'trial', 'statusLabel' => 'Masa coba', 'url' => 'http://localhost/langganan/b'],
            ])
            ->where('billing.pending.total', 2)
            ->where('billing.pending.url', 'http://localhost/pembayaran?filter[status]=pending')
            ->where('billing.pending.items.0.id', $older->id)
            ->where('billing.pending.items.0.school', $a->name)
            ->where('billing.pending.items.0.amount', '1200000.00')
            ->where('billing.pending.items.0.submittedAt', $older->created_at?->toIso8601String())
            ->where('billing.pending.items.0.url', 'http://localhost/pembayaran/'.$older->id)
            ->where('billing.pending.items.1.id', $newer->id)
            ->where('billing.confirmedThisMonth', ['amount' => '1500000.50', 'month' => '2027-03'])
            ->where('billing', function (mixed $billing) use ($a, $b, $c): bool {
                $json = (string) json_encode($billing);

                // Central paths on the current host only: no school host, no school account.
                foreach ([$a, $b, $c] as $school) {
                    foreach ($school->domains()->pluck('host') as $host) {
                        if (str_contains($json, (string) $host)) {
                            return false;
                        }
                    }
                }

                return ! str_contains($json, 'email') && ! str_contains($json, 'submitted_by');
            })
            ->etc());
});

it('limits the waiting payments and shows zeros without subscriptions', function (): void {
    $this->actingAs($admin = PlatformUser::factory()->twoFactor()->create(), 'platform')->get('http://localhost/')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('billing.statuses.0.count', 0)
            ->where('billing.held', 0)
            ->where('billing.ending', ['days' => PlatformDashboard::ENDING_DAYS, 'total' => 0, 'items' => []])
            ->where('billing.pending.total', 0)
            ->where('billing.pending.items', [])
            ->where('billing.confirmedThisMonth.amount', '0.00')
            ->etc());

    $a = school('a', makeCurrent: false);
    School::forgetCurrent();
    $subscription = resolve(SubscriptionChanges::class)
        ->start($a, null, SubscriptionStatus::Trial, CarbonImmutable::today(), CarbonImmutable::today()->addDays(30));

    foreach (range(1, PlatformDashboard::BILLING_ITEMS + 2) as $index) {
        r9Payment($subscription, PaymentStatus::Pending, '1000', now()->subMinutes(10 - $index)->toDateTimeString());
    }

    $this->actingAs($admin, 'platform')->get('http://localhost/')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('billing.pending.items', PlatformDashboard::BILLING_ITEMS)
            ->where('billing.pending.total', PlatformDashboard::BILLING_ITEMS + 2)
            ->etc());
});

it('keeps the billing overview off the front page and off a school host', function (): void {
    school('a', makeCurrent: false);

    $this->get('http://localhost/')
        ->assertInertia(fn (Assert $page): Assert => $page->missing('billing')->missing('t.BillingBeranda')->etc());

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->missing('billing')->missing('t.BillingBeranda')->etc());
});
// R9 billing overview end
