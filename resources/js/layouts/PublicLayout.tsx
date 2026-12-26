import { usePage } from '@inertiajs/react';
import { type ComponentType, Suspense, type ReactNode, useEffect, useState } from 'react';

import { AsistenWidget } from '@/components/public/AsistenWidget';
import { defaultChrome } from '@/components/public/default-chrome';
import { HomePopup } from '@/components/public/HomePopup';
import { LanguageSuggestion } from '@/components/public/LanguageSuggestion';
import { NewsTicker } from '@/components/public/NewsTicker';
import { SeoHead } from '@/components/public/SeoHead';
import { SiteFooter } from '@/components/public/SiteFooter';
import { SiteHeader } from '@/components/public/SiteHeader';
import { TopBar } from '@/components/public/TopBar';
import type { PublicPageProps, SiteChrome } from '@/components/public/types';
import { useT } from '@/lib/i18n';
import { useDocumentLanguage } from '@/lib/locale';

/**
 * Shell of the public website (D-137, D-142): top bar, sticky navbar (a sheet menu below lg), the offer to
 * continue in a remembered language, the news ticker, the page, Tanya Asisten (optional `asisten` prop), the footer and the home popup. Rendered on the
 * server for SSR pages, so it reads only props during render (no window or localStorage outside effects).
 * The chrome comes from the `chrome` argument (a page with its own menu, like the portal's front page), else the
 * optional `site` prop, else defaultChrome(); labels from the App and Publik language groups. Direction: `dir` on <html> (root view, then useDocumentLanguage), and on the wrapper for SSR.
 * Use logical classes only (ms-/me-/ps-/pe-/start-/end-), so RTL needs no extra styles.
 * Speed on phones: the page and the footer sit in their own Suspense boundaries, so after SSR React hydrates them
 * in short, interruptible steps after the shell instead of in one long task; the toaster loads after the page.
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
                <Suspense>{children}</Suspense>
            </main>
            {page.props.asisten && <AsistenWidget asisten={page.props.asisten} />}
            <Suspense>
                <SiteFooter site={site} />
            </Suspense>
            {site.popup && <HomePopup popup={site.popup} />}
            <LazyToaster />
        </div>
    );
}

/**
 * The toaster (sonner) is not part of the server HTML and is rarely needed on public pages, so its code loads after
 * the page has hydrated. Flash messages still show: the toaster shows the page's flash when it mounts.
 */
function LazyToaster() {
    const [Toaster, setToaster] = useState<ComponentType | null>(null);

    useEffect(() => {
        let active = true;

        void import('@/components/spmb/Toaster').then((module) => {
            if (active) {
                setToaster(() => module.Toaster);
            }
        });

        return () => {
            active = false;
        };
    }, []);

    return Toaster ? <Toaster /> : null;
}
