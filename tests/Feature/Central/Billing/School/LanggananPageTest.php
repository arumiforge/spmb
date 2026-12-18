<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Payments\PaymentDecisions;
use App\Central\Billing\Payments\ProofStorage;
use App\Central\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Central\Billing\Payments\Support\PaymentFixtures;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\StaffAccounts;

/**
 * The school's "Langganan" page (R9, D-233): the Super Admin sees the plan, the invoices and the payments, asks for
 * an invoice and sends a payment with its proof. One pending payment at a time.
 */
beforeEach(function (): void {
    FakePdfDriver::bind();
    $this->travelTo(CarbonImmutable::parse('2027-03-20 10:00:00'));
    $this->b1School = school('a');
    $this->b1Owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();
});

$b1Send = static fn (array $overrides = []): array => [
    'amount' => '1200000',
    'paid_on' => '2027-03-19',
    'method' => 'transfer',
    'reference' => 'TRF-01',
    'note' => '',
    'proof' => PaymentFixtures::png(),
    ...$overrides,
];

it('shows the plan, the invoices and the payments to the Super Admin', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School);
    $rejected = PaymentFixtures::pending($subscription);
    resolve(PaymentDecisions::class)->reject($rejected, 'Bukti buram');

    $this->actingAs($this->b1Owner, 'web')->get('http://a.test/langganan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Langganan/Index')
            ->where('subscription.status', 'active')
            ->where('subscription.endsOn', '2027-03-31')
            ->where('openInvoice.status', 'unpaid')
            ->has('invoices', 1)
            ->has('payments', 1)
            ->where('payments.0.status', 'rejected')
            ->where('payments.0.rejectionReason', 'Bukti buram')
            ->where('hasPending', false)
            ->where('canPay', true)
            ->where('form.proofTypes', array_keys(ProofStorage::TYPES))
            ->where('today', '2027-03-20'));
});

it('shows a friendly empty page when the school has no subscription', function (): void {
    $this->actingAs($this->b1Owner, 'web')->get('http://a.test/langganan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('subscription', null)->where('canPay', false)->where('canOpenInvoice', false));

    $this->actingAs($this->b1Owner, 'web')->post('http://a.test/langganan/tagihan')->assertRedirect('/langganan');
    expect(Invoice::query()->count())->toBe(0);
});

it('makes the invoice on request, once', function (): void {
    PaymentFixtures::subscription($this->b1School);

    $this->actingAs($this->b1Owner, 'web')->post('http://a.test/langganan/tagihan')->assertRedirect('/langganan');
    $this->actingAs($this->b1Owner, 'web')->post('http://a.test/langganan/tagihan')->assertRedirect('/langganan');

    expect(Invoice::query()->where('school_id', $this->b1School->id)->count())->toBe(1);
});

it('takes a payment with an image or PDF proof and keeps the proof in the school\'s storage', function (string $kind) use ($b1Send): void {
    PaymentFixtures::subscription($this->b1School);
    $file = $kind === 'pdf' ? PaymentFixtures::pdf() : PaymentFixtures::png();

    $this->actingAs($this->b1Owner, 'web')->post('http://a.test/langganan/pembayaran', $b1Send(['proof' => $file]))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/langganan');

    $payment = Payment::query()->sole();
    $proof = $payment->proofs()->sole();
    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->amount)->toBe('1200000.00')
        ->and($payment->paid_on->toDateString())->toBe('2027-03-19')
        ->and($proof->mime_type)->toBe($kind === 'pdf' ? 'application/pdf' : 'image/png')
        ->and($proof->path)->toEndWith('.'.$kind)
        ->and($this->b1School->execute(fn (): bool => Storage::disk('school')->exists($proof->path)))->toBeTrue();
})->with(['png', 'pdf']);

it('refuses a proof that is too big or not an image or PDF', function (string $name, string $content, string $message) use ($b1Send): void {
    PaymentFixtures::subscription($this->b1School);

    $this->actingAs($this->b1Owner, 'web')->withHeader('Accept', 'application/json')
        ->post('http://a.test/langganan/pembayaran', $b1Send(['proof' => PaymentFixtures::file($name, $content)]))
        ->assertJsonValidationErrors(['proof' => $message]);

    expect(Payment::query()->count())->toBe(0)
        ->and($this->b1School->execute(fn (): array => Storage::disk('school')->allFiles(ProofStorage::FOLDER)))->toBe([]);
})->with([
    'too big' => ['bukti.pdf', "%PDF-1.4\n".str_repeat('0', 5121 * 1024), 'paling besar 5 MB'],
    'text named as an image' => ['bukti.jpg', 'bukan gambar, hanya teks biasa', 'foto (JPG, PNG, WebP) atau PDF'],
    'html named as a PDF' => ['bukti.pdf', '<html><body>bukan pdf</body></html>', 'foto (JPG, PNG, WebP) atau PDF'],
]);

it('refuses wrong amounts, dates and methods with plain messages', function () use ($b1Send): void {
    PaymentFixtures::subscription($this->b1School);

    $this->actingAs($this->b1Owner, 'web')->withHeader('Accept', 'application/json')
        ->post('http://a.test/langganan/pembayaran', $b1Send(['amount' => '0', 'paid_on' => '2027-03-21', 'method' => 'cek']))
        ->assertJsonValidationErrors(['amount', 'paid_on', 'method']);
    expect(Payment::query()->count())->toBe(0);
});

it('refuses a second payment while one is still waiting', function () use ($b1Send): void {
    PaymentFixtures::subscription($this->b1School);

    $this->actingAs($this->b1Owner, 'web')->post('http://a.test/langganan/pembayaran', $b1Send())->assertRedirect('/langganan');
    $this->actingAs($this->b1Owner, 'web')->post('http://a.test/langganan/pembayaran', $b1Send())->assertRedirect('/langganan');

    expect(Payment::query()->count())->toBe(1)
        ->and($this->b1School->execute(fn (): array => Storage::disk('school')->allFiles(ProofStorage::FOLDER)))->toHaveCount(1);
});

it('lets only the Super Admin in', function (string $method, string $path) use ($b1Send): void {
    PaymentFixtures::subscription($this->b1School);
    $this->b1School->makeCurrent();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $treasurer = StaffAccounts::make(SchoolRole::Bendahara);
    School::forgetCurrent();

    $this->call($method, 'http://a.test'.$path)->assertRedirect();
    $this->actingAs($admin, 'web')->call($method, 'http://a.test'.$path, $method === 'POST' ? $b1Send() : [])->assertForbidden();
    $this->actingAs($treasurer, 'web')->call($method, 'http://a.test'.$path, $method === 'POST' ? $b1Send() : [])->assertForbidden();

    $allowed = $this->actingAs($this->b1Owner, 'web')->call($method, 'http://a.test'.$path, $method === 'POST' ? $b1Send() : []);
    expect($allowed->status())->toBeIn([200, 302]);
})->with([
    ['GET', '/langganan'],
    ['POST', '/langganan/tagihan'],
    ['POST', '/langganan/pembayaran'],
]);
