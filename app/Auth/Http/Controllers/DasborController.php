<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The staff home page of a school (`/dasbor`): a welcome until the dashboard module (a later stage) fills it.
 */
final class DasborController
{
    public function __invoke(): Response
    {
        $user = Accounts::current();

        return Inertia::render('Dasbor', [
            'title' => __('Akun.dasborTitle'),
            'name' => $user === null ? '' : $user->name,
        ]);
    }
}
