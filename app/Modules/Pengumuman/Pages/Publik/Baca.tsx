import { usePage } from '@inertiajs/react';

import type { PublicPageProps } from '@/components/public/types';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { AnnouncementMeta } from './AnnouncementMeta';

type Props = PublicPageProps<{ article: App.Modules.Pengumuman.Data.AnnouncementArticleData }>;

/**
 * /pengumuman/<slug> (also /en/… and /ar/…): one visible announcement with its date and text (safe HTML from
 * AnnouncementText on the server). A result announcement adds a pointer to Cek Status, where each family sees its own
 * result; the page itself never shows names or results.
 */
export default function Baca() {
    const { article } = usePage<Props>().props;
    const t = useT();

    return (
        <PublicLayout>
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <a
                    href={article.listUrl}
                    className="inline-flex min-h-11 items-center gap-1 self-start font-medium text-primary underline-offset-4 hover:underline"
                >
                    <Icon name="arrow-left-01-round" className="size-4" flipRtl />
                    {t.or('PengumumanPublik.all', 'Semua pengumuman')}
                </a>

                <article className="flex flex-col gap-6">
                    <header className="flex flex-col gap-3">
                        <AnnouncementMeta date={article.date} isoDate={article.isoDate} isResult={article.isResult} />
                        <h1
                            dir="auto"
                            className="text-3xl font-bold tracking-tight text-balance [overflow-wrap:anywhere] sm:text-4xl"
                        >
                            {article.title}
                        </h1>
                    </header>
                    <div
                        dir="auto"
                        className="guide [overflow-wrap:anywhere]"
                        data-testid="announcement-body"
                        dangerouslySetInnerHTML={{ __html: article.html }}
                    />

                    {article.isResult && article.checkStatusUrl && (
                        <aside
                            className="flex flex-col gap-4 rounded-xl border border-primary/25 bg-primary/5 p-5 sm:flex-row sm:items-center sm:justify-between"
                            data-testid="result-hint"
                        >
                            <p>
                                {t.or(
                                    'PengumumanPublik.resultHint',
                                    'Hasil setiap pendaftar hanya tampil di halaman Cek Status. Siapkan nomor pendaftaran dan tanggal lahir.',
                                )}
                            </p>
                            <Button
                                asChild
                                className="h-auto min-h-11 max-w-full self-start text-center whitespace-normal sm:shrink-0 sm:self-auto"
                            >
                                <a href={article.checkStatusUrl}>
                                    <Icon name="search" />
                                    {t.or('PengumumanPublik.checkStatus', 'Lihat hasil di Cek Status')}
                                </a>
                            </Button>
                        </aside>
                    )}
                </article>
            </div>
        </PublicLayout>
    );
}
