<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Share image of the school (`situs.gambar-bagikan`, Open Graph; D-149, D-235), built from the branding and cached in
 * the school's storage. Placeholder until wave 1.
 */
final class ShareImageController
{
    public function __invoke(): never
    {
        throw new NotFoundHttpException;
    }
}
