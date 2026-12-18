<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use App\Auth\Http\PasskeyCredential;
use App\Central\Models\PlatformUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Passkeys\Actions\DeletePasskey;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialCreationOptions;

/**
 * Adding and removing the signed-in account's passkeys (D-207). The profile page (a later stage) calls these.
 */
final class PasskeyRegistrationController
{
    private const string OPTIONS_KEY = 'passkey.registration_options';

    public function options(Request $request, GenerateRegistrationOptions $generate): JsonResponse
    {
        $options = $generate(self::user());
        $request->session()->put(self::OPTIONS_KEY, WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function store(Request $request, StorePasskey $store): JsonResponse
    {
        $user = self::user();
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:100']],
            ['name.required' => __('Akun.passkeyNameRequired'), 'name.max' => __('Akun.passkeyNameTooLong')],
        );
        $credential = PasskeyCredential::fromRequest($request);
        $serialized = $request->session()->pull(self::OPTIONS_KEY);

        if (! is_string($serialized) || $serialized === '') {
            return PasskeyCredential::refuse(__('Akun.passkeyExpired'));
        }

        try {
            $passkey = $store(
                $user,
                is_string($data['name']) ? $data['name'] : '',
                $credential,
                WebAuthn::fromJson($serialized, PublicKeyCredentialCreationOptions::class),
            );
        } catch (InvalidPasskeyException) {
            return PasskeyCredential::refuse(__('Akun.passkeyAddFailed'));
        }

        return response()->json(['id' => $passkey->getKey(), 'name' => $passkey->name, 'message' => __('Akun.passkeyAdded')]);
    }

    public function destroy(Passkey $passkey, DeletePasskey $delete): RedirectResponse
    {
        $user = self::user();
        abort_unless($passkey->user()->is($user), 404);

        $delete($user, $passkey);
        Inertia::flash('message', __('Akun.passkeyDeleted'));

        return back();
    }

    private static function user(): User|PlatformUser
    {
        $user = Accounts::current();
        abort_if($user === null, 403);

        return $user;
    }
}
