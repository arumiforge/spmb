import { Head, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

/** `whatsapp`: wa.me digits for visitors (never for signed-in staff), empty without a number. */
type ErrorProps = PageProps<{ status: 403 | 404 | 500; whatsapp?: string }>;

const pages: Record<ErrorProps['status'], { icon: IconName; title: string; text: string }> = {
    403: { icon: 'square-lock-02:rounded-bulk', title: 'App.deniedTitle', text: 'App.deniedText' },
    404: { icon: 'search-remove:rounded-bulk', title: 'App.notFoundTitle', text: 'App.notFoundText' },
    500: { icon: 'alert-02:rounded-bulk', title: 'App.serverErrorTitle', text: 'App.serverErrorText' },
};

/** The guide for whoever sees the page: the staff guide in the dashboard, the public guide for visitors. */
function guideUrl(urls: ErrorProps['urls'], staff: boolean): string {
    return `${(staff ? urls.dashboard : urls.home).replace(/\/+$/, '')}/panduan`;
}

/**
 * Error page for Inertia visits (403, 404, 500; App\Controllers\Errors::inertia). Self-contained and
 * centred, without the shell, so it still works when the menu or settings are the problem. Full page
 * loads keep the PHP error pages.
 */
export default function ErrorPage() {
    const { status, auth, urls, whatsapp, features } = usePage<ErrorProps>().props;
    const t = useT();
    const page = pages[status] ?? pages[500];
    const staff = auth.user !== null;
    const guide = (features ?? []).includes('Panduan');

    return (
        <main className="flex min-h-svh items-center justify-center bg-background px-4 py-10">
            <Head title={t(page.title)} />
            <div className="flex max-w-md flex-col items-center gap-4 text-center">
                <Icon name={page.icon} className="size-16 text-primary" />
                <p className="text-sm font-medium text-muted-foreground tabular-nums">{status}</p>
                <h1 className="text-2xl font-semibold tracking-tight">{t(page.title)}</h1>
                <p className="text-muted-foreground">{t(page.text)}</p>
                <div className="mt-2 flex flex-wrap justify-center gap-2">
                    <Button asChild>
                        <a href={staff ? urls.dashboard : urls.home}>
                            <Icon name="home-01" />
                            {t(staff ? 'App.backDashboard' : 'App.backHome')}
                        </a>
                    </Button>
                    {status === 500 ? (
                        <Button variant="outline" onClick={() => window.location.reload()}>
                            <Icon name="refresh" />
                            {t('App.reload')}
                        </Button>
                    ) : (
                        <Button variant="outline" onClick={() => window.history.back()}>
                            <Icon name="arrow-left-01-round" flipRtl />
                            {t('App.back')}
                        </Button>
                    )}
                    {guide && (
                        <Button variant="outline" asChild>
                            <a href={guideUrl(urls, staff)}>
                                <Icon name="book-open-01" />
                                {t('App.readGuide')}
                            </a>
                        </Button>
                    )}
                    {!staff && whatsapp && (
                        <Button variant="outline" asChild>
                            <a href={`https://wa.me/${whatsapp}`} rel="noopener">
                                <Icon name="whatsapp" />
                                {t('App.contactWhatsapp')}
                            </a>
                        </Button>
                    )}
                </div>
            </div>
        </main>
    );
}
