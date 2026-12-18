<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The forced password change after a temporary password (D-206). The temporary password was just typed to sign
 * in, so it is not asked again; the new one must differ from it.
 */
final class PasswordChangeController
{
    public function show(): Response|RedirectResponse
    {
        $user = Accounts::current();

        if ($user === null || ! $user->password_change_required) {
            return redirect()->to(Accounts::home());
        }

        return Inertia::render('Auth/GantiKataSandi', [
            'urls' => ['submit' => url('/ganti-kata-sandi'), 'logout' => url('/keluar')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Accounts::current();

        if ($user === null || ! $user->password_change_required) {
            return redirect()->to(Accounts::home());
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'password.required' => __('Akun.newRequired'),
            'password.min' => __('Akun.newTooShort'),
            'password.max' => __('Akun.newTooLong'),
            'password.confirmed' => __('Akun.passwordMismatch'),
        ]);
        $password = is_string($data['password']) ? $data['password'] : '';

        if (Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => __('Akun.newSameAsTemporary')]);
        }

        $user->forceFill(['password' => $password, 'password_change_required' => false])->save();
        $request->session()->regenerate();
        Inertia::flash('message', __('Akun.passwordSaved'));

        return redirect()->to(Accounts::home());
    }
}
