<?php

declare(strict_types=1);

namespace App\Http\Controllers\Demo;

use Inertia\Inertia;
use Inertia\Response;

/**
 * INTERNAL, local and testing only (routes/web.php): demo staff page (`/demo/dasbor`, rendered in the browser)
 * to try the admin shell before sign-in arrives in R5.
 */
final class DasborController
{
    public function __invoke(): Response
    {
        return Inertia::render('Demo/Dasbor', [
            'breadcrumbs' => [
                ['label' => 'Dasbor'],
            ],
        ]);
    }
}
