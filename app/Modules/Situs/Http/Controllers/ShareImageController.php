<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Http\Frontend\SchoolBranding;
use App\Modules\Situs\Support\Seo\ShareImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Share image of the school (`situs.gambar-bagikan`, Open Graph and Twitter; D-149, D-235): the uploaded
 * `school.branding.share_image` (a file on the school's disk, or a redirect to its URL), else a 1200×630 PNG drawn
 * from the branding and kept on the school's disk (ShareImage). The ETag is the hash of the inputs, so link
 * previews and browsers revalidate cheaply and see a change at once.
 */
final class ShareImageController
{
    /** @var array<string, string> */
    private const array CONTENT_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    public function __invoke(Request $request): Response
    {
        $image = ShareImage::current();
        $uploaded = $image->uploaded();

        if ($uploaded !== null && ! SchoolBranding::isBrandingPath($uploaded)) {
            $url = SchoolBranding::assetUrl($uploaded);

            if ($url !== null) {
                return new RedirectResponse($url, 302, ['Cache-Control' => 'public, max-age=3600']);
            }
        }

        $response = new Response;
        $response->setEtag($image->hash());
        $response->setPublic();
        $response->setMaxAge(86400);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        if ($response->isNotModified($request)) {
            return $response;
        }

        $disk = Storage::disk('school');

        if ($uploaded !== null && SchoolBranding::isBrandingPath($uploaded) && $disk->exists($uploaded)) {
            $extension = strtolower(pathinfo($uploaded, PATHINFO_EXTENSION));
            $response->headers->set('Content-Type', self::CONTENT_TYPES[$extension] ?? 'application/octet-stream');

            return $response->setContent((string) $disk->get($uploaded));
        }

        $response->headers->set('Content-Type', 'image/png');

        return $response->setContent($image->png());
    }
}
