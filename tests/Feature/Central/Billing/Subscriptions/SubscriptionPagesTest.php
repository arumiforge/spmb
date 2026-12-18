<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The "Langganan" pages (R9, D-230): every school's subscription, its history and the manual actions, each with a
 * required reason, written through SubscriptionChanges. Platform Admin only.
 */
beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-01 10:00:00'));
    $this->actor = PlatformUser::factory()->twoFactor()->create(['name' => 'Admin Satu']);
});

function a1SubPlan(string $code = 'dasar', bool $retired = false): Plan
{
    return Plan::query()->create([
        'code' => $code,
        'name' => 'Paket '.ucfirst($code),
        'price' => '1200000',
        'period' => PlanPeriod::Yearly,
        'active' => ! $retired,
        'retired_at' => $retired ? now() : null,
    ]);
}

function a1SubStart(School $school, SubscriptionStatus $status = SubscriptionStatus::Active, ?Plan $plan = null): Subscription
{
    $today = CarbonImmutable::parse('2027-02-01');

    return resolve(SubscriptionChanges::class)->start($school, $plan ?? a1SubPlan(), $status, $today, $today->addYear()->subDay(), 'Awal');
}

function a1SubLast(Subscription $subscription): SubscriptionEvent
{
    return SubscriptionEvent::query()->where('subscription_id', $subscription->id)->latest()->orderByDesc('id')->firstOrFail();
}

it('lists every school, with or without a subscription, and filters by status', function (): void {
    $a = school('a', makeCurrent: false);
    school('b', makeCurrent: false);
    a1SubStart($a, SubscriptionStatus::Trial);

    $this->actingAs($this->actor, 'platform')->get('http://localhost/langganan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Langganan/Index')
            ->has('schools.data', 2)
            ->where('schools.data.0.slug', 'a')
            ->where('schools.data.0.subscription.status', 'trial')
            ->where('schools.data.0.subscription.held', false)
            ->where('schools.data.1.subscription', null));

    $this->actingAs($this->actor, 'platform')->get('http://localhost/langganan?filter[status]=trial')
        ->assertInertia(fn (Assert $page): Assert => $page->has('schools.data', 1)->where('schools.data.0.slug', 'a'));

    $this->actingAs($this->actor, 'platform')->get('http://localhost/langganan?filter[status]=none')
        ->assertInertia(fn (Assert $page): Assert => $page->has('schools.data', 1)->where('schools.data.0.slug', 'b'));
});

it('shows one school with its full history', function (): void {
    $school = school('a', makeCurrent: false);
    a1SubStart($school);

    $this->actingAs($this->actor, 'platform')->get('http://localhost/langganan/a')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Langganan/Show')
            ->where('subscription.status', 'active')
            ->where('subscription.endsOn', '2028-01-31')
            ->where('today', '2027-02-01')
            ->has('events', 1)
            ->where('events.0.type', 'started')
            ->where('events.0.reason', 'Awal')
            ->where('abilities.start', false)
            ->where('abilities.suspend', true)
            ->where('abilities.archive', false));
});

it('starts a subscription with a reason, the admin as actor and the plan on the school', function (): void {
    $school = school('a', makeCurrent: false);
    $plan = a1SubPlan();

    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/mulai', [
        'plan_id' => $plan->id,
        'status' => 'trial',
        'starts_on' => '2027-02-01',
        'ends_on' => '2027-03-02',
        'reason' => 'Uji coba sebulan',
    ])->assertRedirect('/langganan/a');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Langganan Sekolah A sudah dimulai.');

    $subscription = Subscription::query()->where('school_id', $school->id)->sole();
    $event = a1SubLast($subscription);
    expect($subscription->status)->toBe(SubscriptionStatus::Trial)
        ->and($event->type)->toBe(SubscriptionEventType::Started)
        ->and($event->reason)->toBe('Uji coba sebulan')
        ->and($event->actor_name)->toBe('Admin Satu')
        ->and($school->fresh()?->plan_id)->toBe($plan->id)
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Active);

    $again = $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/mulai', [
        'plan_id' => $plan->id, 'status' => 'active', 'starts_on' => '2027-02-01', 'ends_on' => '2028-01-31', 'reason' => 'Lagi',
    ]);
    expect(StaffAccounts::flash($again)['error'] ?? null)->toBe('Sekolah ini sudah punya langganan.')
        ->and(SubscriptionEvent::query()->where('subscription_id', $subscription->id)->count())->toBe(1);
});

