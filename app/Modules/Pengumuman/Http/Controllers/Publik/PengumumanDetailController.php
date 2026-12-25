<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Http\Controllers\Publik;

use App\Http\Controllers\Controller;

/** Placeholder of the base commit; the public pages come with wave a3 of R17. */
final class PengumumanDetailController extends Controller
{
    public function __invoke(): never
    {
        abort(404);
    }
}
