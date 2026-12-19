<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Backup;

use App\Models\User;
use App\Platform\Audit\Contracts\AuditActor;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The backup form (formulir cadangan, D-254): staff with `pendaftar.create` enter a registration for a family. After
 * saving, the staff page of the new registration opens with a toast naming its number.
 */
final class BackupFormController
{
    public function create(AddRegistration $action, BackupFormPage $page): Response
    {
        return Inertia::render('Pendaftaran/Staf/Pendaftar/Tambah', $page->props($action->availability()));
    }

    public function store(BackupFormRequest $request, AddRegistration $action): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $registration = $action->handle(
            $request->answers(),
            $request->registrationMethod(),
            $request->statements(),
            $request->boolean('confirm'),
            AuditActor::user($user->id, $user->name),
            $request->ip(),
            $request->userAgentLine(),
        );

        Inertia::flash('success', __('PendaftaranStafCadangan.flash.saved', ['number' => $registration->registration_number]));

        return to_route('pendaftar.show', $registration->id);
    }
}
