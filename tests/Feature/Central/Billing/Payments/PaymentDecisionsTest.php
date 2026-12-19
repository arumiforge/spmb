<?php

declare(strict_types=1);

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Payments\PaymentConfirmed;
use App\Central\Billing\Payments\PaymentDecisions;
use App\Central\Billing\Payments\PaymentRefused;
use App\Central\Billing\Payments\ProofStorage;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactionsManager as TestingTransactionsManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Central\Billing\Payments\Support\PaymentFixtures;
use Tests\Feature\Pdf\Support\FakePdfDriver;

/**
 * Payments and proofs (R9, D-233): one pending payment per subscription, confirm extends by the plan period and
 * issues the receipt in one central transaction, reject keeps the end date.
 */
beforeEach(function (): void {
    FakePdfDriver::bind();
    $this->travelTo(CarbonImmutable::parse('2027-03-20 10:00:00'));
    $this->b1School = school('a', makeCurrent: false);
    School::forgetCurrent();
});

it('stores a sent payment as pending with its proof on the school\'s private disk', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School);

    $payment = PaymentFixtures::pending($subscription);
    $proof = $payment->proofs()->sole();

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->source)->toBe(PaymentSource::School)
        ->and($payment->amount)->toBe('1200000.00')
        ->and($payment->invoice?->status)->toBe(InvoiceStatus::Unpaid)
        ->and($proof->path)->toMatch('#^'.ProofStorage::FOLDER.'/[0-9a-f-]{36}\.png$#')
        ->and($proof->mime_type)->toBe('image/png')
        ->and($proof->sha256)->toHaveLength(64)
        ->and($this->b1School->execute(fn (): bool => Storage::disk('school')->exists($proof->path)))->toBeTrue()
        ->and(resolve(ProofStorage::class)->read($proof))->not->toBeNull()
        ->and(School::current())->toBeNull();
});

it('refuses a second pending payment, from the school or the platform', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School);
    PaymentFixtures::pending($subscription);
    $decisions = resolve(PaymentDecisions::class);

    expect(fn (): Payment => PaymentFixtures::pending($subscription))->toThrow(PaymentRefused::class)
        ->and(fn () => $decisions->record($subscription, PaymentFixtures::input(), false))->toThrow(PaymentRefused::class)
        ->and(Payment::query()->count())->toBe(1)
        ->and($this->b1School->execute(fn (): array => Storage::disk('school')->allFiles(ProofStorage::FOLDER)))->toHaveCount(1);
});

it('confirms a payment before the end date: extends by the plan period and issues the receipt', function (): void {
    Event::fake([PaymentConfirmed::class]);
    // TestCase wraps the test in a central transaction; this manager treats it as "no transaction", so events
    // that wait for the commit fire when the confirm transaction commits.
    $transactions = new TestingTransactionsManager(['central']);
    $transactions->begin('central', 1);
    DB::connection('central')->setTransactionManager($transactions);
    app()->instance('db.transactions', $transactions);
    $subscription = PaymentFixtures::subscription($this->b1School);
    $payment = PaymentFixtures::pending($subscription);

    $confirmed = resolve(PaymentDecisions::class)->confirm($payment, 'Sudah masuk rekening');

    expect($confirmed->status)->toBe(PaymentStatus::Confirmed)
        ->and($confirmed->extended_from?->toDateString())->toBe('2027-03-31')
        ->and($confirmed->extended_to?->toDateString())->toBe('2028-03-31')
        ->and($confirmed->receipt_number)->not->toBeNull()
        ->and($confirmed->decided_by)->not->toBeNull()
        ->and($confirmed->decided_at)->not->toBeNull()
        ->and($confirmed->invoice?->fresh()?->status)->toBe(InvoiceStatus::Paid)
        ->and($confirmed->invoice?->fresh()?->paid_at)->not->toBeNull()
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe('2028-03-31')
        ->and(SubscriptionEvent::query()->where('subscription_id', $subscription->id)->latest('id')->value('reason'))->toBe('Sudah masuk rekening');
    Event::assertDispatched(fn (PaymentConfirmed $event): bool => $event->payment->is($payment));
});

