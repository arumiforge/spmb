import { Head, usePage } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { PublicCrumbs } from '@modules/Pendaftaran/Pages/daftar/PublicCrumbs';

import { bodyClass } from './pengumuman/body';
import type { PublikPengumumanDetailProps } from './pengumuman/types';

/**
 * /pengumuman/<slug> (also /en/… and /ar/…): one visible announcement, its date and its text (safe HTML from the
 * server). A result announcement adds a pointer to Cek Status, where each family sees its own result; the page
 * itself never shows names or results. Props: pengumuman/types.ts (PublikPengumumanDetailProps).
 */
export default function PublikPengumumanDetail() {
    const { announcement, links } = usePage<PublikPengumumanDetailProps>().props;
    const t = useT();
    const listTitle = t('PengumumanPublik.title');

    return (
        <PublicLayout>
            <Head title={announcement.title} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <PublicCrumbs
                    items={[
                        { label: t('App.home'), url: links.home },
                        { label: listTitle, url: links.list },
                        { label: announcement.title },
                    ]}
                />
                <article className="flex flex-col gap-6">
                    <header className="flex flex-col gap-3">
                        <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <Icon name="calendar-03" className="size-4" />
                            <time dateTime={announcement.isoDate}>
                                {t('PengumumanPublik.publishedOn', [announcement.date])}
                            </time>
                            {announcement.kind === 'result' && (
                                <Badge variant="secondary">{t('PengumumanPublik.kindResult')}</Badge>
                            )}
                        </div>
                        <h1
                            dir="auto"
                            className="text-3xl font-bold tracking-tight text-balance [overflow-wrap:anywhere] sm:text-4xl"
                        >
                            <bdi>{announcement.title}</bdi>
                        </h1>
                    </header>
                    <div dir="auto" className={bodyClass} dangerouslySetInnerHTML={{ __html: announcement.html }} />

                    {announcement.kind === 'result' && links.checkStatus && (
                        <aside
                            className="flex flex-col gap-3 rounded-xl border bg-muted/40 p-5 sm:flex-row sm:items-center sm:justify-between"
                            data-testid="result-hint"
                        >
                            <p className="text-sm">{t('PengumumanPublik.resultHint')}</p>
                            <Button asChild className="self-start sm:self-auto">
                                <a href={links.checkStatus}>
                                    <Icon name="search" />
                                    {t('PengumumanPublik.checkStatus')}
                                </a>
                            </Button>
                        </aside>
                    )}
                </article>

                <a
                    href={links.list}
                    className="inline-flex items-center gap-1 self-start font-medium text-primary underline-offset-4 hover:underline"
                >
                    <Icon name="arrow-left-01-round" className="size-4 rtl:-scale-x-100" />
                    {t('PengumumanPublik.allNews')}
                </a>
            </div>
        </PublicLayout>
    );
}
