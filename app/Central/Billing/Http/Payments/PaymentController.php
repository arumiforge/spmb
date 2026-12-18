<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Payments;

use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\PaymentProof;
use App\Central\Billing\Payments\ProofStorage;
use App\Central\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Platform "Pembayaran" (D-233): every school's payments (pending first) and one payment with its proofs, on the
 * central hosts only (guard platform, active Platform Admin through SchoolPolicy). Proofs are read from the school's
 * own storage and sent through this controller only, never by a public URL.
 */
final readonly class PaymentController
{
    public const string INDEX = '/pembayaran';

    public function __construct(private PaymentPresenter $presenter, private ProofStorage $proofs) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', School::class);

        return Inertia::render('Platform/Pembayaran/Index', [
            ...$this->presenter->index($request),
            'title' => PaymentCopy::get('title'),
            'description' => PaymentCopy::get('description'),
            'breadcrumbs' => [['label' => PaymentCopy::get('title')]],
        ]);
    }

    public function show(int $payment): Response
    {
        $row = Payment::query()->with(['school', 'invoice', 'subscription.plan', 'proofs'])->findOrFail($payment);
        Gate::authorize('view', $row->school);

        return Inertia::render('Platform/Pembayaran/Show', [
            ...$this->presenter->detail($row),
            'title' => PaymentCopy::get('show.title', ['name' => $row->school->name]),
            'description' => PaymentCopy::get('show.description'),
            'breadcrumbs' => [
                ['label' => PaymentCopy::get('title'), 'url' => self::INDEX],
                ['label' => $row->school->name],
            ],
        ]);
    }

    public function proof(Request $request, int $payment, int $proof): HttpResponse
    {
        $row = PaymentProof::query()->with('payment.school')->where('payment_id', $payment)->findOrFail($proof);
        Gate::authorize('view', $row->payment->school);

        $contents = $this->proofs->read($row);
        abort_if($contents === null, 404);

        $disposition = HeaderUtils::makeDisposition(
            $request->boolean('unduh') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
            str_replace(['/', '\\'], '-', $row->original_name),
            'bukti-'.$row->id.'.'.(ProofStorage::TYPES[$row->mime_type] ?? 'bin'),
        );

        return response($contents, 200, [
            'Content-Type' => $row->mime_type,
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public static function path(Payment $payment): string
    {
        return self::INDEX.'/'.$payment->id;
    }
}
