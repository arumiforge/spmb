<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * "Halaman ini sedang diperbarui": the page behind the routes whose old PHP pages the new database
 * replaced (overhaul stage 3). The routes keep their names, so links and menus still work; each page
 * comes back in React in its own stage (docs/overhaul-plan.md section 4). Permission filters stay on the
 * routes, so staff only see it where they could open the old page.
 */
class Diperbarui extends BaseController
{
    public function index(): ResponseInterface
    {
        return Inertia::render('App/Updating', [], lang: ['App']);
    }
}
