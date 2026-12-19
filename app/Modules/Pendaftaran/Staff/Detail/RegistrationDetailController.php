<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Detail;

use App\Http\Frontend\Translations;
use App\Models\User;
use App\Modules\Berkas\Providers\BerkasServiceProvider;
use App\Modules\Berkas\Staff\RegistrationDocumentsData;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Modules\ModuleManager;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The staff page of one registration (`pendaftar.view`, D-251): answers, documents, history and possible
 * duplicates; the change dialogs appear for `pendaftar.edit` and `pendaftar.delete`. The Berkas tab gets the
 * documents panel of the Berkas module (D-253) while that module is on for the school; its actions post to the
 * Berkas routes, which redirect back here (`?tab=berkas` keeps the tab open).
 */
final class RegistrationDetailController
{
    public function show(
        Request $request,
        Registration $registration,
        RegistrationPresenter $presenter,
        ModuleManager $modules,
        RegistrationDocumentsData $documents,
    ): Response {
        $user = $request->user();
        $props = $presenter->props(
            $registration,
            $user?->can('pendaftar.edit') === true,
            $user?->can('pendaftar.delete') === true,
        );
        $props['documents'] = null;

        if ($user instanceof User && $modules->isEnabled(BerkasServiceProvider::KEY)) {
            Translations::share($request, 'BerkasStaf');
            $props['documents'] = $documents->for($registration, $user);
        }

        return Inertia::render('Pendaftaran/Staf/Pendaftar/Detail', $props);
    }
}
