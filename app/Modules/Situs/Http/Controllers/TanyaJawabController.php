<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page "Tanya jawab" (`situs.tanya-jawab`): published site_qna_items while `site.qna.enabled` is on (D-072, D-235). Placeholder until wave 1.
 */
final class TanyaJawabController
{
    public function __invoke(): Response
    {
        return Inertia::render('Situs/TanyaJawab');
    }
}
