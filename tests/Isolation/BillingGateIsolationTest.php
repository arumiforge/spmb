<?php

declare(strict_types=1);

use App\Central\Billing\Access\SchoolAccess;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

/**
 * The subscription gate (D-232) acts per school and per request: one school's status never reaches another school
 * or the next request of the same worker, and central hosts are never gated.
 */
beforeEach(function (): void {
    Route::middleware(['web', 'school'])->group(static function (): void {
        Route::get('/_test/a3iso/baca', static fn (): JsonResponse => response()->json([
            'school' => School::current()?->slug,
            'state' => SchoolAccess::state()?->value,
            'registrations' => SchoolAccess::mayAcceptRegistrations(),
        ]))->name('a3iso.baca');
        Route::post('/_test/a3iso/simpan', static fn (): JsonResponse => response()->json(['saved' => true]))->name('a3iso.simpan');
    });
    Route::middleware('web')->group(static function (): void {
        Route::get('/_test/a3iso/pusat', static fn (): JsonResponse => response()->json(['central' => ! School::current() instanceof School]))->name('a3iso.pusat');
    });
    Route::getRoutes()->refreshNameLookups();
});

$a3IsoSubscribe = static function (string $key, SubscriptionStatus $status): Subscription {
    $changes = resolve(SubscriptionChanges::class);
    $subscription = $changes->start(school($key, makeCurrent: false), null, SubscriptionStatus::Active, CarbonImmutable::parse('2026-02-01'), CarbonImmutable::parse('2027-01-31'));

    if ($status !== SubscriptionStatus::Active) {
        $changes->transition($subscription, $status, 'Uji isolasi', CarbonImmutable::parse('2027-02-01'));
    }

    School::forgetCurrent();

    return $subscription;
};

it('stops a suspended school without touching another school in the same process', function () use ($a3IsoSubscribe): void {
    $a3IsoSubscribe('a', SubscriptionStatus::Suspended);
    school('b', makeCurrent: false);
    School::forgetCurrent();

    foreach (['a', 'b', 'a', 'b'] as $key) {
        $response = $this->get('http://'.$key.'.test/_test/a3iso/baca');

        if ($key === 'a') {
            $response->assertStatus(503)->assertDontSee('"school"', false);
        } else {
            $response->assertOk()->assertExactJson(['school' => 'b', 'state' => null, 'registrations' => true]);
            $this->postJson('http://b.test/_test/a3iso/simpan')->assertOk();
        }

        expect(School::current())->toBeNull();
    }
});

it('keeps no subscription state between requests of one worker', function () use ($a3IsoSubscribe): void {
    $subscription = $a3IsoSubscribe('a', SubscriptionStatus::Grace);
    $a3IsoSubscribe('b', SubscriptionStatus::ReadOnly);

    $this->get('http://a.test/_test/a3iso/baca')->assertOk()->assertJson(['state' => 'grace', 'registrations' => true]);
    $this->get('http://b.test/_test/a3iso/baca')->assertOk()->assertJson(['school' => 'b', 'state' => 'read_only', 'registrations' => false]);
    $this->postJson('http://b.test/_test/a3iso/simpan')->assertForbidden();

    // A change between two requests is seen by the next one: nothing was cached outside the request.
    resolve(SubscriptionChanges::class)->transition($subscription, SubscriptionStatus::ReadOnly, 'Uji isolasi', CarbonImmutable::parse('2027-02-20'));
    School::forgetCurrent();

    $this->get('http://a.test/_test/a3iso/baca')->assertOk()->assertJson(['state' => 'read_only', 'registrations' => false]);
    $this->postJson('http://a.test/_test/a3iso/simpan')->assertForbidden();

    // Outside a request nothing is cached either.
    school('a');
    expect(SchoolAccess::state())->toBe(SubscriptionStatus::ReadOnly);
    School::forgetCurrent();
    expect(SchoolAccess::state())->toBeNull();
});

it('never gates a central host', function () use ($a3IsoSubscribe): void {
    $a3IsoSubscribe('a', SubscriptionStatus::Suspended);

    $this->get('http://localhost/_test/a3iso/pusat')->assertOk()->assertExactJson(['central' => true]);
    $this->get('http://localhost/_test/a3iso/baca')->assertNotFound();
});
