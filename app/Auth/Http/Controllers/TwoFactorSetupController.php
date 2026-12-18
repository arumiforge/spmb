<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use App\Central\Models\PlatformUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/**
 * Turning on two-step verification (D-207), required for Platform Admins and the roles in
 * `security.two_factor_required_roles`: scan the QR code (or type the key), confirm one code, then see the
 * recovery codes once.
 */
final class TwoFactorSetupController
{
    /**
     * Session flag: the recovery codes may be shown once. `true` after turning it on; the path to go back to after new
     * codes were made on the Profil page.
     */
    public const string CODES_KEY = 'auth.recovery_codes_once';

    public function show(EnableTwoFactorAuthentication $enable): Response|RedirectResponse
    {
        $user = $this->user();

        if (Accounts::hasTwoFactor($user)) {
            return redirect()->to(Accounts::home());
        }

        $enable($user);
        $secret = $user->two_factor_secret === null ? null : Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        return Inertia::render('Auth/AturVerifikasi', [
            'required' => Accounts::requiresTwoFactor($user),
            'qrSvg' => $user->twoFactorQrCodeSvg(),
            'secret' => is_string($secret) ? trim(chunk_split($secret, 4, ' ')) : '',
            'urls' => ['submit' => url('/atur-verifikasi'), 'logout' => url('/keluar')],
        ]);
    }

    public function store(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $user = $this->user();

        if (Accounts::hasTwoFactor($user)) {
            return redirect()->to(Accounts::home());
        }

        $data = $request->validate(
            ['code' => ['required', 'string', 'max:16']],
            ['code.required' => __('Akun.verifyCodeRequired')],
        );
        $code = preg_replace('/\s+/', '', is_string($data['code']) ? $data['code'] : '') ?? '';
        $secret = $user->two_factor_secret === null ? null : Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        if (! is_string($secret) || preg_match('/^\d{6}$/', $code) !== 1 || ! $provider->verify($secret, $code)) {
            throw ValidationException::withMessages(['code' => __('Akun.tfWrongCode')]);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $request->session()->put(self::CODES_KEY, true);
        Inertia::flash('message', __('Akun.tfEnabled'));

        return to_route('atur-verifikasi.kode-cadangan');
    }

    /**
     * The recovery codes, shown once right after two-step verification was turned on or new codes were made on the
     * Profil page.
     */
    public function codes(Request $request): Response|RedirectResponse
    {
        $user = $this->user();

        $once = $request->session()->pull(self::CODES_KEY);

        if (! Accounts::hasTwoFactor($user) || ($once !== true && ! is_string($once))) {
            return redirect()->to(Accounts::home());
        }

        // A local path set by the page that asked for the codes (the Profil page), else the home page.
        $local = is_string($once) && str_starts_with($once, '/') && ! str_starts_with($once, '//');

        return Inertia::render('Auth/KodeCadangan', [
            'codes' => array_values(array_filter($user->recoveryCodes(), is_string(...))),
            'urls' => ['done' => $local ? url($once) : Accounts::home()],
        ]);
    }

    /**
     * The signed-in account; never the hidden support user (D-209), whose sign-in belongs to nobody.
     */
    private function user(): User|PlatformUser
    {
        $user = Accounts::current();
        abort_if($user === null || Accounts::isSupport($user), 403);

        return $user;
    }
}
