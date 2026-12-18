<?php

declare(strict_types=1);

namespace App\Modules\Profil\Http\Controllers;

use App\Auth\Accounts;
use App\Auth\Http\Controllers\TwoFactorSetupController;
use App\Modules\Profil\Support\OwnAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

/**
 * Two-step verification on the Profil page (D-207), both after the account's password is typed again: new recovery
 * codes (shown once on the existing recovery-code page, which then leads back here) and switching it off, refused
 * for accounts that must have it (every Platform Admin, staff in a required role). Turning it on is the existing
 * setup flow (`/atur-verifikasi`). The model audits each change without the secrets.
 */
final class TwoFactorController
{
    public function regenerate(Request $request, GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        $user = OwnAccount::changeable();
        abort_unless(Accounts::hasTwoFactor($user), 403, OwnAccount::copy('notOn'));
        OwnAccount::confirmPassword($request, $user);

        $generate($user);
        $request->session()->put(TwoFactorSetupController::CODES_KEY, '/profil');

        return redirect()->to('/atur-verifikasi/kode-cadangan');
    }

    public function destroy(Request $request, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        $user = OwnAccount::changeable();
        abort_unless(Accounts::hasTwoFactor($user), 403, OwnAccount::copy('notOn'));
        abort_if(Accounts::requiresTwoFactor($user), 403, OwnAccount::copy('cannotDisable'));
        OwnAccount::confirmPassword($request, $user);

        $disable($user);
        Inertia::flash('success', OwnAccount::copy('disabled'));

        return redirect()->to('/profil');
    }
}
