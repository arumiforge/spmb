<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Payments\PaymentDecisions;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Carbon\CarbonImmutable;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Central\Billing\Payments\Support\PaymentFixtures;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\StaffAccounts;

/**
 * The "Pembayaran" pages (R9, D-233): every school's payments with filters, a payment with its proof, recording a
 * payment by hand, confirming and rejecting. Platform Admin only.
 */
beforeEach(function (): void {
    FakePdfDriver::bind();
    $this->travelTo(CarbonImmutable::parse('2027-03-20 10:00:00'));
    $this->b1Admin = PlatformUser::factory()->twoFactor()->create(['name' => 'Admin Satu']);
    $this->b1A = school('a', makeCurrent: false);
    $this->b1B = school('b', makeCurrent: false);
    School::forgetCurrent();
});

it('lists payments with the pending ones first and filters by status and school', function (): void {
    $subA = PaymentFixtures::subscription($this->b1A);
    $subB = PaymentFixtures::subscription($this->b1B, planCode: 'lengkap');
    $rejected = PaymentFixtures::pending($subA);
    resolve(PaymentDecisions::class)->reject($rejected, 'Buram');
    $pendingB = PaymentFixtures::pending($subB);

    $this->actingAs($this->b1Admin, 'platform')->get('http://localhost/pembayaran')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Pembayaran/Index')
            ->where('pendingCount', 1)
            ->has('payments.data', 2)
            ->where('payments.data.0.id', $pendingB->id)
            ->where('payments.data.0.status', 'pending')
            ->where('payments.data.1.id', $rejected->id)
            ->has('schools', 2));

    $this->actingAs($this->b1Admin, 'platform')->get('http://localhost/pembayaran?filter[status]=rejected')
        ->assertInertia(fn (Assert $page): Assert => $page->has('payments.data', 1)->where('payments.data.0.id', $rejected->id));
    $this->actingAs($this->b1Admin, 'platform')->get('http://localhost/pembayaran?filter[school]=b')
        ->assertInertia(fn (Assert $page): Assert => $page->has('payments.data', 1)->where('payments.data.0.school.slug', 'b'));
});

it('shows a payment with its proof, streamed from the school\'s private disk', function (): void {
    $payment = PaymentFixtures::pending(PaymentFixtures::subscription($this->b1A));
    $proof = $payment->proofs()->sole();

    $this->actingAs($this->b1Admin, 'platform')->get('http://localhost/pembayaran/'.$payment->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Pembayaran/Show')
            ->where('payment.id', $payment->id)
            ->where('payment.proofs.0.url', '/pembayaran/'.$payment->id.'/bukti/'.$proof->id)
            ->where('canDecide', true)
            ->where('extendsTo', '2028-03-31'));

    $inline = $this->actingAs($this->b1Admin, 'platform')->get('http://localhost/pembayaran/'.$payment->id.'/bukti/'.$proof->id);
    $inline->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($inline->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and(hash('sha256', (string) $inline->getContent()))->toBe($proof->sha256);

    $download = $this->actingAs($this->b1Admin, 'platform')->get('http://localhost/pembayaran/'.$payment->id.'/bukti/'.$proof->id.'?unduh=1');
    expect($download->headers->get('Content-Disposition'))->toStartWith('attachment');

    $other = PaymentFixtures::pending(PaymentFixtures::subscription($this->b1B, planCode: 'lengkap'));
    $this->actingAs($this->b1Admin, 'platform')->get('http://localhost/pembayaran/'.$other->id.'/bukti/'.$proof->id)->assertNotFound();
});

it('confirms a payment and extends the subscription', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1A);
    $payment = PaymentFixtures::pending($subscription);

    $this->actingAs($this->b1Admin, 'platform')->post('http://localhost/pembayaran/'.$payment->id.'/terima', ['reason' => ''])
        ->assertRedirect('/pembayaran/'.$payment->id);

    $fresh = $payment->fresh();
    expect($fresh?->status)->toBe(PaymentStatus::Confirmed)
        ->and($fresh?->decided_by_name)->toBe('Admin Satu')
        ->and($fresh?->receipt_number)->not->toBeNull()
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe('2028-03-31');

    $this->actingAs($this->b1Admin, 'platform')->post('http://localhost/pembayaran/'.$payment->id.'/tolak', ['reason' => 'Telat'])
        ->assertRedirect('/pembayaran/'.$payment->id);
    expect($payment->fresh()?->status)->toBe(PaymentStatus::Confirmed);
});

