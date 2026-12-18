<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support;

use App\Http\Frontend\SchoolBranding;

/**
 * The `seo` page prop of every public page (D-149, D-235): title, description, canonical URL without query,
 * hreflang alternates, Open Graph with the share image, JSON-LD. Shared by SitusServiceProvider for public requests
 * only; rendered by resources/js/components/public/SeoHead.tsx.
 */
final class PageSeo
{
    /**
     * @return array{title: string, description: string|null}
     */
    public function data(): array
    {
        return ['title' => SchoolBranding::current()->data()->name, 'description' => null];
    }
}
