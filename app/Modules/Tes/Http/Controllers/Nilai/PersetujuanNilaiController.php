<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use Inertia\Inertia;
use Inertia\Response;

/** Placeholder of the R15b wave; the page follows in the same pull request. */
final readonly class PersetujuanNilaiController
{
    public function __invoke(): Response
    {
        return Inertia::render('Tes/NilaiPersetujuan');
    }
}
