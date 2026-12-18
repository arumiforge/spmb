<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The home page of a central host (`/`): Platform Admins see the platform page, everyone else is sent to sign in.
 * The school list and plans arrive in later stages.
 */
final class PlatformHomeController
{
    public function __invoke(): Response|RedirectResponse
    {
        $user = Accounts::current();

        if ($user === null) {
            return redirect()->route('masuk');
        }

        return Inertia::render('Platform/Beranda', [
            'title' => __('Akun.platformTitle'),
            'name' => $user->name,
        ]);
    }
}
