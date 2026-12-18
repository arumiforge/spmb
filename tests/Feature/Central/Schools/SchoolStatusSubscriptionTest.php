<?php

declare(strict_types=1);

use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\PlatformUser;
use App\Enums\SchoolStatus;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * R9 (D-230): once a school has a subscription, the school page's status buttons go through SubscriptionChanges, so
 * each change needs a reason and lands in the subscription history; the school status follows the subscription.
 */
beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-01 10:00:00'));
    $this->actor = PlatformUser::factory()->twoFactor()->create(['name' => 'Admin Dua']);
});

function a1StatusSubscription(): Subscription
{
    $school = school('a', makeCurrent: false);
    $plan = Plan::query()->create(['code' => 'dasar', 'name' => 'Paket Dasar', 'price' => '1000000', 'period' => PlanPeriod::Yearly, 'active' => true]);
    $today = CarbonImmutable::parse('2027-02-01');

    return resolve(SubscriptionChanges::class)->start($school, $plan, SubscriptionStatus::Active, $today, $today->addYear(), 'Awal');
}

it('asks for a reason and writes the change to the subscription history', function (): void {
    $subscription = a1StatusSubscription();
    $school = $subscription->school()->firstOrFail();

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah/a')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('subscription.status', 'active')
            ->where('subscription.reasonRequired', true)
            ->where('subscription.path', '/langganan/a')
            ->where('abilities.suspend', true)
            ->where('abilities.archive', false));

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/tangguhkan', ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Tulis alasannya.']);
    expect($school->fresh()?->status)->toBe(SchoolStatus::Active);

    $refused = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/arsipkan', ['reason' => 'Tutup']);
    expect(StaffAccounts::flash($refused)['error'] ?? null)->toBe('Status sekolah ini tidak bisa diubah ke sana sekarang.')
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Active);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/tangguhkan', ['reason' => 'Belum bayar'])
        ->assertRedirect('/sekolah/a');

    $event = SubscriptionEvent::query()->where('subscription_id', $subscription->id)
        ->where('type', SubscriptionEventType::StatusChanged)->sole();
    expect($subscription->fresh()?->status)->toBe(SubscriptionStatus::Suspended)
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Suspended)
        ->and($event->reason)->toBe('Belum bayar')
        ->and($event->actor_name)->toBe('Admin Dua');

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/arsipkan', ['reason' => 'Berhenti'])
        ->assertRedirect('/sekolah/a');
    expect($subscription->fresh()?->status)->toBe(SubscriptionStatus::Archived)
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Archived);
});
