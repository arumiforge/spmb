<?php

declare(strict_types=1);

namespace App\Central\Billing\School\Http;

use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Payments\PaymentDecisions;
use App\Central\Billing\Payments\PaymentInput;
use App\Central\Billing\Payments\PaymentRefused;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The school's "Langganan" page (D-233) for its Super Admin: the current plan and last day, the open invoice (made
 * on demand with "Buat tagihan", or when a payment is sent), the invoice and payment lists, and the proof upload.
 * Data is central and always limited to the current school.
 */
final readonly class LanggananController
{
    public function __construct(
        private LanggananPresenter $presenter,
        private BillingDocuments $documents,
        private PaymentDecisions $payments,
        private BillingClock $clock,
    ) {}

    public function show(): Response
    {
        return Inertia::render('Langganan/Index', [
            ...$this->presenter->page($this->school()),
            'title' => LanggananCopy::get('title'),
            'description' => LanggananCopy::get('page.description'),
            'breadcrumbs' => [['label' => LanggananCopy::get('title')]],
        ]);
    }

    public function openInvoice(): RedirectResponse
    {
        $school = $this->school();
        $subscription = $this->payable($school);

        if (! $subscription instanceof Subscription) {
            return $this->back('error', 'page.refused.noSubscription');
        }

        $invoice = $this->documents->openInvoice($subscription, $this->clock->today($school));

        return $this->back('success', 'page.invoiceReady', ['number' => $invoice->number]);
    }

    public function storePayment(SubmitPaymentRequest $request): RedirectResponse
    {
        $school = $this->school();
        $subscription = $this->payable($school);

        if (! $subscription instanceof Subscription) {
            return $this->back('error', 'page.refused.noSubscription');
        }

        $file = $request->file('proof');
        assert($file instanceof UploadedFile);

        try {
            $this->payments->submit($subscription, new PaymentInput(
                PaymentMethod::from($request->string('method')->toString()),
                $request->amount(),
                CarbonImmutable::parse($request->string('paid_on')->toString()),
                $request->optional('reference'),
                $request->optional('note'),
            ), $file);
        } catch (PaymentRefused $refused) {
            return $this->back('error', 'page.refused.'.$refused->reason);
        }

        return $this->back('success', 'page.sent');
    }

    private function school(): School
    {
        $school = School::current();
        abort_unless($school instanceof School, 404);

        return $school;
    }

    private function payable(School $school): ?Subscription
    {
        $subscription = Subscription::query()->where('school_id', $school->id)->first();

        return $subscription instanceof Subscription && $subscription->status !== SubscriptionStatus::Archived && $subscription->plan_id !== null
            ? $subscription
            : null;
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    private function back(string $type, string $key, array $replace = []): RedirectResponse
    {
        Inertia::flash($type, LanggananCopy::get($key, $replace));

        return to_route('langganan');
    }
}
