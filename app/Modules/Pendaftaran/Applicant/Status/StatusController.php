<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Status;

use App\Http\Frontend\Locales;
use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `GET /cek-status/data` (`/en/…`, `/ar/…`; D-246): the status page of the registration in the applicant session.
 * A new private link made just before (`applicant_new_link`, flashed by `cek-status.tautan-baru`) is shown once.
 */
final class StatusController
{
    public const string NEW_LINK_FLASH = 'applicant_new_link';

    public function __invoke(Request $request, StatusPage $page): Response
    {
        $registration = EnsureApplicantSession::registration($request);
        $newLink = $request->session()->get(self::NEW_LINK_FLASH);

        return Inertia::render('Pendaftaran/CekStatus/Data', $page->props(
            $registration,
            Locales::current(),
            is_string($newLink) && $newLink !== '' ? $newLink : null,
        ));
    }
}
