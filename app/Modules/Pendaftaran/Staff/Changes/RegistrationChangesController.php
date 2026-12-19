<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/**
 * Staff changes to one registration, each with a reason (D-251): answers, class and wave, cancel, restore and
 * delete. Access per route (`pendaftar.edit`, `pendaftar.delete`); the actions write history and audit rows.
 */
final class RegistrationChangesController
{
    public function update(UpdateRegistrationRequest $request, Registration $registration, UpdateRegistration $action): RedirectResponse
    {
        $areas = $action->handle($registration, $request->answers(), $request->reason(), $this->userId($request));
        Inertia::flash('success', __($areas === [] ? 'PendaftaranStafDetail.flash.unchanged' : 'PendaftaranStafDetail.flash.saved'));

        return back();
    }

    public function placement(ChangeClassOrWaveRequest $request, Registration $registration, ChangeClassOrWave $action): RedirectResponse
    {
        $areas = $action->handle(
            $registration,
            $request->integer('class_type_id'),
            $request->integer('wave_id'),
            $request->reason(),
            $this->userId($request),
        );
        Inertia::flash('success', __($areas === [] ? 'PendaftaranStafDetail.flash.unchanged' : 'PendaftaranStafDetail.flash.moved'));

        return back();
    }

    public function cancel(ReasonRequest $request, Registration $registration, CancelRegistration $action): RedirectResponse
    {
        $action->handle($registration, $request->reason(), $this->userId($request));
        Inertia::flash('success', __('PendaftaranStafDetail.flash.cancelled'));

        return back();
    }

    public function restore(ReasonRequest $request, Registration $registration, RestoreRegistration $action): RedirectResponse
    {
        $action->handle($registration, $request->reason(), $this->userId($request));
        Inertia::flash('success', __('PendaftaranStafDetail.flash.restored'));

        return back();
    }

    public function destroy(ReasonRequest $request, Registration $registration, DeleteRegistration $action): RedirectResponse
    {
        $name = $registration->student->full_name;
        $action->handle($registration, $request->reason(), $this->userId($request));
        Inertia::flash('success', __('PendaftaranStafDetail.flash.deleted', ['name' => $name]));

        return redirect()->to(Route::has('pendaftar') ? route('pendaftar') : url('/admin/pendaftar'));
    }

    private function userId(ReasonRequest $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return is_int($id) ? $id : null;
    }
}
