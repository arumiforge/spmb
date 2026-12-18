<?php

declare(strict_types=1);

namespace App\Modules\Profil\Http\Controllers;

use App\Modules\Profil\Support\OwnAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Changing the own password from the Profil page: the current password first, then a new one under the same rules
 * as the forced change after a temporary password (App\Auth\Http\Controllers\PasswordChangeController). The model
 * audits the change without the value (D-206).
 */
final class PasswordController
{
    public function update(Request $request): RedirectResponse
    {
        $user = OwnAccount::changeable();
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'current_password.required' => OwnAccount::copy('currentRequired'),
            'password.required' => OwnAccount::copy('newRequired'),
            'password.min' => OwnAccount::copy('newTooShort'),
            'password.max' => OwnAccount::copy('newTooLong'),
            'password.confirmed' => OwnAccount::copy('passwordMismatch'),
        ]);
        $current = is_string($data['current_password']) ? $data['current_password'] : '';
        $password = is_string($data['password']) ? $data['password'] : '';

        if (! Hash::check($current, $user->password)) {
            throw ValidationException::withMessages(['current_password' => OwnAccount::copy('passwordWrong')]);
        }

        if ($password === $current) {
            throw ValidationException::withMessages(['password' => OwnAccount::copy('newSameAsCurrent')]);
        }

        $user->forceFill(['password' => $password, 'password_change_required' => false])->save();
        $request->session()->regenerate();
        Inertia::flash('success', OwnAccount::copy('passwordSaved'));

        return redirect()->to('/profil');
    }
}
