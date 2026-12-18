<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Http\PasskeyCredential;
use App\Central\Models\PlatformUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialRequestOptions;

/**
 * Sign-in with a passkey (D-207): discoverable credentials with user verification (fingerprint, face or the
 * device PIN), so it counts as both steps. A deactivated account is refused; a temporary password still has to be
 * changed next (EnsurePasswordChanged).
 */
final class PasskeySignInController
{
    private const string OPTIONS_KEY = 'passkey.verification_options';

    public function options(Request $request, GenerateVerificationOptions $generate): JsonResponse
    {
        $options = $generate();
        $request->session()->put(self::OPTIONS_KEY, WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function store(Request $request, VerifyPasskey $verify): JsonResponse
    {
        $credential = PasskeyCredential::fromRequest($request);
        $serialized = $request->session()->pull(self::OPTIONS_KEY);

        if (! is_string($serialized) || $serialized === '') {
            return PasskeyCredential::refuse(__('Akun.passkeyExpired'));
        }

        try {
            $passkey = $verify($credential, WebAuthn::fromJson($serialized, PublicKeyCredentialRequestOptions::class));
        } catch (InvalidPasskeyException) {
            return PasskeyCredential::refuse(__('Akun.passkeyFailed'));
        }

        $user = $passkey->user;

        if (! $user instanceof User && ! $user instanceof PlatformUser || $user instanceof User && $user->isSupportUser()) {
            return PasskeyCredential::refuse(__('Akun.passkeyFailed'));
        }

        if (! $user->isActive()) {
            return PasskeyCredential::refuse(__('Akun.loginDeactivated'));
        }

        $redirect = SignInController::complete($request, $user, $request->boolean('remember'), 'passkey');

        return response()->json(['redirect' => $redirect->getTargetUrl()]);
    }
}
