<?php

declare(strict_types=1);

namespace App\Auth\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Support\WebAuthn;
use Throwable;
use Webauthn\PublicKeyCredential;

/**
 * Reads the browser's passkey answer (`credential`, as sent by resources/js/lib/passkey.ts) with SPMB's own,
 * Indonesian messages instead of the package's request classes.
 */
final class PasskeyCredential
{
    public static function fromRequest(Request $request): PublicKeyCredential
    {
        $validator = Validator::make($request->all(), [
            'credential' => ['required', 'array'],
            'credential.id' => ['required', 'string'],
            'credential.rawId' => ['required', 'string'],
            'credential.type' => ['required', 'string', 'in:public-key'],
            'credential.response' => ['required', 'array'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        // One plain message for any broken answer from the browser: the details mean nothing to the person.
        if ($validator->fails()) {
            throw ValidationException::withMessages(['credential' => __('Akun.passkeyFailed')]);
        }

        try {
            $credential = WebAuthn::fromJson(json_encode($request->input('credential')) ?: '{}', PublicKeyCredential::class);
        } catch (Throwable) {
            throw ValidationException::withMessages(['credential' => __('Akun.passkeyFailed')]);
        }

        if (! $credential instanceof PublicKeyCredential) {
            throw ValidationException::withMessages(['credential' => __('Akun.passkeyFailed')]);
        }

        return $credential;
    }

    public static function refuse(string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => ['credential' => [$message]]], 422);
    }
}
