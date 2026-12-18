<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Modules\Situs\Data\PersyaratanData;
use App\Modules\Situs\Support\Chrome\Navigation;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page "Persyaratan" (`situs.persyaratan`): open classes, class statements, documents to prepare and the
 * registration flow (D-235), read from the Pengaturan settings in the visitor's language. `links` point to the
 * schedule and questions pages while the menu shows them.
 */
final class PersyaratanController
{
    public function __invoke(Navigation $navigation): Response
    {
        $urls = array_column($navigation->items(), 'url', 'route');

        return Inertia::render('Situs/Persyaratan', [
            'persyaratan' => PersyaratanData::current(),
            'links' => ['schedule' => $urls['situs.jadwal'] ?? null, 'qna' => $urls['situs.tanya-jawab'] ?? null],
        ]);
    }
}
