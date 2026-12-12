import { Toaster } from '@/components/spmb/Toaster';
import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AsistenWidget } from '@/components/public/AsistenWidget';
import { HomePopup } from '@/components/public/HomePopup';
import { LanguageSuggestion } from '@/components/public/LanguageSuggestion';
import { NewsTicker } from '@/components/public/NewsTicker';
import { SiteFooter } from '@/components/public/SiteFooter';
import { SiteHeader } from '@/components/public/SiteHeader';
import { TopBar } from '@/components/public/TopBar';
import type { PublicPageProps } from '@/components/public/types';
import { useT } from '@/lib/i18n';

/**
 * Shell of the public website (D-137, D-142): top bar, sticky navbar (a sheet menu below lg), the offer to
 * return to a remembered language, the news ticker, the page, the footer, the home popup and the "Tanya
 * Asisten" widget (D-110). Rendered on the server for SSR pages, so it reads only props during render (no
 * window or localStorage outside effects).
 * The chrome comes from the `site` prop (App\Libraries\Inertia\PublicProps); labels from the App and Publik
 * language files, which the page declares with `lang: PublicProps::lang()`. RTL comes from `dir` on <html>.
 */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { site } = usePage<PublicPageProps>().props;
    const t = useT();

    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-background focus:px-4 focus:py-2 focus:text-primary focus:shadow"
            >
                {t('App.skipToContent')}
            </a>
            <TopBar site={site} />
            <SiteHeader site={site} />
            {site.suggestion && <LanguageSuggestion suggestion={site.suggestion} />}
            {site.ticker && <NewsTicker ticker={site.ticker} />}
            <main id="main" className="flex-1">
                {children}
            </main>
            <SiteFooter site={site} />
            {site.popup && <HomePopup popup={site.popup} />}
            {site.asisten && <AsistenWidget asisten={site.asisten} />}
            <Toaster />
        </div>
    );
}
