<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Http\Controllers;

use App\Models\User;
use App\Modules\Kartu\Cards\CardAvailability;
use App\Modules\Kartu\Cards\CardDocument;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Http\CardResponse;
use App\Modules\Pendaftaran\Models\Registration;
use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\PdfContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

/**
 * Staff print and renew the card of a registration (permission `kartu.cetak`, D-247). Staff may print whatever the
 * school's `card.available_when` says, except for a cancelled registration. Printing logs `card_printed`; renewing
 * revokes the old QR code (`card_revoked`) and issues a new one (`card_issued`). The registration id comes in as a
 * string and is looked up here, on the school's own connection.
 */
final readonly class CetakController
{
    public function show(
        Request $request,
        CardAvailability $availability,
        CardTokenService $tokens,
        CardDocument $documents,
        PdfRenderer $renderer,
        string $registration,
    ): Response|RedirectResponse {
        $found = $this->registration($registration);

        if (! $availability->forStaff($found)) {
            Inertia::flash('warning', __('Kartu.staff.cancelled'));

            return back();
        }

        $card = $tokens->tokenFor($found, $this->staffId($request));
        $output = $renderer->render($documents->build($found, $card), PdfContext::Download);
        $tokens->printed($found, $card);

        return CardResponse::make($output);
    }

    public function renew(Request $request, CardAvailability $availability, CardTokenService $tokens, string $registration): RedirectResponse
    {
        $found = $this->registration($registration);

        if (! $availability->forStaff($found)) {
            Inertia::flash('warning', __('Kartu.staff.cancelled'));

            return back();
        }

        $tokens->renew($found, $this->staffId($request));
        Inertia::flash('success', __('Kartu.staff.renewed'));

        return back();
    }

    private function registration(string $id): Registration
    {
        abort_unless(ctype_digit($id), 404);

        return Registration::query()->findOrFail((int) $id);
    }

    private function staffId(Request $request): ?int
    {
        $user = $request->user('web');

        return $user instanceof User ? $user->id : null;
    }
}
