import { Head, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Icon, type IconName } from '@/icons/Icon';
import { type TFunction, useT } from '@/lib/i18n';
import { useDocumentLanguage } from '@/lib/locale';
import { localized } from '@/lib/route';
import type { PageProps } from '@/types';

export type ErrorStatus = 403 | 404 | 419 | 429 | 500 | 503;

type Next = 'back' | 'reload';

/**
 * Per status: icon, what to offer next, and plain Indonesian fallbacks for when the Error group has no line yet.
 * Texts tell the visitor what happened and what to do, never a technical cause.
 */
const STATUSES: Record<ErrorStatus, { icon: IconName; next: Next; legacy?: string; title: string; text: string }> = {
    403: {
        icon: 'square-lock-02:rounded-bulk',
        next: 'back',
        legacy: 'denied',
        title: 'Anda belum bisa membuka halaman ini',
        text: 'Halaman ini hanya untuk petugas dengan izin tertentu. Kalau Anda perlu membukanya, hubungi panitia.',
    },
    404: {
        icon: 'search-remove:rounded-bulk',
        next: 'back',
        legacy: 'notFound',
        title: 'Halaman tidak ditemukan',
        text: 'Alamatnya mungkin salah ketik, atau halamannya sudah dipindah.',
    },
    419: {
        icon: 'time-quarter-pass:rounded-bulk',
        next: 'reload',
        title: 'Halaman sudah terlalu lama terbuka',
        text: 'Demi keamanan, muat ulang halaman ini lalu coba lagi. Isian yang belum tersimpan mungkin perlu diisi ulang.',
    },
    429: {
        icon: 'timer-02',
        next: 'back',
        title: 'Terlalu banyak percobaan',
        text: 'Tunggu sekitar satu menit, lalu coba lagi.',
    },
    500: {
        icon: 'alert-02:rounded-bulk',
        next: 'reload',
        legacy: 'serverError',
        title: 'Ada kendala di sistem kami',
        text: 'Ini bukan kesalahan Anda. Coba lagi beberapa saat lagi.',
    },
    503: {
        icon: 'wrench-01:rounded-bulk',
        next: 'reload',
        title: 'Sedang ada perbaikan sebentar',
        text: 'Kami sedang memperbarui sistem. Silakan coba lagi beberapa menit lagi.',
    },
};

/** `Error.<status>.title`, then the older `App.<legacy>Title` line, then the built-in text. */
function line(t: TFunction, status: ErrorStatus, part: 'title' | 'text'): string {
    const fallback = STATUSES[status][part];
    const legacy = STATUSES[status].legacy;
    const legacyKey = legacy ? `App.${legacy}${part === 'title' ? 'Title' : 'Text'}` : null;

    return t.or(`Error.${status}.${part}`, legacyKey ? t.or(legacyKey, fallback) : fallback);
}

function errorStatus(value: unknown): ErrorStatus {
    const status = Number(value);

    return status in STATUSES ? (status as ErrorStatus) : 500;
}

/**
 * Friendly error page for 403, 404, 419, 429, 500 and 503 (the server renders `Error` with a `status` prop).
 * Offers the way home (or to the dashboard for signed-in staff), back or reload, and the guide.
 */
export default function ErrorPage() {
    const { status: rawStatus, auth, urls, locale } = usePage<PageProps<{ status: number }>>().props;
    const t = useT();
    useDocumentLanguage();

    const status = errorStatus(rawStatus);
    const { icon, next } = STATUSES[status];
    const staff = auth?.user != null;
    const title = line(t, status, 'title');
    const home = staff ? urls.dashboard : localized(urls.home, locale);

    return (
        <main className="flex min-h-svh items-center justify-center bg-background px-4 py-10 text-foreground">
            <Head title={title} />
            <div className="flex max-w-md flex-col items-center gap-4 text-center">
                <Icon name={icon} className="size-16 text-primary" />
                <p className="text-sm font-medium text-muted-foreground tabular-nums">
                    {t.or('Error.code', 'Kode {0}', [status])}
                </p>
                <h1 className="text-2xl font-semibold tracking-tight text-balance">{title}</h1>
                <p className="text-muted-foreground">{line(t, status, 'text')}</p>
                <div className="mt-2 flex flex-wrap justify-center gap-2">
                    <Button asChild>
                        <a href={home}>
                            <Icon name="home-01" />
                            {staff
                                ? t.or('App.backDashboard', 'Kembali ke Dasbor')
                                : t.or('Error.backHome', 'Kembali ke Beranda')}
                        </a>
                    </Button>
                    {next === 'reload' ? (
                        <Button variant="outline" onClick={() => window.location.reload()}>
                            <Icon name="refresh" />
                            {t.or('Error.reload', 'Muat ulang')}
                        </Button>
                    ) : (
                        <Button variant="outline" onClick={() => window.history.back()}>
                            <Icon name="arrow-left-01-round" flipRtl />
                            {t.or('Error.back', 'Kembali')}
                        </Button>
                    )}
                    {urls.guide && (
                        <Button variant="outline" asChild>
                            <a href={urls.guide}>
                                <Icon name="book-open-01" />
                                {t.or('Error.readGuide', 'Baca Panduan')}
                            </a>
                        </Button>
                    )}
                </div>
            </div>
        </main>
    );
}
