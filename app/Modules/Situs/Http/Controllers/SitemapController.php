<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Http\Frontend\PublicRoute;
use Illuminate\Http\Response;

/**
 * sitemap.xml of the school host (`situs.sitemap`; D-149, D-235). Placeholder (home page only) until wave 1.
 */
final class SitemapController
{
    public function __invoke(): Response
    {
        $home = e(route(PublicRoute::HOME));
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.$home.'</loc></url></urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
