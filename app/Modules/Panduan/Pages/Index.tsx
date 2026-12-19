import { Link, router, usePage } from '@inertiajs/react';
import { type ReactNode, useEffect, useRef, useState } from 'react';

import { Notice } from '@/components/admin/Notice';
import { Highlight, PageSearch } from '@/components/public/PageSearch';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { highlight, queryWords } from '@/lib/page-search';
import type { SharedProps } from '@/types';

import type { GuideCard, PanduanIndexProps } from './types';

const DEBOUNCE_MS = 300;

function Card({ card, open }: { card: GuideCard; open: string }) {
    return (
        <li>
            <Link
                href={card.url}
                data-testid={`panduan-${card.key}`}
                className="flex h-full flex-col gap-2 rounded-lg border bg-card p-4 text-card-foreground shadow-xs transition-colors hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            >
                <span className="flex items-center gap-2 font-semibold">
                    <Icon name="help-circle" className="size-5 shrink-0 text-primary" aria-hidden />
                    {card.label}
                </span>
                <span className="text-sm text-muted-foreground">{card.description}</span>
                <span className="mt-auto pt-1 text-sm font-medium text-primary">{open}</span>
            </Link>
        </li>
    );
}

/**
 * Staff guide index (D-263): one card per own role, a search over every guide the user may read (on the server, so
 * a section of a module that is off is never found) and, for Super Admin, the other roles' guides.
 */
export default function Index() {
    const { own, others, readsEveryRole, query, results } = usePage<SharedProps & PanduanIndexProps>().props;
    const t = useT();
    const [value, setValue] = useState(query);
    const first = useRef(true);
    const words = queryWords(value);

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = window.setTimeout(() => {
            const cari = value.trim();
            router.get(window.location.pathname, cari === '' ? {} : { cari }, {
                only: ['results', 'query'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }, DEBOUNCE_MS);

        return () => window.clearTimeout(timer);
    }, [value]);

    const count = value.trim() === '' || results === null ? null : results.length;

    return (
        <div className="flex flex-col gap-8">
            <section aria-labelledby="panduan-cari" className="flex max-w-2xl flex-col gap-3">
                <h2 id="panduan-cari" className="sr-only">
                    {t('Panduan.searchAll')}
                </h2>
                <PageSearch
                    value={value}
                    onValueChange={setValue}
                    label={t('Panduan.searchAll')}
                    hint={t('Panduan.searchAllHint')}
                    clearLabel={t('Panduan.clear')}
                    count={count}
                    found={(n) => t('Panduan.resultsFound', [n])}
                    none={t('Panduan.resultsNone')}
                />
                {count !== null && results !== null && results.length > 0 && (
                    <ul data-testid="panduan-hasil" className="flex flex-col divide-y rounded-lg border bg-card">
                        {results.map((result) => (
                            <li key={result.url}>
                                <Link
                                    href={result.url}
                                    className="flex flex-col gap-1 p-3 hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring"
                                >
                                    <span className="font-medium text-primary">
                                        <Highlight segments={highlight(result.title, words)} />
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {t('Panduan.resultIn', [`${result.role} · ${result.section}`])}
                                    </span>
                                    <span className="text-sm">
                                        <Highlight segments={highlight(result.excerpt, words)} />
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <section aria-labelledby="panduan-saya-judul" className="flex flex-col gap-3">
                <div>
                    <h2 id="panduan-saya-judul" className="text-lg font-semibold">
                        {t('Panduan.ownTitle')}
                    </h2>
                    <p className="text-sm text-muted-foreground">{t('Panduan.ownIntro')}</p>
                </div>
                {own.length === 0 ? (
                    <Notice tone="info">{t('Panduan.ownEmpty')}</Notice>
                ) : (
                    <ul data-testid="panduan-saya" className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {own.map((card) => (
                            <Card key={card.key} card={card} open={t('Panduan.open')} />
                        ))}
                    </ul>
                )}
                {!readsEveryRole && (
                    <div data-testid="panduan-terkunci">
                        <Notice tone="info">{t('Panduan.locked')}</Notice>
                    </div>
                )}
            </section>

            {others.length > 0 && (
                <section aria-labelledby="panduan-lain-judul" className="flex flex-col gap-3">
                    <div>
                        <h2 id="panduan-lain-judul" className="text-lg font-semibold">
                            {t('Panduan.othersTitle')}
                        </h2>
                        <p className="text-sm text-muted-foreground">{t('Panduan.othersIntro')}</p>
                    </div>
                    <ul data-testid="panduan-lain" className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {others.map((card) => (
                            <Card key={card.key} card={card} open={t('Panduan.open')} />
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
