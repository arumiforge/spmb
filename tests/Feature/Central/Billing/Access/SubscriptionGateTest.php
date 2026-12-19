<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Access\SchoolAccess;
use App\Central\Billing\Access\SubscriptionGate;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/*
 * The subscription gate on school hosts (D-232): one state per subscription status of the current school. Fake routes
 * stand in for module pages that do not exist yet; their names decide the allow-lists like real routes do.
 */

beforeEach(function (): void {
    Route::middleware(['web', 'school'])->group(static function (): void {
        Route::get('/_test/a3/baca', static fn (): JsonResponse => response()->json(['ok' => true]))->name('a3gate.baca');
        Route::post('/_test/a3/simpan', static fn (): JsonResponse => response()->json(['saved' => true]))->name('a3gate.simpan');
        Route::post('/_test/a3/bayar', static fn (): JsonResponse => response()->json(['paid' => true]))->name('langganan.a3gate');
        Route::get('/_test/a3/halaman', static fn (): Response => Inertia::render('Dasbor'))->name('a3gate.halaman');

        if (! Route::has('langganan')) {
            Route::get('/_test/a3/langganan', static fn (): JsonResponse => response()->json(['page' => 'langganan']))->name('langganan');
        }
    });
    Route::getRoutes()->refreshNameLookups();
});

/**
 * Puts test school `$key` on a subscription in `$status` (through SubscriptionChanges, the only writer).
 */
$a3Subscribe = static function (string $key, SubscriptionStatus $status): Subscription {
    $school = school($key, makeCurrent: false);
    $changes = resolve(SubscriptionChanges::class);
    $today = CarbonImmutable::parse('2027-02-01');
    $subscription = $changes->start($school, null, SubscriptionStatus::Active, $today->subYear(), CarbonImmutable::parse('2027-01-31'));

    if ($status !== SubscriptionStatus::Active) {
        $changes->transition($subscription, $status, 'Uji gerbang langganan', $today);
    }

    School::forgetCurrent();

    return $subscription;
};

dataset('a3 paid up', [
    'no subscription' => [null],
    'trial' => [SubscriptionStatus::Trial],
    'active' => [SubscriptionStatus::Active],
]);

it('lets everything through while the school is paid up', function (?SubscriptionStatus $status) use ($a3Subscribe): void {
    if ($status instanceof SubscriptionStatus) {
        $a3Subscribe('a', $status);
    }

    school('a');
    $user = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->get('http://a.test/_test/a3/baca')->assertOk();
    $this->postJson('http://a.test/_test/a3/simpan')->assertOk()->assertJson(['saved' => true]);
    $this->actingAs($user, 'web')->get('http://a.test/_test/a3/halaman')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->missing('subscriptionBanner'));
})->with('a3 paid up');

it('keeps everything open in grace and shows the banner to signed-in staff', function () use ($a3Subscribe): void {
    $a3Subscribe('a', SubscriptionStatus::Grace);
    school('a');
    $staff = StaffAccounts::make(SchoolRole::Panitia);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->postJson('http://a.test/_test/a3/simpan')->assertOk();

    $this->actingAs($staff, 'web')->get('http://a.test/_test/a3/halaman')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('subscriptionBanner.state', 'grace')
            ->where('subscriptionBanner.endsOn', '2027-01-31')
            ->where('subscriptionBanner.title', __('BillingSekolah.banner.grace.title'))
            ->where('subscriptionBanner.actionUrl', null));

    $this->actingAs($owner, 'web')->get('http://a.test/_test/a3/halaman')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('subscriptionBanner.state', 'grace')
            ->where('subscriptionBanner.actionUrl', route('langganan', absolute: false))
            ->where('subscriptionBanner.actionLabel', __('BillingSekolah.banner.action')));
});

it('lets a read-only school read and export but refuses changes', function () use ($a3Subscribe): void {
    $a3Subscribe('a', SubscriptionStatus::ReadOnly);
    school('a');
    $staff = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->get('http://a.test/_test/a3/baca')->assertOk();

    // public visitor: a plain 403 page, nothing saved
    $this->post('http://a.test/_test/a3/simpan')
        ->assertForbidden()
        ->assertSee(__('BillingSekolah.readOnly.publicTitle'))
        ->assertDontSee('saved');
    $this->postJson('http://a.test/_test/a3/simpan')->assertForbidden()->assertJson(['message' => __('BillingSekolah.readOnly.refused')]);

    // staff: back with a friendly message
    $response = $this->actingAs($staff, 'web')->from('http://a.test/_test/a3/halaman')->post('http://a.test/_test/a3/simpan');
    $response->assertRedirect('http://a.test/_test/a3/halaman');
    expect(StaffAccounts::flash($response))->toMatchArray(['error' => __('BillingSekolah.readOnly.refused')]);

    $this->actingAs($staff, 'web')->get('http://a.test/_test/a3/halaman')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('subscriptionBanner.state', 'read_only'));
});

