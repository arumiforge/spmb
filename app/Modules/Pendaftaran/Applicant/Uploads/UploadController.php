<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Uploads;

use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;
use App\Modules\Pendaftaran\Applicant\Status\StatusLinks;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;

/**
 * `POST /cek-status/berkas/{documentType}` (D-246): the applicant sends one file for a document still to send. The
 * registration comes from the applicant session only; the type id is a plain string (SubstituteBindings runs before
 * `school`), looked up on the tenant connection.
 */
final class UploadController
{
    public function __invoke(Request $request, string $documentType, ApplicantUpload $uploads): RedirectResponse
    {
        $registration = EnsureApplicantSession::registration($request);
        $locale = StatusLinks::locale($request);
        App::setLocale($locale);

        $request->validate(['file' => ['required', 'file']]);

        $type = ctype_digit($documentType) ? DocumentType::query()->find((int) $documentType) : null;

        abort_unless($type instanceof DocumentType, 404);

        $file = $request->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        $uploads->store($registration, $type, $file, $locale);

        Inertia::flash('success', trans('PendaftaranStatusData.uploaded'));

        return redirect()->to(StatusLinks::data($locale));
    }
}
