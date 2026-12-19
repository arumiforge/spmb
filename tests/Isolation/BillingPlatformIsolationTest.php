<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Tests\Support\StaffAccounts;

/**
 * R9 billing (D-230), "Paket" and "Langganan" (`/paket`, `/langganan` @central): none of the routes is served on a
 * school's host (`GET /langganan` there is the school's own page, D-233, covered by BillingPaymentIsolationTest), a
 * school's staff session never reaches them, nothing changes when refused, and the pages show
 * central rows only (no school accounts or children's data).
 */
dataset('a1 billing platform routes', [
    'plans list' => ['get', '/paket'],
    'plan form' => ['get', '/paket/baru'],
    'plan store' => ['post', '/paket'],
    'plan edit' => ['get', '/paket/{plan}/ubah'],
    'plan update' => ['put', '/paket/{plan}'],
    'plan retire' => ['post', '/paket/{plan}/pensiunkan'],
    'plan restore' => ['post', '/paket/{plan}/pakai-lagi'],
    'subscription' => ['get', '/langganan/b'],
    'start' => ['post', '/langganan/b/mulai'],
    'extend' => ['post', '/langganan/b/perpanjang'],
    'change plan' => ['post', '/langganan/b/ganti-paket'],
    'suspend' => ['post', '/langganan/b/hentikan'],
    'activate' => ['post', '/langganan/b/aktifkan'],
    'archive' => ['post', '/langganan/b/arsipkan'],
]);

function a1IsolationPlan(string $code): Plan
{
    return Plan::query()->create(['code' => $code, 'name' => 'Paket '.$code, 'price' => '1000000', 'period' => PlanPeriod::Yearly, 'active' => true]);
}

it('is not served on a school host, for a Platform Admin or a school\'s staff', function (string $method, string $path): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-01 10:00:00'));
    $actor = PlatformUser::factory()->twoFactor()->create();
    $plan = a1IsolationPlan('dasar');
    $other = a1IsolationPlan('lengkap');
    $path = str_replace('{plan}', $plan->id, $path);
    $data = [
        'code' => 'baru', 'name' => 'Paket Baru', 'price' => 5, 'period' => 'yearly', 'reason' => 'Uji',
        'plan_id' => $other->id, 'to' => '2029-01-31', 'status' => 'active', 'starts_on' => '2027-02-01', 'ends_on' => '2028-01-31',
    ];

    $b = school('b', makeCurrent: false);
    $subscription = resolve(SubscriptionChanges::class)->start($b, $plan, SubscriptionStatus::Active, CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2028-01-31'), 'Awal');
    // The staff session first: once a Platform Admin is signed in, the test client keeps that guard's user.
    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->json($method, 'http://a.test'.$path, $data)->assertNotFound();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path, $data)->assertUnauthorized();

    foreach (['a', 'b'] as $key) {
        $this->actingAs($actor, 'platform')->json($method, 'http://'.$key.'.test'.$path, $data)->assertNotFound();
    }

    $subscription->refresh();
    expect(Plan::query()->where('code', 'baru')->exists())->toBeFalse()
        ->and($plan->fresh()?->retired_at)->toBeNull()
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->plan_id)->toBe($plan->id)
        ->and($subscription->ends_on->toDateString())->toBe('2028-01-31')
        ->and(Subscription::query()->count())->toBe(1)
        ->and(SubscriptionEvent::query()->count())->toBe(1);
})->with('a1 billing platform routes');

it('shows central rows only, never a school\'s accounts', function (): void {
    school('a');
    StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['name' => 'Staf Sekolah A', 'email' => 'staf@a.test']);
    School::forgetCurrent();

    $this->withoutVite();
    $actor = PlatformUser::factory()->twoFactor()->create();

    foreach (['/paket', '/langganan', '/langganan?q=staf', '/langganan/a'] as $path) {
        $this->actingAs($actor, 'platform')->get('http://localhost'.$path)
            ->assertOk()
            ->assertDontSee('Staf Sekolah A')
            ->assertDontSee('staf@a.test');
    }

    expect(School::current())->toBeNull();
});
