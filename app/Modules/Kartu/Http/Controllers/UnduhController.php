<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Http\Controllers;

use App\Modules\Kartu\Cards\CardAvailability;
use App\Modules\Kartu\Cards\CardDocument;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Cards\KartuStatusCard;
use App\Modules\Kartu\Http\CardResponse;
use App\Modules\Pendaftaran\Access\AccessLink;
use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;
use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\PdfContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

/**
 * The applicant's card download (`/cek-status/kartu`, D-246, D-247), behind EnsureApplicantSession. While the card
 * is not available (cancelled, or the school waits for the committee's check) the browser goes back to the status
 * page with the warning flash `applicant_card_warning` (D-148). Downloads are not logged: they change nothing, and
 * the first download already logs `card_issued` (by a guest) when it makes the card's token.
 */
final readonly class UnduhController
{
    public const string STATUS_PAGE = 'cek-status.data';

    public function __invoke(
        Request $request,
        CardAvailability $availability,
        CardTokenService $tokens,
        CardDocument $documents,
        PdfRenderer $renderer,
    ): Response|RedirectResponse {
        $registration = EnsureApplicantSession::registration($request);
        $reason = $availability->reasonFor($registration);

        if ($reason !== null) {
            $request->session()->flash('applicant_card_warning', __('Kartu.reasons.'.$reason));

            return redirect()->to($this->statusPage());
        }

        $card = $tokens->tokenFor($registration, null);

        return CardResponse::make($renderer->render($documents->build($registration, $card), PdfContext::Download));
    }

    /** The status page in the current language (falls back to Cek Status, then to its plain path). */
    private function statusPage(): string
    {
        foreach ([self::STATUS_PAGE, AccessLink::STATUS_ROUTE] as $name) {
            if (Route::has($name)) {
                return KartuStatusCard::localUrl($name);
            }
        }

        return url('/cek-status');
    }
}