it('confirms a payment after the subscription lapsed: the new period starts from today', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School, PlanPeriod::Monthly, '2027-01-31');
    $subscription->forceFill(['status' => SubscriptionStatus::ReadOnly])->saveQuietly();
    $payment = PaymentFixtures::pending($subscription);

    $confirmed = resolve(PaymentDecisions::class)->confirm($payment);
    $expected = PlanPeriod::Monthly->advance(CarbonImmutable::parse('2027-03-19'))->toDateString();

    expect($confirmed->extended_from?->toDateString())->toBe('2027-01-31')
        ->and($confirmed->extended_to?->toDateString())->toBe($expected)
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe($expected)
        ->and($subscription->fresh()?->status)->toBe(SubscriptionStatus::Active)
        ->and($confirmed->receipt_number)->not->toBeNull();
});

it('confirms a payment during the trial: the subscription becomes active from today', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School, status: SubscriptionStatus::Trial);
    $payment = PaymentFixtures::pending($subscription);

    resolve(PaymentDecisions::class)->confirm($payment, 'Bayar di masa coba');

    $fresh = $subscription->fresh();
    $change = SubscriptionEvent::query()->where('subscription_id', $subscription->id)
        ->where('type', SubscriptionEventType::StatusChanged)->sole();

    expect($fresh?->status)->toBe(SubscriptionStatus::Active)
        ->and($fresh?->ends_on->toDateString())->toBe('2028-03-31')
        ->and($fresh?->status_since->toDateString())->toBe(CarbonImmutable::today()->toDateString())
        ->and($change->reason)->toBe('Bayar di masa coba');
});

it('keeps a trial a trial when a Platform Admin extends it by hand', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School, status: SubscriptionStatus::Trial);

    resolve(SubscriptionChanges::class)->extend($subscription, CarbonImmutable::parse('2027-04-30'), 'Masa coba diperpanjang', CarbonImmutable::today());

    expect($subscription->fresh()?->status)->toBe(SubscriptionStatus::Trial)
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe('2027-04-30');
});

it('rejects a payment with its reason and keeps the end date', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School);
    $payment = PaymentFixtures::pending($subscription);

    $rejected = resolve(PaymentDecisions::class)->reject($payment, 'Bukti tidak terbaca');

    expect($rejected->status)->toBe(PaymentStatus::Rejected)
        ->and($rejected->rejection_reason)->toBe('Bukti tidak terbaca')
        ->and($rejected->receipt_number)->toBeNull()
        ->and($rejected->extended_to)->toBeNull()
        ->and($rejected->invoice?->fresh()?->status)->toBe(InvoiceStatus::Unpaid)
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe('2027-03-31')
        ->and(SubscriptionEvent::query()->where('subscription_id', $subscription->id)->where('type', SubscriptionEventType::Extended)->exists())->toBeFalse();

    PaymentFixtures::pending($subscription);
    expect(Payment::query()->count())->toBe(2);
});

it('decides a payment only once', function (): void {
    $payment = PaymentFixtures::pending(PaymentFixtures::subscription($this->b1School));
    $decisions = resolve(PaymentDecisions::class);
    $decisions->reject($payment, 'Salah nominal');

    expect(fn () => $decisions->confirm($payment->fresh() ?? $payment))->toThrow(PaymentRefused::class)
        ->and(fn () => $decisions->reject($payment->fresh() ?? $payment, 'Lagi'))->toThrow(PaymentRefused::class);
});

it('records a payment by hand for the platform, confirmed at once when asked', function (): void {
    $subscription = PaymentFixtures::subscription($this->b1School);

    $payment = resolve(PaymentDecisions::class)->record($subscription, PaymentFixtures::input(), true, 'Tunai di kantor');

    expect($payment->source)->toBe(PaymentSource::Platform)
        ->and($payment->status)->toBe(PaymentStatus::Confirmed)
        ->and($payment->receipt_number)->not->toBeNull()
        ->and($payment->proofs()->count())->toBe(0)
        ->and($subscription->fresh()?->ends_on->toDateString())->toBe('2028-03-31');
});
