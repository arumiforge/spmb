<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support;

/**
 * The `site` page prop of every public page (D-235): menu, register button, logos, contacts, social links, footer
 * links, news ticker, popup and visitor counter, in the shape of `SiteChrome` (resources/js/components/public/
 * types.ts). Shared by SitusServiceProvider for public requests only, so R11's public pages get it too.
 */
final class SiteChrome
{
    /** Null until the chrome is built from the school's data: the layout then falls back to defaultChrome(). */
    public function data(): null
    {
        return null;
    }
}
