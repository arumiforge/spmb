<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page "Persyaratan" (`situs.persyaratan`): classes, class statements, document types and the registration flow (D-235). Placeholder until wave 1.
 */
final class PersyaratanController
{
    public function __invoke(): Response
    {
        return Inertia::render('Situs/Persyaratan');
    }
}
