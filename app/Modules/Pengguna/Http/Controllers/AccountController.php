<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Http\Controllers;

use App\Models\User;
use App\Modules\Pengguna\Actions\UserAccounts;
use App\Modules\Pengguna\Support\Copy;
use App\Platform\Plans\PlanLimitKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Account actions on the edit page (D-207, D-208): deactivate and reactivate (no hard delete), a new temporary
 * password (shown once) and switching off another user's two-step verification. Each is audited by the User model.
 */
final readonly class AccountController
{
    public function __construct(private UserAccounts $accounts) {}

    public function deactivate(User $pengguna): RedirectResponse
    {
        Gate::authorize('deactivate', $pengguna);

        $this->accounts->deactivate($pengguna);
        Inertia::flash('success', Copy::get('deactivated', ['name' => $pengguna->name]));

        return to_route('pengguna.edit', $pengguna);
    }

    public function activate(User $pengguna): RedirectResponse
    {
        Gate::authorize('activate', $pengguna);

        if (! $this->accounts->canAddStaff()) {
            Inertia::flash('error', PlanLimitKey::StaffAccounts->refusal());

            return to_route('pengguna.edit', $pengguna);
        }

        $this->accounts->activate($pengguna);
        Inertia::flash('success', Copy::get('activated', ['name' => $pengguna->name]));

        return to_route('pengguna.edit', $pengguna);
    }

    public function resetPassword(User $pengguna): RedirectResponse
    {
        Gate::authorize('resetPassword', $pengguna);

        $password = $this->accounts->resetPassword($pengguna);
        Inertia::flash('success', Copy::get('passwordReset', ['name' => $pengguna->name]));
        Inertia::flash('temporaryPassword', ['name' => $pengguna->name, 'password' => $password]);

        return to_route('pengguna.edit', $pengguna);
    }

    public function disableTwoFactor(User $pengguna): RedirectResponse
    {
        Gate::authorize('disableTwoFactor', $pengguna);

        $this->accounts->disableTwoFactor($pengguna);
        Inertia::flash('success', Copy::get('twoFactorDisabled', ['name' => $pengguna->name]));

        return to_route('pengguna.edit', $pengguna);
    }
}