it('checks the start form and refuses a retired plan or a school still being set up', function (): void {
    $school = school('a', makeCurrent: false);
    $retired = a1SubPlan('lama', retired: true);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/mulai', [
        'plan_id' => $retired->id, 'status' => 'grace', 'starts_on' => '2027-02-01', 'ends_on' => '2027-01-01', 'reason' => '',
    ])->assertSessionHasErrors([
        'plan_id' => 'Pilih paket dari daftar. Paket yang dipensiunkan tidak bisa dipilih.',
        'status' => 'Pilih masa coba atau aktif.',
        'ends_on' => 'Tanggal berlaku sampai tidak boleh sebelum tanggal mulai.',
        'reason' => 'Tulis alasannya.',
    ]);

    $school->forceFill(['status' => SchoolStatus::Provisioning])->save();
    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/mulai', [
        'plan_id' => a1SubPlan()->id, 'status' => 'active', 'starts_on' => '2027-02-01', 'ends_on' => '2028-01-31', 'reason' => 'Mulai',
    ]);
    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Langganan bisa dimulai setelah penyiapan sekolah selesai.')
        ->and(Subscription::query()->count())->toBe(0);
});

it('extends to a later date and reactivates a suspended school', function (): void {
    $school = school('a', makeCurrent: false);
    $subscription = a1SubStart($school);
    resolve(SubscriptionChanges::class)->transition($subscription, SubscriptionStatus::Suspended, 'Belum bayar', CarbonImmutable::parse('2027-02-01'));
    expect($school->fresh()?->status)->toBe(SchoolStatus::Suspended);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/perpanjang', ['to' => '2028-01-31', 'reason' => 'Terlalu awal'])
        ->assertSessionHasErrors(['to' => 'Tanggal baru harus sesudah batas masa berlaku sekarang.']);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/perpanjang', ['to' => '2029-01-31', 'reason' => 'Sudah bayar dua tahun'])
        ->assertRedirect('/langganan/a');

    $subscription->refresh();
    $events = SubscriptionEvent::query()->where('subscription_id', $subscription->id)->where('type', SubscriptionEventType::Extended)->get();
    expect($subscription->ends_on->toDateString())->toBe('2029-01-31')
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($events)->toHaveCount(1)
        ->and($events->first()?->reason)->toBe('Sudah bayar dua tahun')
        ->and($events->first()?->actor_name)->toBe('Admin Satu')
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Active);
});

it('changes the plan, refusing the same or a retired plan', function (): void {
    $school = school('a', makeCurrent: false);
    $subscription = a1SubStart($school);
    $other = a1SubPlan('lengkap');
    $retired = a1SubPlan('lama', retired: true);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/ganti-paket', ['plan_id' => $subscription->plan_id, 'reason' => 'Sama'])
        ->assertSessionHasErrors(['plan_id' => 'Pilih paket yang berbeda dari paket sekarang.']);
    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/ganti-paket', ['plan_id' => $retired->id, 'reason' => 'Lama'])
        ->assertSessionHasErrors(['plan_id' => 'Pilih paket dari daftar. Paket yang dipensiunkan tidak bisa dipilih.']);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/ganti-paket', ['plan_id' => $other->id, 'reason' => 'Naik paket'])
        ->assertRedirect('/langganan/a');

    $event = a1SubLast($subscription);
    expect($subscription->fresh()?->plan_id)->toBe($other->id)
        ->and($school->fresh()?->plan_id)->toBe($other->id)
        ->and($event->type)->toBe(SubscriptionEventType::PlanChanged)
        ->and($event->to_plan_id)->toBe($other->id)
        ->and($event->reason)->toBe('Naik paket')
        ->and($event->actor_name)->toBe('Admin Satu');
});

