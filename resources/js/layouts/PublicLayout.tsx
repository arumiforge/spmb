import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { defaultChrome } from '@/components/public/default-chrome';
import { HomePopup } from '@/components/public/HomePopup';
import { LanguageSuggestion } from '@/components/public/LanguageSuggestion';
import { NewsTicker } from '@/components/public/NewsTicker';
import { SeoHead } from '@/components/public/SeoHead';
import { SiteFooter } from '@/components/public/SiteFooter';
import { SiteHeader } from '@/components/public/SiteHeader';
import { TopBar } from '@/components/public/TopBar';
import type { PublicPageProps, SiteChrome } from '@/components/public/types';
import { Toaster } from '@/components/spmb/Toaster';
import { useT } from '@/lib/i18n';
import { useDocumentLanguage } from '@/lib/locale';

/**
 * Shell of the public website (D-137, D-142): top bar, sticky navbar (a sheet menu below lg), the offer to
 * continue in a remembered language, the news ticker, the page, the footer and the home popup. Rendered on the
 * server for SSR pages, so it reads only props during render (no window or localStorage outside effects).
 * The chrome comes from the `chrome` argument (a page with its own menu, like the portal's front page), else the
 * optional `site` prop, else defaultChrome(); labels from the App and Publik language groups. Direction: `dir` on <html> (root view, then useDocumentLanguage), and on the wrapper for SSR.
 * Use logical classes only (ms-/me-/ps-/pe-/start-/end-), so RTL needs no extra styles.
 */
export default function PublicLayout({ children, chrome }: { children: ReactNode; chrome?: SiteChrome }) {
    const page = usePage<PublicPageProps>();
    const t = useT();
    const { locale, dir } = useDocumentLanguage();
    const site = chrome ?? page.props.site ?? defaultChrome(page.props, page.url, t);

    return (
        <div
            lang={locale}
            dir={dir}
            data-shell="public"
            className="flex min-h-svh flex-col bg-background text-foreground"
        >
            <SeoHead />
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-background focus:px-4 focus:py-2 focus:text-primary focus:shadow"
            >
                {t.or('App.skipToContent', 'Langsung ke isi halaman')}
            </a>
            <TopBar site={site} />
            <SiteHeader site={site} />
            <LanguageSuggestion />
            {site.ticker && <NewsTicker ticker={site.ticker} />}
            <main id="main" className="flex-1">
                {children}
            </main>
            <SiteFooter site={site} />
            {site.popup && <HomePopup popup={site.popup} />}
            <Toaster />
        </div>
    );
}
