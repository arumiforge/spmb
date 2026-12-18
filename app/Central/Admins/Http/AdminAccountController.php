<?php

declare(strict_types=1);

namespace App\Central\Admins\Http;

use App\Central\Admins\Copy;
use App\Central\Admins\PlatformAdmins;
use App\Central\Models\PlatformUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Account actions on a Platform Admin's edit page (D-206, D-207): deactivate and reactivate (never deleted), a new
 * temporary password (shown once) and switching off another admin's two-step verification. Each is audited by the
 * PlatformUser model; every refusal is AdminPolicy's.
 */
final readonly class AdminAccountController
{
    public function __construct(private PlatformAdmins $admins) {}

    public function deactivate(Request $request, PlatformUser $admin): RedirectResponse
    {
        Gate::authorize('deactivate', $admin);

        if (! $this->admins->deactivate($admin, AdminController::actor($request))) {
            // Another admin was deactivated at the same moment: this one is now the last active admin.
            Inertia::flash('error', Copy::get('policy.lastAdmin'));

            return redirect(AdminController::editPath($admin));
        }

        Inertia::flash('success', Copy::get('deactivated', ['name' => $admin->name]));

        return redirect(AdminController::editPath($admin));
    }

    public function activate(PlatformUser $admin): RedirectResponse
    {
        Gate::authorize('activate', $admin);

        $this->admins->activate($admin);
        Inertia::flash('success', Copy::get('activated', ['name' => $admin->name]));

        return redirect(AdminController::editPath($admin));
    }

    public function resetPassword(PlatformUser $admin): RedirectResponse
    {
        Gate::authorize('resetPassword', $admin);

        $password = $this->admins->resetPassword($admin);
        Inertia::flash('success', Copy::get('passwordReset', ['name' => $admin->name]));
        Inertia::flash('temporaryPassword', ['name' => $admin->name, 'password' => $password]);

        return redirect(AdminController::editPath($admin));
    }

    public function disableTwoFactor(PlatformUser $admin): RedirectResponse
    {
        Gate::authorize('disableTwoFactor', $admin);

        $this->admins->disableTwoFactor($admin);
        Inertia::flash('success', Copy::get('twoFactorDisabled', ['name' => $admin->name]));

        return redirect(AdminController::editPath($admin));
    }
}
