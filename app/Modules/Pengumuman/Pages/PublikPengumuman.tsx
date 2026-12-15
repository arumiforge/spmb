import { Head, usePage } from '@inertiajs/react';

import { EmptyState } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { PublicCrumbs } from '@modules/Pendaftaran/Pages/daftar/PublicCrumbs';

import type { PublikPengumumanProps } from './pengumuman/types';

/**
 * /pengumuman (also /en/… and /ar/…): the visible announcements, newest publish time first, ten a page, each with
 * its date, a short excerpt and a link to the whole text. Rendered on the server (D-142); the page links are plain
 * links, so everything works without JavaScript. Props: pengumuman/types.ts (PublikPengumumanProps).
 */
export default function PublikPengumuman() {
    const { announcements, pagination, academicYear, links } = usePage<PublikPengumumanProps>().props;
    const t = useT();
    const title = t('PengumumanPublik.title');

    return (
        <PublicLayout>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <div className="flex flex-col gap-4">
                    <PublicCrumbs items={[{ label: t('App.home'), url: links.home }, { label: title }]} />
                    <header className="flex flex-col gap-2">
                        <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{title}</h1>
                        {academicYear && (
                            <p className="font-medium text-primary">
                                {t('PengumumanPublik.academicYear', [academicYear])}
                            </p>
                        )}
                        <p className="text-lg text-muted-foreground">{t('PengumumanPublik.intro')}</p>
                    </header>
                </div>

                {announcements.length === 0 ? (
                    <EmptyState
                        icon="megaphone-01"
                        className="rounded-xl border bg-card"
                        title={t('PengumumanPublik.emptyTitle')}
                        description={t('PengumumanPublik.emptyText')}
                        data-testid="announcements-empty"
                    />
                ) : (
                    <ol className="flex flex-col gap-4" data-testid="announcements">
                        {announcements.map((item) => (
                            <li key={item.slug}>
                                <article className="flex flex-col gap-3 rounded-xl border bg-card p-5 sm:p-6">
                                    <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                        <Icon name="calendar-03" className="size-4" />
                                        <time dateTime={item.isoDate}>
                                            {t('PengumumanPublik.publishedOn', [item.date])}
                                        </time>
                                        {item.kind === 'result' && (
                                            <Badge variant="secondary">{t('PengumumanPublik.kindResult')}</Badge>
                                        )}
                                    </div>
                                    <h2
                                        dir="auto"
                                        className="text-xl font-semibold text-balance [overflow-wrap:anywhere] sm:text-2xl"
                                    >
                                        <a href={item.url} className="hover:underline">
                                            <bdi>{item.title}</bdi>
                                        </a>
                                    </h2>
                                    {item.excerpt && (
                                        <p dir="auto" className="[overflow-wrap:anywhere] text-muted-foreground">
                                            {item.excerpt}
                                        </p>
                                    )}
                                    <a
                                        href={item.url}
                                        className="inline-flex items-center gap-1 self-start font-medium text-primary underline-offset-4 hover:underline"
                                        aria-label={t('PengumumanPublik.readMoreFor', [item.title])}
                                    >
                                        {t('PengumumanPublik.readMore')}
                                        <Icon name="arrow-right-01-round" className="size-4 rtl:-scale-x-100" />
                                    </a>
                                </article>
                            </li>
                        ))}
                    </ol>
                )}

                {pagination.lastPage > 1 && (
                    <nav
                        aria-label={t('PengumumanPublik.pagination')}
                        className="flex flex-wrap items-center justify-between gap-3"
                    >
                        {pagination.previous ? (
                            <Button asChild variant="outline">
                                <a href={pagination.previous} rel="prev">
                                    <Icon name="arrow-left-01-round" className="rtl:-scale-x-100" />
                                    {t('PengumumanPublik.previous')}
                                </a>
                            </Button>
                        ) : (
                            <span />
                        )}
                        <span className="text-sm text-muted-foreground">
                            {t('PengumumanPublik.pageOf', [pagination.page, pagination.lastPage])}
                        </span>
                        {pagination.next ? (
                            <Button asChild variant="outline">
                                <a href={pagination.next} rel="next">
                                    {t('PengumumanPublik.next')}
                                    <Icon name="arrow-right-01-round" className="rtl:-scale-x-100" />
                                </a>
                            </Button>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </div>
        </PublicLayout>
    );
}
