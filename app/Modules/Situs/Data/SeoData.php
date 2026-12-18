<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The `seo` page prop of public pages (App\Modules\Situs\Support\PageSeo; D-149, D-235), rendered into the head by
 * resources/js/components/public/SeoHead.tsx so server-side rendering outputs it.
 */
#[TypeScript]
final class SeoData extends Data
{
    /**
     * @param  list<string>  $ogLocaleAlternates
     * @param  list<SeoAlternateData>  $alternates
     * @param  list<string>  $jsonLd
     */
    public function __construct(
        /** Page title for `<title>` (the layout adds the school name); empty on the home page without its own title. */
        public string $title,
        /** Full title for link previews (Open Graph, Twitter). */
        public string $shareTitle,
        public ?string $description,
        /** Absolute URL of the page on the school's primary domain, without query. */
        public string $canonical,
        /** `index, follow` in production on the school's primary domain (or the central host), else `noindex, nofollow`. */
        public string $robots,
        public string $siteName,
        /** Open Graph locale of the page, e.g. `id_ID`. */
        public string $ogLocale,
        public array $ogLocaleAlternates,
        public array $alternates,
        /** Absolute URL of the share image; null on the central host (no school, no share image). */
        public ?string $image,
        public string $imageAlt,
        public int $imageWidth,
        public int $imageHeight,
        /** JSON-LD documents, already encoded and safe inside a script tag. */
        public array $jsonLd,
    ) {}
}
