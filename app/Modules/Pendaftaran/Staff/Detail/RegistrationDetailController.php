<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Detail;

use App\Modules\Pendaftaran\Models\Registration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The staff page of one registration (`pendaftar.view`, D-251): answers, documents, history and possible
 * duplicates; the change dialogs appear for `pendaftar.edit` and `pendaftar.delete`.
 */
final class RegistrationDetailController
{
    public function show(Request $request, Registration $registration, RegistrationPresenter $presenter): Response
    {
        $user = $request->user();

        return Inertia::render('Pendaftaran/Staf/Pendaftar/Detail', $presenter->props(
            $registration,
            $user?->can('pendaftar.edit') === true,
            $user?->can('pendaftar.delete') === true,
        ));
    }
}
