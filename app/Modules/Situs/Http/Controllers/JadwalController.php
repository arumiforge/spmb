<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page "Jadwal" (`situs.jadwal`): academic year, waves, stages and dates in the school time zone (D-235). Placeholder until wave 1.
 */
final class JadwalController
{
    public function __invoke(): Response
    {
        return Inertia::render('Situs/Jadwal');
    }
}
