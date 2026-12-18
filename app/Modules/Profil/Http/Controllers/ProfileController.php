<?php

declare(strict_types=1);

namespace App\Modules\Profil\Http\Controllers;

use App\Auth\Accounts;
use App\Central\Models\PlatformUser;
use App\Models\User;
use App\Modules\Profil\Support\OwnAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passkeys\Passkey;

/**
 * "Profil saya" (`/profil`, R5): the signed-in account's own name, password, two-step verification and passkeys,
 * for school staff (guard `web`) and Platform Admins (guard `platform`) alike. Name, username, email and roles come
 * from the shared `auth` prop; this page adds what only the owner sees. Passkeys are added and removed through
 * App\Auth\Http\Controllers\PasskeyRegistrationController, two-step verification is turned on through
 * TwoFactorSetupController (`/atur-verifikasi`).
 */
final class ProfileController
{
    public function show(): Response
    {
        $user = OwnAccount::current();
        $title = OwnAccount::copy('title');
        $support = Accounts::isSupport($user);

        return Inertia::render('Profil/Index', [
            'title' => $title,
            'description' => OwnAccount::copy('description'),
            'breadcrumbs' => [['label' => $title]],
            'canChangeSecurity' => ! $support,
            'twoFactor' => [
                'enabled' => Accounts::hasTwoFactor($user),
                'required' => Accounts::requiresTwoFactor($user),
                'recoveryLeft' => Accounts::hasTwoFactor($user) ? count($user->recoveryCodes()) : 0,
            ],
            'passkeys' => $support ? [] : $this->passkeys($user),
            'actions' => [
                'update' => '/profil',
                'password' => '/profil/kata-sandi',
                'twoFactorSetup' => '/atur-verifikasi',
                'recoveryCodes' => '/profil/verifikasi/kode-cadangan',
                'twoFactorDisable' => '/profil/verifikasi',
                'passkeyOptions' => '/profil/passkey/opsi',
                'passkeyStore' => '/profil/passkey',
                'passkeyDestroy' => '/profil/passkey',
            ],
        ]);
    }

    /**
     * Changes the account's display name (audited by the model). Username and email stay with whoever manages the
     * accounts (Pengguna for staff), since they are used to sign in.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = OwnAccount::changeable();
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:255']],
            ['name.required' => OwnAccount::copy('nameRequired'), 'name.max' => OwnAccount::copy('nameTooLong')],
        );

        $user->forceFill(['name' => trim(is_string($data['name']) ? $data['name'] : '')])->save();
        Inertia::flash('success', OwnAccount::copy('nameSaved'));

        return redirect()->to('/profil');
    }

    /**
     * @return list<array{id: int, name: string, createdAt: string|null, lastUsedAt: string|null}>
     */
    private function passkeys(User|PlatformUser $user): array
    {
        $passkeys = [];

        foreach ($user->passkeys()->oldest()->orderBy('id')->get() as $passkey) {
            if ($passkey instanceof Passkey) {
                $passkeys[] = [
                    'id' => $passkey->id,
                    'name' => $passkey->name,
                    'createdAt' => $passkey->created_at?->toIso8601String(),
                    'lastUsedAt' => $passkey->last_used_at?->toIso8601String(),
                ];
            }
        }

        return $passkeys;
    }
}
