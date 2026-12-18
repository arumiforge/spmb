<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Public guide for applicants (`situs.panduan`, /panduan-pendaftaran; /panduan belongs to Panduan, R20) (D-235). Placeholder until wave 1.
 */
final class PanduanPendaftaranController
{
    public function __invoke(): Response
    {
        return Inertia::render('Situs/PanduanPendaftaran');
    }
}
