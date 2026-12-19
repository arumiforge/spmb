<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Payments;

use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Payments\PaymentDecisions;
use App\Central\Billing\Payments\PaymentInput;
use App\Central\Billing\Payments\PaymentRefused;
use App\Central\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Platform Admin decisions on subscription payments (D-233): record one by hand (optionally confirmed at once),
 * confirm (reason optional; extends the subscription by one period and issues the receipt) and reject (reason
 * required; the school sees it). Everything goes through PaymentDecisions.
 */
final readonly class PaymentActionController
{
    public function __construct(private PaymentDecisions $decisions) {}

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', School::class);

        $data = $request->validate([
            'school' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'paid_on' => ['required', 'date_format:Y-m-d'],
            'method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'confirm' => ['boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'school.required' => PaymentCopy::get('validation.school'),
            'school.string' => PaymentCopy::get('validation.school'),
            'amount.*' => PaymentCopy::get('validation.amount'),
            'paid_on.*' => PaymentCopy::get('validation.paidOn'),
            'method.*' => PaymentCopy::get('validation.method'),
            'reference.*' => PaymentCopy::get('validation.reference'),
            'note.*' => PaymentCopy::get('validation.note'),
            'reason.*' => PaymentCopy::get('validation.reasonTooLong'),
        ]);

        $school = School::query()->where('slug', $this->text($data, 'school'))->first();
        $subscription = $school instanceof School ? Subscription::query()->where('school_id', $school->id)->first() : null;

        if (! $school instanceof School || ! $subscription instanceof Subscription || $subscription->status === SubscriptionStatus::Archived || $subscription->plan_id === null) {
            return back()->withErrors(['school' => PaymentCopy::get('validation.school')]);
        }

        Gate::authorize('update', $school);

        try {
            $payment = $this->decisions->record($subscription, new PaymentInput(
                PaymentMethod::from($this->text($data, 'method')),
                PaymentInput::normalAmount($this->text($data, 'amount')),
                CarbonImmutable::parse($this->text($data, 'paid_on')),
                $this->optional($data, 'reference'),
                $this->optional($data, 'note'),
            ), (bool) ($data['confirm'] ?? false), $this->optional($data, 'reason'));
        } catch (PaymentRefused $refused) {
            Inertia::flash('error', PaymentCopy::get('refused.'.$refused->reason));

            return redirect(PaymentController::INDEX);
        }

        Inertia::flash('success', PaymentCopy::get($payment->receipt_number === null ? 'recorded' : 'recordedConfirmed', ['name' => $school->name]));

        return redirect(PaymentController::path($payment));
    }

    public function confirm(Request $request, int $payment): RedirectResponse
    {
        $row = $this->payment($payment);
        $data = $request->validate(
            ['reason' => ['nullable', 'string', 'max:500']],
            ['reason.*' => PaymentCopy::get('validation.reasonTooLong')],
        );

        return $this->decide($row, function () use ($row, $data): string {
            $confirmed = $this->decisions->confirm($row, $this->optional($data, 'reason'));

            return PaymentCopy::get('confirmed', ['date' => $confirmed->extended_to?->format('d-m-Y') ?? '']);
        });
    }

    public function reject(Request $request, int $payment): RedirectResponse
    {
        $row = $this->payment($payment);
        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            [
                'reason.required' => PaymentCopy::get('validation.reasonRequired'),
                'reason.string' => PaymentCopy::get('validation.reasonRequired'),
                'reason.max' => PaymentCopy::get('validation.reasonTooLong'),
            ],
        );

        return $this->decide($row, function () use ($row, $data): string {
            $this->decisions->reject($row, $this->text($data, 'reason'));

            return PaymentCopy::get('rejected');
        });
    }

    private function payment(int $id): Payment
    {
        $payment = Payment::query()->with('school')->findOrFail($id);
        Gate::authorize('update', $payment->school);

        return $payment;
    }

    /**
     * @param  callable(): string  $action  returns the success message
     */
    private function decide(Payment $payment, callable $action): RedirectResponse
    {
        try {
            Inertia::flash('success', $action());
        } catch (PaymentRefused $refused) {
            Inertia::flash('error', PaymentCopy::get('refused.'.$refused->reason));
        }

        return redirect(PaymentController::path($payment));
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_string($value) ? trim($value) : (is_numeric($value) ? (string) $value : '');
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function optional(array $data, string $key): ?string
    {
        $value = $this->text($data, $key);

        return $value === '' ? null : $value;
    }
}
