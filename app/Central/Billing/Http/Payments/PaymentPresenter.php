<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Payments;

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\PaymentProof;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Models\School;
use App\Platform\Plans\Models\Plan;
use Illuminate\Http\Request;

/**
 * Page props of the Platform "Pembayaran" pages (types in resources/js/pages/Platform/Pembayaran/types.ts). Central
 * rows only: payments, invoices, subscriptions and school names; never a school's own database.
 */
final readonly class PaymentPresenter
{
    public const array PER_PAGE = [25, 50, 100];

    public function __construct(private BillingClock $clock) {}

    /**
     * @return array<string, mixed>
     */
    public function index(Request $request): array
    {
        $statusFilter = PaymentStatus::tryFrom($request->string('filter.status')->toString());
        $schoolFilter = $request->string('filter.school')->toString();
        $school = $schoolFilter === '' ? null : School::query()->where('slug', $schoolFilter)->first();
        $perPage = in_array($request->integer('per_page'), self::PER_PAGE, true) ? $request->integer('per_page') : self::PER_PAGE[0];

        $query = Payment::query()->with(['school', 'invoice']);

        if ($statusFilter instanceof PaymentStatus) {
            $query->where('status', $statusFilter->value);
        }

        if ($schoolFilter !== '') {
            $query->where('school_id', $school?->id);
        }

        // Pending first, then the newest.
        $query->orderByRaw('case when status = ? then 0 else 1 end', [PaymentStatus::Pending->value])->latest()
            ->orderByDesc('id');
        $page = $query->paginate($perPage)->withQueryString();
        $filters = array_filter([
            'status' => $statusFilter?->value,
            'school' => $schoolFilter === '' ? null : $schoolFilter,
        ]);

        return [
            'payments' => [
                'data' => array_values(array_map($this->row(...), $page->items())),
                'meta' => [
                    'page' => $page->currentPage(),
                    'perPage' => $page->perPage(),
                    'total' => $page->total(),
                    'lastPage' => $page->lastPage(),
                    'sort' => '',
                    'q' => '',
                    'filters' => (object) $filters,
                    'sortable' => [],
                    'defaultSort' => '',
                    'perPageOptions' => self::PER_PAGE,
                    'defaultPerPage' => self::PER_PAGE[0],
                ],
            ],
            'statuses' => array_map(static fn (PaymentStatus $status): array => ['value' => $status->value, 'label' => $status->label()], PaymentStatus::cases()),
            'methods' => self::methods(),
            'schools' => $this->payableSchools(),
            'pendingCount' => Payment::query()->where('status', PaymentStatus::Pending)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Payment $payment): array
    {
        $subscription = $payment->subscription;
        $plan = $subscription->plan;
        $pending = $payment->status === PaymentStatus::Pending;
        $extendsTo = null;

        if ($pending && $plan instanceof Plan) {
            $today = $this->clock->today($payment->school);
            $base = $subscription->ends_on->lessThan($today) ? $today->subDay() : $subscription->ends_on;
            $extendsTo = $plan->period->advance($base)->toDateString();
        }

        return [
            'payment' => [
                ...$this->row($payment),
                'note' => $payment->note,
                'submittedBy' => $payment->submitted_by_name,
                'decidedBy' => $payment->decided_by_name,
                'decidedAt' => $payment->decided_at?->toIso8601String(),
                'rejectionReason' => $payment->rejection_reason,
                'receiptNumber' => $payment->receipt_number,
                'receiptUrl' => $payment->receipt_number === null ? null : '/pembayaran/'.$payment->id.'/kuitansi/pdf',
                'extendedFrom' => $payment->extended_from?->toDateString(),
                'extendedTo' => $payment->extended_to?->toDateString(),
                'proofs' => $payment->proofs->map(static fn (PaymentProof $proof): array => [
                    'id' => $proof->id,
                    'name' => $proof->original_name,
                    'mimeType' => $proof->mime_type,
                    'sizeBytes' => $proof->size_bytes,
                    'url' => '/pembayaran/'.$payment->id.'/bukti/'.$proof->id,
                ])->values()->all(),
            ],
            'invoice' => $payment->invoice instanceof Invoice ? [
                'id' => $payment->invoice->id,
                'number' => $payment->invoice->number,
                'plan' => $payment->invoice->plan_name,
                'amount' => $payment->invoice->amount,
                'periodStartsOn' => $payment->invoice->period_starts_on->toDateString(),
                'periodEndsOn' => $payment->invoice->period_ends_on->toDateString(),
                'status' => $payment->invoice->status->value,
                'statusLabel' => $payment->invoice->status->label(),
                'pdfUrl' => '/pembayaran/tagihan/'.$payment->invoice->id.'/pdf',
            ] : null,
            'schoolSubscription' => [
                'status' => $subscription->status->value,
                'statusLabel' => $subscription->status->label(),
                'plan' => $plan?->name,
                'endsOn' => $subscription->ends_on->toDateString(),
                'url' => '/langganan/'.$payment->school->slug,
            ],
            'extendsTo' => $extendsTo,
            'canDecide' => $pending && $plan instanceof Plan,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function methods(): array
    {
        return array_map(static fn (PaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PaymentMethod::cases());
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'school' => ['slug' => $payment->school->slug, 'name' => $payment->school->name],
            'invoiceNumber' => $payment->invoice?->number,
            'source' => $payment->source->value,
            'method' => $payment->method->value,
            'methodLabel' => $payment->method->label(),
            'amount' => $payment->amount,
            'paidOn' => $payment->paid_on->toDateString(),
            'reference' => $payment->reference,
            'status' => $payment->status->value,
            'statusLabel' => $payment->status->label(),
            'createdAt' => $payment->created_at?->toIso8601String(),
        ];
    }

    /**
     * Schools whose subscription can take a payment (not archived, with a plan): for the school filter and the
     * "record a payment" form, with the amount to prefill (open invoice, else the plan price).
     *
     * @return list<array<string, mixed>>
     */
    private function payableSchools(): array
    {
        $subscriptions = Subscription::query()
            ->with(['school', 'plan'])
            ->where('status', '!=', SubscriptionStatus::Archived->value)
            ->whereNotNull('plan_id')
            ->get();
        $open = Invoice::query()
            ->whereIn('subscription_id', $subscriptions->pluck('id'))
            ->where('status', InvoiceStatus::Unpaid)
            ->pluck('amount', 'subscription_id');
        $pending = Payment::query()
            ->whereIn('subscription_id', $subscriptions->pluck('id'))
            ->where('status', PaymentStatus::Pending)
            ->pluck('subscription_id')
            ->flip();

        return array_values($subscriptions
            ->sortBy(static fn (Subscription $subscription): string => mb_strtolower($subscription->school->name))
            ->map(static fn (Subscription $subscription): array => [
                'slug' => $subscription->school->slug,
                'name' => $subscription->school->name,
                'amount' => $open[$subscription->id] ?? $subscription->plan?->price,
                'hasPending' => $pending->has($subscription->id),
            ])
            ->all());
    }
}
