<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Backup;

use App\Models\User;
use App\Modules\Berkas\Providers\BerkasServiceProvider;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Modules\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The backup form (formulir cadangan, D-254): staff with `pendaftar.create` enter a registration for a family. After
 * saving, the staff page of the new registration opens with a toast naming its number. The optional upload step
 * (D-255 R7-7) is there for staff who may upload on the Berkas tab (`pendaftar.verifikasi`, Berkas module on).
 */
final class BackupFormController
{
    public function create(Request $request, AddRegistration $action, BackupFormPage $page, ModuleManager $modules): Response
    {
        return Inertia::render('Pendaftaran/Staf/Pendaftar/Tambah', $page->props($action->availability(), $this->mayUpload($request, $modules)));
    }

    public function store(BackupFormRequest $request, AddRegistration $action, ModuleManager $modules): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);
        $files = $request->documentFiles();
        abort_if($files !== [] && ! $this->mayUpload($request, $modules), 403);

        $sent = $action->handle(
            $request->answers(),
            $request->registrationMethod(),
            $request->statements(),
            $request->boolean('confirm'),
            AuditActor::user($user->id, $user->name),
            $request->ip(),
            $request->userAgentLine(),
            $files,
            $user,
        );

        $registration = $sent->registration;
        Inertia::flash('success', __('PendaftaranStafCadangan.flash.saved', ['number' => $registration->registration_number]));

        if ($sent->classOverQuota) {
            Inertia::flash('warning', __('PendaftaranStafDetail.warnings.classOverQuota'));
        }

        return to_route('pendaftar.show', $registration->id);
    }

    /** Whether the staff member may attach files, as on the Berkas tab of a registration. */
    private function mayUpload(Request $request, ModuleManager $modules): bool
    {
        return $request->user()?->can('pendaftar.verifikasi') === true && $modules->isEnabled(BerkasServiceProvider::KEY);
    }
}
