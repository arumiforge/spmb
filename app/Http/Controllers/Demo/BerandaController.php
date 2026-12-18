<?php

declare(strict_types=1);

namespace App\Http\Controllers\Demo;

use App\Http\Frontend\SchoolBranding;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Demo home page of a school (`/`, `/en`, `/ar`; server-side rendered): shows the frontend foundation (shared
 * props, three languages, right to left) until the real public site arrives in R10.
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
