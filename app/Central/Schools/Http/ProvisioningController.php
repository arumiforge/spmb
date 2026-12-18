<?php

declare(strict_types=1);

namespace App\Central\Schools\Http;

use App\Central\Models\School;
use App\Central\Schools\Copy;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\Provisioner;
use App\Central\Schools\Provisioning\ProvisionSchool;
use App\Central\Schools\SchoolPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * The provisioning run of a school (D-219): retry from the failed step, and the one-time reveal of the Super
 * Admin's temporary password to the Platform Admin who started the run. The password is wiped as it is shown.
 */
final readonly class ProvisioningController
{
    public function retry(School $school, Provisioner $provisioner): RedirectResponse
    {
        Gate::authorize('update', $school);

        $run = $school->provisioningRun;

        if ($run instanceof ProvisioningRun && $provisioner->retry($run)) {
            Inertia::flash('success', Copy::get('retried', ['name' => $school->name]));
            dispatch(new ProvisionSchool($run->id));
        } else {
            Inertia::flash('error', Copy::get('retryRefused'));
        }

        return redirect(SchoolController::path($school));
    }

    public function revealPassword(Request $request, School $school): RedirectResponse
    {
        Gate::authorize('view', $school);
        $actor = SchoolController::actor($request);

        // Lock the run so two parallel requests cannot both read the password before it is wiped.
        $password = DB::connection('central')->transaction(static function () use ($school, $actor): ?string {
            $run = ProvisioningRun::query()->where('school_id', $school->id)->latest('id')->lockForUpdate()->first();

            if (! SchoolPolicy::mayRevealPassword($actor, $run)) {
                return null;
            }

            /** @var ProvisioningRun $run */
            $password = $run->temporary_password;
            $run->forceFill(['temporary_password' => null, 'password_revealed_at' => now()])->save();

            return $password;
        });

        if ($password === null) {
            Inertia::flash('error', Copy::get('passwordGone'));

            return redirect(SchoolController::path($school));
        }

        Inertia::flash('temporaryPassword', [
            'name' => $school->provisioningRun?->option('admin_name') ?? '',
            'password' => $password,
        ]);

        return redirect(SchoolController::path($school));
    }
}
