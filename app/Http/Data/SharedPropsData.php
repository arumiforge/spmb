<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The shared props of every Inertia page (App\Http\Middleware\HandleInertiaRequests shares them key by key).
 * This class is their contract: it is written to resources/js/types/generated.d.ts (`php artisan
 * typescript:transform`) and a test keeps the middleware's keys in step with it.
 */
#[TypeScript]
final class SharedPropsData extends Data
{
    /**
     * @param  list<string>  $can  permission names of the signed-in staff member
     * @param  list<MenuGroupData>  $menu
     * @param  array<string, string>  $errors  validation errors (Inertia)
     * @param  list<LanguageData>  $languages
     * @param  array<string, mixed>  $t  translation groups of this page (App\Http\Frontend\Translations)
     * @param  list<string>  $features  modules switched on for the school
     */
    public function __construct(
        public AuthData $auth,
        public array $can,
        public array $menu,
        public SchoolData $school,
        public array $errors,
        #[LiteralTypeScriptType("'id' | 'en' | 'ar'")]
        public string $locale,
        #[LiteralTypeScriptType("'ltr' | 'rtl'")]
        public string $dir,
        public array $languages,
        public UrlsData $urls,
        #[LiteralTypeScriptType('Record<string, unknown>')]
        public array $t,
        public array $features,
    ) {}
}
