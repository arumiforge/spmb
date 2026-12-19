<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Modules\Situs\Support\Seo\SeoHost;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * robots.txt of the school host (`situs.robots`; D-149, D-235). Production on the school's primary domain invites
 * search engines in and names the sitemap; staging, test and secondary hosts close everything (`Disallow: /`), so
 * only the real site is found. Staff paths are never listed: naming them would only point at them.
 */
final class RobotsController
{
    public function __invoke(Request $request): Response
    {
        $host = SeoHost::for($request);

        $body = $host->indexable()
            ? "User-agent: *\nAllow: /\n\nSitemap: ".$host->url(route('situs.sitemap', [], false))."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
