<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Http\Frontend\SchoolBranding;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home page of a school (`beranda`, `/`, `/en`, `/ar`; routes/web.php), served whether Situs is on or off (D-235).
 * Placeholder on the demo page until wave 1.
 */
final class BerandaController
{
    public function __invoke(): Response
    {
        return Inertia::render('Demo/Beranda', [
            'title' => SchoolBranding::current()->name(),
        ]);
    }
}