it('still lets a read-only school sign in and pay', function () use ($a3Subscribe): void {
    $a3Subscribe('a', SubscriptionStatus::ReadOnly);

    // a wrong password is answered by the sign-in itself, not by the gate
    $this->post('http://a.test/masuk', ['email' => 'tidak-ada@contoh.test', 'password' => 'salah-sekali'])
        ->assertRedirect();

    $this->postJson('http://a.test/_test/a3/bayar')->assertOk()->assertJson(['paid' => true]);
});

it('stops a suspended school for the public and for staff, but not its sign-in or payment', function () use ($a3Subscribe): void {
    $a3Subscribe('a', SubscriptionStatus::Suspended);
    school('a');
    $staff = StaffAccounts::make(SchoolRole::Panitia);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->get('http://a.test/')
        ->assertStatus(503)
        ->assertSee(__('BillingSekolah.stopped.title'))
        ->assertDontSee(__('BillingSekolah.banner.action'));
    $this->get('http://a.test/_test/a3/baca')->assertStatus(503);

    $this->actingAs($staff, 'web')->get('http://a.test/_test/a3/halaman')
        ->assertStatus(503)
        ->assertSee(__('BillingSekolah.stopped.signOut'))
        ->assertDontSee(__('BillingSekolah.banner.action'));

    $this->actingAs($owner, 'web')->get('http://a.test/_test/a3/halaman')
        ->assertStatus(503)
        ->assertSee(__('BillingSekolah.banner.action'));

    $this->actingAs($staff, 'web')->get('http://a.test/_test/a3/halaman', ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location');

    resolve('auth')->forgetGuards();
    $this->get('http://a.test/masuk')->assertOk();
    $this->postJson('http://a.test/_test/a3/bayar')->assertOk();
});

it('shows an archived school as an unknown host', function () use ($a3Subscribe): void {
    $a3Subscribe('a', SubscriptionStatus::Suspended);
    $subscription = Subscription::query()->where('school_id', school('a', makeCurrent: false)->id)->firstOrFail();
    resolve(SubscriptionChanges::class)->transition($subscription, SubscriptionStatus::Archived, 'Uji arsip', CarbonImmutable::parse('2027-08-01'));
    School::forgetCurrent();

    $this->get('http://a.test/')->assertNotFound()->assertSee('Sekolah tidak ditemukan');
    $this->get('http://a.test/masuk')->assertNotFound();
});

it('stops a school without a subscription that was suspended or archived by hand', function (): void {
    $school = school('a', makeCurrent: false);
    expect(Subscription::query()->where('school_id', $school->id)->exists())->toBeFalse();

    $school->forceFill(['status' => SchoolStatus::Suspended])->save();
    School::forgetCurrent();
    $this->get('http://a.test/')->assertStatus(503);

    $school->forceFill(['status' => SchoolStatus::Archived])->save();
    School::forgetCurrent();
    $this->get('http://a.test/')->assertNotFound();
});

it('answers the SchoolAccess questions per state', function () use ($a3Subscribe): void {
    $school = school('a');
    expect(SchoolAccess::state())->toBeNull()
        ->and(SchoolAccess::mayAcceptRegistrations())->toBeTrue()
        ->and(SchoolAccess::showsBanner())->toBeFalse();

    $subscription = $a3Subscribe('a', SubscriptionStatus::Grace);
    $expected = [
        [SubscriptionStatus::Grace, true, false, false, true],
        [SubscriptionStatus::ReadOnly, false, true, false, true],
        [SubscriptionStatus::Suspended, false, false, true, true],
        [SubscriptionStatus::Archived, false, false, true, false],
    ];

    foreach ($expected as [$status, $registrations, $readOnly, $stopped, $banner]) {
        if ($subscription->status !== $status) {
            resolve(SubscriptionChanges::class)->transition($subscription, $status, 'Uji', CarbonImmutable::parse('2027-03-01'));
        }

        $school->makeCurrent();

        expect(SchoolAccess::state())->toBe($status)
            ->and(SchoolAccess::mayAcceptRegistrations())->toBe($registrations)
            ->and(SchoolAccess::isReadOnly())->toBe($readOnly)
            ->and(SchoolAccess::isStopped())->toBe($stopped)
            ->and(SchoolAccess::showsBanner())->toBe($banner);
    }

    School::forgetCurrent();
    expect(SchoolAccess::state())->toBeNull();
});

it('keeps the allow-lists as route-name patterns', function (): void {
    expect(SubscriptionGate::READ_ONLY_ALLOWED)->toContain('masuk', 'keluar', 'langganan', 'langganan.*', 'dukungan.*')
        ->and(SubscriptionGate::SUSPENDED_ALLOWED)->toContain('masuk', 'keluar', 'langganan', 'langganan.*')
        ->and(SubscriptionGate::SUSPENDED_ALLOWED)->not->toContain('profil.passkey.*');
});
