/**
 * The `seo` page prop of public pages (App\Modules\Situs\Support\PageSeo → SeoData, D-149, D-235): title,
 * description, canonical URL, robots, hreflang alternates, Open Graph/Twitter with the share image and JSON-LD
 * (already encoded on the server and safe inside a script tag).
 */
export type PageSeo = App.Modules.Situs.Data.SeoData;

export type SeoAlternate = App.Modules.Situs.Data.SeoAlternateData;
