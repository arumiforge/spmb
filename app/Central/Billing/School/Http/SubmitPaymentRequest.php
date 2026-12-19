<?php

declare(strict_types=1);

namespace App\Central\Billing\School\Http;

use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Payments\PaymentInput;
use App\Central\Billing\Payments\ProofStorage;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Models\School;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A payment with its proof from the school's Super Admin (D-233). The proof's type is checked from its content
 * (`mimetypes`, finfo), not its name: JPG, PNG, WebP or PDF up to `platform.subscription.proof_max_kb`.
 */
final class SubmitPaymentRequest extends FormRequest
{
    public const string MAX_AMOUNT = '999999999999.99';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:'.self::MAX_AMOUNT],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$this->today()],
            'method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'proof' => ['required', 'file', 'mimetypes:'.implode(',', array_keys(ProofStorage::TYPES)), 'max:'.$this->maxKilobytes()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $size = ['size' => $this->sizeLabel()];

        return [
            'amount.required' => LanggananCopy::get('validation.amount'),
            'amount.numeric' => LanggananCopy::get('validation.amount'),
            'amount.decimal' => LanggananCopy::get('validation.amount'),
            'amount.gt' => LanggananCopy::get('validation.amount'),
            'amount.max' => LanggananCopy::get('validation.amount'),
            'paid_on.required' => LanggananCopy::get('validation.paidOn'),
            'paid_on.date_format' => LanggananCopy::get('validation.paidOn'),
            'paid_on.before_or_equal' => LanggananCopy::get('validation.paidOnFuture'),
            'method.required' => LanggananCopy::get('validation.method'),
            'method.string' => LanggananCopy::get('validation.method'),
            'method.enum' => LanggananCopy::get('validation.method'),
            'reference.string' => LanggananCopy::get('validation.reference'),
            'reference.max' => LanggananCopy::get('validation.reference'),
            'note.string' => LanggananCopy::get('validation.note'),
            'note.max' => LanggananCopy::get('validation.note'),
            'proof.required' => LanggananCopy::get('validation.proof'),
            'proof.file' => LanggananCopy::get('validation.proof'),
            'proof.uploaded' => LanggananCopy::get('validation.proofSize', $size),
            'proof.mimetypes' => LanggananCopy::get('validation.proofType'),
            'proof.max' => LanggananCopy::get('validation.proofSize', $size),
        ];
    }

    public function amount(): string
    {
        return PaymentInput::normalAmount($this->string('amount')->toString());
    }

    public function optional(string $key): ?string
    {
        $value = trim($this->string($key)->toString());

        return $value === '' ? null : $value;
    }

    private function today(): string
    {
        $school = School::current();

        return $school instanceof School ? resolve(BillingClock::class)->today($school)->toDateString() : now()->toDateString();
    }

    private function maxKilobytes(): int
    {
        return resolve(BillingSettings::class)->proofMaxKilobytes();
    }

    private function sizeLabel(): string
    {
        $kb = $this->maxKilobytes();

        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',').' MB' : $kb.' KB';
    }
}
