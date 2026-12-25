import { usePage } from '@inertiajs/react';

import type { PublicPageProps } from '@/components/public/types';
import { EmptyState } from '@/components/spmb/EmptyState';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { AnnouncementMeta } from './AnnouncementMeta';

type ListData = App.Modules.Pengumuman.Data.AnnouncementListData;
type Props = PublicPageProps<{ list: ListData }>;

/**
 * /pengumuman (also /en/… and /ar/…): the visible announcements, newest first, ten a page, each with its date, kind,
 * a short excerpt and a link to the whole text. Plain links, so everything works without JavaScript. A result
 * announcement also points to Cek Status; it never shows names or numbers of applicants.
 */
export default function Daftar() {
    const { list } = usePage<Props>().props;
    const t = useT();

    return (
        <PublicLayout>
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <header className="flex max-w-3xl flex-col gap-2">
                    <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">
                        {t.or('PengumumanPublik.title', 'Pengumuman')}
                    </h1>
                    <p className="text-lg text-muted-foreground">
                        {t.or('PengumumanPublik.intro', 'Kabar terbaru dari panitia. Yang paling baru ada di atas.')}
                    </p>
                </header>

                {list.items.length === 0 ? (
                    <EmptyState
                        icon="megaphone-01"
                        className="rounded-xl border bg-card"
                        title={t.or('PengumumanPublik.emptyTitle', 'Belum ada pengumuman')}
                        description={t.or('PengumumanPublik.emptyText', 'Kabar dari panitia akan tampil di sini.')}
                        data-testid="announcements-empty"
                    />
                ) : (
                    <ol className="flex flex-col gap-4" data-testid="announcements">
                        {list.items.map((item) => (
                            <li key={item.slug}>
                                <Item item={item} checkStatusUrl={list.checkStatusUrl} />
                            </li>
                        ))}
                    </ol>
                )}

                {list.lastPage > 1 && <Pages list={list} />}
            </div>
        </PublicLayout>
    );
}

function Item({ item, checkStatusUrl }: { item: ListData['items'][number]; checkStatusUrl: string | null }) {
    const t = useT();

    return (
        <article className="flex flex-col gap-3 rounded-xl border bg-card p-5 sm:p-6">
            <AnnouncementMeta date={item.date} isoDate={item.isoDate} isResult={item.isResult} />
            <h2 dir="auto" className="text-xl font-semibold text-balance [overflow-wrap:anywhere] sm:text-2xl">
                <a href={item.url} className="underline-offset-4 hover:underline">
                    {item.title}
                </a>
            </h2>
            {item.excerpt && (
                <p dir="auto" className="[overflow-wrap:anywhere] text-muted-foreground">
                    {item.excerpt}
                </p>
            )}
            <div className="flex flex-wrap items-center gap-x-6 gap-y-2">
                <a
                    href={item.url}
                    className="inline-flex min-h-11 items-center gap-1 font-medium text-primary underline-offset-4 hover:underline"
                    aria-label={t.or('PengumumanPublik.readMoreFor', 'Baca selengkapnya: {title}', {
                        title: item.title,
                    })}
                >
                    {t.or('PengumumanPublik.readMore', 'Baca selengkapnya')}
                    <Icon name="arrow-right-01-round" className="size-4" flipRtl />
                </a>
                {item.isResult && checkStatusUrl && (
                    <a
                        href={checkStatusUrl}
                        className="inline-flex min-h-11 items-center gap-1.5 font-medium text-primary underline-offset-4 hover:underline"
                    >
                        <Icon name="search" className="size-4" />
                        {t.or('PengumumanPublik.checkStatus', 'Lihat hasil di Cek Status')}
                    </a>
                )}
            </div>
        </article>
    );
}

function Pages({ list }: { list: ListData }) {
    const t = useT();

    return (
        <nav
            aria-label={t.or('PengumumanPublik.pagination', 'Halaman pengumuman')}
            className="grid grid-cols-2 items-center gap-3 sm:grid-cols-[1fr_auto_1fr]"
        >
            <span className="col-span-2 text-center text-sm text-muted-foreground sm:order-2 sm:col-span-1">
                {t.or('PengumumanPublik.pageOf', 'Halaman {page} dari {last}', {
                    page: list.page,
                    last: list.lastPage,
                })}
            </span>
            {list.previousUrl ? (
                <Button asChild variant="outline" className="justify-self-start sm:order-1">
                    <a href={list.previousUrl} rel="prev">
                        <Icon name="arrow-left-01-round" flipRtl />
                        {t.or('PengumumanPublik.previous', 'Sebelumnya')}
                    </a>
                </Button>
            ) : (
                <span className="sm:order-1" />
            )}
            {list.nextUrl && (
                <Button asChild variant="outline" className="justify-self-end sm:order-3">
                    <a href={list.nextUrl} rel="next">
                        {t.or('PengumumanPublik.next', 'Berikutnya')}
                        <Icon name="arrow-right-01-round" flipRtl />
                    </a>
                </Button>
            )}
        </nav>
    );
}