it('suspends, activates and archives with a reason, the school status following', function (): void {
    $school = school('a', makeCurrent: false);
    $subscription = a1SubStart($school);

    $refused = $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/arsipkan', ['reason' => 'Berhenti']);
    expect(StaffAccounts::flash($refused)['error'] ?? null)->toBe('Tindakan ini tidak bisa dilakukan untuk status langganan sekarang.')
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Active);

    foreach ([
        ['hentikan', 'Tidak dibayar', SubscriptionStatus::Suspended, SchoolStatus::Suspended],
        ['aktifkan', 'Sudah dibayar', SubscriptionStatus::Active, SchoolStatus::Active],
        ['hentikan', 'Berhenti', SubscriptionStatus::Suspended, SchoolStatus::Suspended],
        ['arsipkan', 'Tutup', SubscriptionStatus::Archived, SchoolStatus::Archived],
    ] as [$path, $reason, $status, $schoolStatus]) {
        $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/'.$path, ['reason' => $reason])
            ->assertRedirect('/langganan/a');

        $event = a1SubLast($subscription);
        expect($subscription->fresh()?->status)->toBe($status)
            ->and($school->fresh()?->status)->toBe($schoolStatus)
            ->and($event->type)->toBe(SubscriptionEventType::StatusChanged)
            ->and($event->to_status)->toBe($status)
            ->and($event->reason)->toBe($reason)
            ->and($event->actor_name)->toBe('Admin Satu');
    }

    $suspend = $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/hentikan', ['reason' => 'Lagi']);
    expect(StaffAccounts::flash($suspend)['error'] ?? null)->toBe('Tindakan ini tidak bisa dilakukan untuk status langganan sekarang.');
});

it('requires a reason of at most 500 characters and a subscription for each action', function (): void {
    $school = school('a', makeCurrent: false);

    $none = $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/hentikan', ['reason' => 'Tanpa langganan']);
    expect(StaffAccounts::flash($none)['error'] ?? null)->toBe('Sekolah ini belum punya langganan. Mulai langganan dulu.');

    a1SubStart($school);
    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/hentikan', ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Tulis alasannya.']);
    $this->actingAs($this->actor, 'platform')->post('http://localhost/langganan/a/hentikan', ['reason' => str_repeat('a', 501)])
        ->assertSessionHasErrors(['reason' => 'Alasan paling panjang 500 huruf.']);
    expect($school->fresh()?->status)->toBe(SchoolStatus::Active);
});

it('lets only a Platform Admin in', function (string $method, string $path): void {
    $school = school('b', makeCurrent: false);
    a1SubStart($school);
    $data = ['reason' => 'Izin', 'to' => '2029-01-31', 'plan_id' => a1SubPlan('lengkap')->id, 'status' => 'active', 'starts_on' => '2027-02-01', 'ends_on' => '2028-01-31'];

    $this->json($method, 'http://localhost'.$path, $data)->assertUnauthorized();

    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path, $data)->assertUnauthorized();

    $allowed = $this->actingAs($this->actor, 'platform')->call($method, 'http://localhost'.$path, $data);
    expect($allowed->status())->toBeIn([200, 302]);
})->with([
    ['GET', '/langganan'],
    ['GET', '/langganan/b'],
    ['POST', '/langganan/b/mulai'],
    ['POST', '/langganan/b/perpanjang'],
    ['POST', '/langganan/b/ganti-paket'],
    ['POST', '/langganan/b/hentikan'],
    ['POST', '/langganan/b/aktifkan'],
    ['POST', '/langganan/b/arsipkan'],
]);
