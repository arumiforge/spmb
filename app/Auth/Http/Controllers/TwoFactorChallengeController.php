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
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/**
 * The second step of a sign-in (D-207): a six-digit code from the authenticator app or one recovery code, typed
 * in the same field. Five wrong codes cancel the sign-in; a per-account limit also stops guessing across tries.
 */
final class TwoFactorChallengeController
{
    public const int ACCOUNT_MAX_ATTEMPTS = 10;

    public const int ACCOUNT_DECAY_SECONDS = 900;

    public function show(Request $request): Response|RedirectResponse
    {
        $pending = PendingSignIn::get($request);

        if ($pending === null || PendingSignIn::expired($pending)) {
            return self::cancel($request, $pending === null ? null : self::text('Akun.verifyExpired'));
        }

        return Inertia::render('Auth/Verifikasi', [
            'isPlatform' => AuthContext::isPlatform(),
            'urls' => ['submit' => url('/masuk/verifikasi'), 'cancel' => url('/masuk')],
        ]);
    }

    public function store(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $pending = PendingSignIn::get($request);

        if ($pending === null || PendingSignIn::expired($pending)) {
            return self::cancel($request, __('Akun.verifyExpired'));
        }

        $user = Accounts::find($pending['id']);

        if ($user === null || ! $user->isActive() || ! Accounts::hasTwoFactor($user)) {
            return self::cancel($request, __('Akun.verifyExpired'));
        }

        $data = $request->validate(
            ['code' => ['required', 'string', 'max:64']],
            ['code.required' => __('Akun.verifyCodeRequired')],
        );
        $code = is_string($data['code']) ? $data['code'] : '';
        $key = self::throttleKey($user);

        if (RateLimiter::tooManyAttempts($key, self::ACCOUNT_MAX_ATTEMPTS)) {
            return self::cancel($request, __('Akun.verifyThrottled', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]));
        }

        $method = self::check($user, $code, $provider);

        if ($method === null) {
            RateLimiter::hit($key, self::ACCOUNT_DECAY_SECONDS);

            if (PendingSignIn::wrong($request) >= PendingSignIn::MAX_WRONG) {
                return self::cancel($request, __('Akun.verifyTooManyAttempts'));
            }

            throw ValidationException::withMessages(['code' => __('Akun.verifyWrongCode')]);
        }

        RateLimiter::clear($key);

        return SignInController::complete($request, $user, $pending['remember'], $method);
    }

    /**
     * Which kind of code was right (`kode_aplikasi` or `kode_cadangan`), or null. A recovery code is used up and
     * replaced by a new one; letter case and spaces do not matter.
     */
    private static function check(User|PlatformUser $user, string $code, TwoFactorAuthenticationProvider $provider): ?string
    {
        $digits = preg_replace('/\s+/', '', $code) ?? '';

        if (preg_match('/^\d{6}$/', $digits) === 1) {
            $secret = $user->two_factor_secret === null ? null : Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

            return is_string($secret) && $provider->verify($secret, $digits) ? 'kode_aplikasi' : null;
        }

        $typed = Str::upper($digits);

        foreach ($user->recoveryCodes() as $stored) {
            if (is_string($stored) && hash_equals(Str::upper($stored), $typed)) {
                $user->replaceRecoveryCode($stored);

                return 'kode_cadangan';
            }
        }

        return null;
    }

    private static function text(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : $key;
    }

    private static function cancel(Request $request, ?string $message): RedirectResponse
    {
        PendingSignIn::clear($request);

        if ($message !== null) {
            Inertia::flash('error', $message);
        }

        return redirect()->route('masuk');
    }

    private static function throttleKey(User|PlatformUser $user): string
    {
        $school = School::current();

        return implode('|', [
            'masuk-verifikasi',
            AuthContext::guard(),
            $school instanceof School ? (string) $school->id : 'pusat',
            (string) $user->id,
        ]);
    }
}