it('rejects a payment only with a reason and keeps the end date', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1A);
    $payment = PaymentFixtures::pending($subscription);

    $this->actingAs($this->b1Admin, 'platform')->post('http://localhost/pembayaran/'.$payment->id.'/tolak', ['reason' => ''])
        ->assertSessionHasErrors('reason');
    $this->actingAs($this->b1Admin, 'platform')->post('http://localhost/pembayaran/'.$payment->id.'/tolak', ['reason' => 'Nominal kurang'])
        ->assertRedirect('/pembayaran/'.$payment->id);

    expect($payment->fresh()?->status)->toBe(PaymentStatus::Rejected)
        ->and($payment->fresh()?->rejection_reason)->toBe('Nominal kurang')
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe('2027-03-31');
});

it('records a payment by hand, confirmed at once when asked', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1A);
    $data = ['school' => 'a', 'amount' => '1200000', 'paid_on' => '2027-03-19', 'method' => 'cash', 'reference' => '', 'note' => 'Tunai', 'confirm' => true, 'reason' => ''];

    $response = $this->actingAs($this->b1Admin, 'platform')->post('http://localhost/pembayaran', $data);
    $payment = Payment::query()->sole();

    $response->assertRedirect('/pembayaran/'.$payment->id);
    expect($payment->source)->toBe(PaymentSource::Platform)
        ->and($payment->status)->toBe(PaymentStatus::Confirmed)
        ->and($payment->receipt_number)->not->toBeNull()
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe('2028-03-31');

    $this->actingAs($this->b1Admin, 'platform')->post('http://localhost/pembayaran', [...$data, 'school' => 'tidak-ada'])
        ->assertSessionHasErrors('school');
});

it('keeps the success message in the session the request started with', function (): void {
    // Confirming reads the school's clock and writes its receipt with the school current; leaving the school must
    // give the request its own session back, or the message is saved in a store nobody reads (R9 flash bug).
    $payment = PaymentFixtures::pending(PaymentFixtures::subscription($this->b1A));

    $this->actingAs($this->b1Admin, 'platform')->post('http://localhost/pembayaran/'.$payment->id.'/terima', ['reason' => ''])
        ->assertRedirect('/pembayaran/'.$payment->id);

    $session = resolve('request')->session();
    $flash = $session->get(SessionKey::FLASH_DATA);

    expect(resolve('session')->driver())->toBe($session)
        ->and(resolve('session.store'))->toBe($session)
        ->and(is_array($flash) ? $flash['success'] ?? null : null)->toStartWith('Pembayaran diterima');
});

it('lets only a Platform Admin in', function (string $method, string $path): void {
    $payment = PaymentFixtures::pending(PaymentFixtures::subscription($this->b1B));
    $path = str_replace(['{payment}', '{proof}'], [(string) $payment->id, (string) $payment->proofs()->sole()->id], $path);
    $data = ['school' => 'b', 'amount' => '1000', 'paid_on' => '2027-03-19', 'method' => 'cash', 'reason' => 'Izin'];

    $this->json($method, 'http://localhost'.$path, $data)->assertUnauthorized();

    $this->b1A->makeCurrent();
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path, $data)->assertUnauthorized();

    $allowed = $this->actingAs($this->b1Admin, 'platform')->call($method, 'http://localhost'.$path, $data);
    expect($allowed->status())->toBeIn([200, 302]);
})->with([
    ['GET', '/pembayaran'],
    ['POST', '/pembayaran'],
    ['GET', '/pembayaran/{payment}'],
    ['GET', '/pembayaran/{payment}/bukti/{proof}'],
    ['POST', '/pembayaran/{payment}/terima'],
    ['POST', '/pembayaran/{payment}/tolak'],
]);
