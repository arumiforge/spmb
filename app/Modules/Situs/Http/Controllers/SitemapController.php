<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Modules\Situs\Support\Seo\SeoHost;
use App\Modules\Situs\Support\Seo\SitePages;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * sitemap.xml of the school host (`situs.sitemap`; D-149, D-235): the home page and the Situs pages that are on
 * (SitePages), each in every language of the school with its hreflang alternates (`xhtml:link`, plus `x-default`
 * for Indonesian). URLs are on the school's primary domain; nothing of another school is reachable from here.
 */
final class SitemapController
{
    public function __invoke(Request $request, SitePages $pages): Response
    {
        $host = SeoHost::for($request);
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($pages->names() as $name) {
            $paths = SitePages::localizedPaths($name);
            $links = '';

            if (count($paths) > 1) {
                foreach ($paths as $code => $path) {
                    $links .= $this->link($code, $host->url($path));
                }

                if (isset($paths[Locales::DEFAULT])) {
                    $links .= $this->link('x-default', $host->url($paths[Locales::DEFAULT]));
                }
            }

            foreach ($paths as $path) {
                $xml .= '  <url>'."\n".'    <loc>'.e($host->url($path)).'</loc>'."\n".$links.'  </url>'."\n";
            }
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function link(string $hreflang, string $href): string
    {
        return '    <xhtml:link rel="alternate" hreflang="'.e($hreflang).'" href="'.e($href).'"/>'."\n";
    }
}
