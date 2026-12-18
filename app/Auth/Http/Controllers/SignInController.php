<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use App\Auth\AuthContext;
use App\Auth\PendingSignIn;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The sign-in page of both hosts (D-206): one field for email or username, then the password. An account with
 * two-step verification goes on to the code page (D-207); everyone else lands on their home page.
 */
final class SignInController
{
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 60;

    /** Opening the sign-in page drops a half-finished sign-in (the "cancel" link of the code page). */
    public function show(Request $request): Response
    {
        PendingSignIn::clear($request);

        return Inertia::render('Auth/Masuk', [
            'isPlatform' => AuthContext::isPlatform(),
            'urls' => [
                'submit' => url('/masuk'),
                'passkeyOptions' => url('/masuk/passkey/opsi'),
                'passkeySignIn' => url('/masuk/passkey'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
        ], [
            'login.required' => __('Akun.loginFieldRequired'),
            'password.required' => __('Akun.passwordRequired'),
        ]);

        $login = is_string($data['login']) ? $data['login'] : '';
        $password = is_string($data['password']) ? $data['password'] : '';
        $remember = $request->boolean('remember');
        $key = $this->throttleKey($request, $login);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'login' => __('Akun.loginThrottled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $user = Accounts::findForSignIn($login);

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['login' => __('Akun.loginFailed')]);
        }

        // Told only after the right password, so the note gives nothing away about other accounts.
        if (! $user->isActive()) {
            throw ValidationException::withMessages(['login' => __('Akun.loginDeactivated')]);
        }

        RateLimiter::clear($key);

        if (Accounts::hasTwoFactor($user)) {
            $request->session()->regenerate();
            PendingSignIn::start($request, $user, $remember);

            return to_route('masuk.verifikasi');
        }

        return self::complete($request, $user, $remember, 'kata_sandi');
    }

    /**
     * Signs the account in on the current guard after every step passed.
     */
    public static function complete(Request $request, User|PlatformUser $user, bool $remember, string $method): RedirectResponse
    {
        PendingSignIn::clear($request);
        Auth::guard(AuthContext::guard())->login($user, $remember);
        $request->session()->regenerate();
        Accounts::signedIn($user, $method);

        return redirect()->intended(Accounts::home());
    }

    private function throttleKey(Request $request, string $login): string
    {
        $school = School::current();

        return implode('|', [
            'masuk',
            AuthContext::guard(),
            $school instanceof School ? (string) $school->id : 'pusat',
            Str::lower(trim($login)),
            (string) $request->ip(),
        ]);
    }
}
