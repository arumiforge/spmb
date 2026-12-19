<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Corrections;

use App\Http\Frontend\Locales;
use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;
use App\Modules\Pendaftaran\Applicant\Status\StatusLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The applicant's corrections (D-148, D-246): `GET /cek-status/ubah` (`/en/…`, `/ar/…`) shows the address and contact
 * fields of the registration in the applicant session, `PUT /cek-status/ubah` saves them. While corrections are off
 * or the registration is cancelled, both send the applicant back to the status page with a notice.
 */
final class CorrectionController
{
    public function edit(Request $request, Corrections $corrections): Response|RedirectResponse
    {
        $registration = EnsureApplicantSession::registration($request);
        $locale = Locales::current();

        if (! $corrections->allowed($registration)) {
            return $this->closed($locale);
        }

        $registration->loadMissing(['student', 'formDefinition']);

        return Inertia::render('Pendaftaran/CekStatus/Ubah', [
            'title' => trans('PendaftaranStatusData.edit_title'),
            'number' => $registration->registration_number,
            'fields' => $corrections->props($registration, $locale),
            'locale' => $locale,
            'actions' => [
                'save' => route('cek-status.ubah.simpan'),
                'back' => StatusLinks::data($locale),
            ],
        ]);
    }

    public function update(Request $request, Corrections $corrections): RedirectResponse
    {
        $registration = EnsureApplicantSession::registration($request);
        $locale = StatusLinks::locale($request);
        App::setLocale($locale);

        if (! $corrections->allowed($registration)) {
            return $this->closed($locale);
        }

        $registration->loadMissing(['student', 'formDefinition']);
        $changed = $corrections->save($registration, $request->except(['locale']), $locale);

        Inertia::flash('success', trans($changed === [] ? 'PendaftaranStatusData.nothing_changed' : 'PendaftaranStatusData.saved'));

        return redirect()->to(StatusLinks::data($locale));
    }

    private function closed(string $locale): RedirectResponse
    {
        Inertia::flash('warning', trans('PendaftaranStatusData.corrections_closed', [], $locale));

        return redirect()->to(StatusLinks::data($locale));
    }
}
