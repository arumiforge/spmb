import { Link, usePage } from '@inertiajs/react';
import { type ReactNode, useMemo, useState } from 'react';

import { Highlight, PageSearch } from '@/components/public/PageSearch';
import { EmptyState } from '@/components/spmb/EmptyState';
import { Badge } from '@/components/ui/badge';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { highlight, matchesAll, queryWords, searchText } from '@/lib/page-search';
import { cn } from '@/lib/utils';

import { excerpt } from './search';
import type { PanduanAdminIndexProps, ReadableGuide } from './types';

interface Hit {
    guide: ReadableGuide;
    id: string;
    title: string;
    excerpt: string;
}

/**
 * Dashboard → Panduan (D-097): the guides of the user's own roles first (Super Admin also reads every other staff
 * guide), a search across the text of all of them with links straight to the matching sections, the staff guides
 * of other roles listed without a link, and the public guide for applicants and parents.
 */
export default function Index() {
    const { guides, locked, public: publicGuides } = usePage<PanduanAdminIndexProps>().props;
    const t = useT();
    const [query, setQuery] = useState('');

    const words = useMemo(() => queryWords(query), [query]);
    const index = useMemo(
        () =>
            guides.flatMap((guide) =>
                guide.sections.map((section) => ({ guide, section, text: searchText(section.title, section.text) })),
            ),
        [guides],
    );
    const hits: Hit[] | null = useMemo(
        () =>
            words.length === 0
                ? null
                : index
                      .filter((entry) => matchesAll(entry.text, words))
                      .map(({ guide, section }) => ({
                          guide,
                          id: section.id,
                          title: section.title,
                          excerpt: excerpt(section.text, words),
                      })),
        [index, words],
    );

    const mine = guides.filter((guide) => guide.mine);
    const more = guides.filter((guide) => !guide.mine);
    const searchable = index.length > 0;

    return (
        <div className="flex flex-col gap-8">
            {guides.length === 0 && (
                <EmptyState
                    className="rounded-xl border bg-card"
                    icon="book-open-01"
                    title={t('Panduan.noGuideTitle')}
                    description={t('Panduan.noGuideText')}
                    data-testid="panduan-empty"
                />
            )}

            {searchable && (
                <PageSearch
                    className="max-w-2xl"
                    value={query}
                    onValueChange={setQuery}
                    label={t('Panduan.searchAllLabel')}
                    hint={t('Panduan.searchAllHint')}
                    clearLabel={t('Panduan.searchClear')}
                    count={hits === null ? null : hits.length}
                    found={(n) => t('Panduan.searchAllFound', { n, 0: n })}
                    none={t('Panduan.searchAllNone')}
                />
            )}

            {hits !== null ? (
                hits.length > 0 && (
                    <section aria-labelledby="hasil-cari" data-testid="panduan-hasil">
                        <h2 id="hasil-cari" className="sr-only">
                            {t('Panduan.resultsTitle')}
                        </h2>
                        <ul className="flex max-w-3xl flex-col gap-3">
                            {hits.map((hit) => (
                                <li key={`${hit.guide.slug}-${hit.id}`}>
                                    <Link
                                        href={`${hit.guide.url}#${hit.id}`}
                                        className="flex flex-col gap-1 rounded-xl border bg-card p-4 outline-none hover:border-primary/40 hover:bg-muted/40 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    >
                                        <span className="text-sm text-muted-foreground">
                                            <bdi>{hit.guide.title}</bdi>
                                        </span>
                                        <span className="font-semibold text-primary">
                                            <Highlight segments={highlight(hit.title, words)} />
                                        </span>
                                        {hit.excerpt !== '' && (
                                            <span className="text-sm text-foreground/80">
                                                <Highlight segments={highlight(hit.excerpt, words)} />
                                            </span>
                                        )}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )
            ) : (
                <>
                    {mine.length > 0 && (
                        <GuideGroup id="panduan-saya" title={t('Panduan.mineTitle')}>
                            {mine.map((guide) => (
                                <GuideCard key={guide.slug} guide={guide} />
                            ))}
                        </GuideGroup>
                    )}
                    {more.length > 0 && (
                        <GuideGroup id="panduan-lain" title={t('Panduan.moreTitle')}>
                            {more.map((guide) => (
                                <GuideCard key={guide.slug} guide={guide} />
                            ))}
                        </GuideGroup>
                    )}
                    {locked.length > 0 && (
                        <GuideGroup
                            id="panduan-terkunci"
                            title={t('Panduan.lockedTitle')}
                            note={t('Panduan.lockedNote')}
                        >
                            {locked.map((guide) => (
                                <li key={guide.slug}>
                                    <div
                                        className="flex h-full items-start gap-4 rounded-xl border border-dashed bg-muted/30 p-5"
                                        data-testid={`terkunci-${guide.slug}`}
                                    >
                                        <Icon
                                            name="lock-key"
                                            className="mt-0.5 size-6 shrink-0 text-muted-foreground"
                                        />
                                        <span className="flex min-w-0 flex-col gap-1">
                                            <span className="font-semibold">{guide.title}</span>
                                            <span className="text-sm text-muted-foreground">{guide.description}</span>
                                            <Badge variant="outline" className="mt-1 self-start">
                                                {t('Panduan.lockedBadge')}
                                            </Badge>
                                        </span>
                                    </div>
                                </li>
                            ))}
                        </GuideGroup>
                    )}
                    {publicGuides.length > 0 && (
                        <GuideGroup id="panduan-umum" title={t('Panduan.forPublic')} note={t('Panduan.forApplicants')}>
                            {publicGuides.map((guide) => (
                                <li key={guide.slug}>
                                    <a href={guide.url} className={cardLink}>
                                        <Icon
                                            name={guide.icon as IconName}
                                            className="mt-0.5 size-6 shrink-0 text-primary"
                                        />
                                        <span className="flex min-w-0 flex-col gap-1">
                                            <span className="font-semibold group-hover:text-primary">
                                                {guide.title}
                                            </span>
                                            <span className="text-sm text-muted-foreground">{guide.description}</span>
                                        </span>
                                    </a>
                                </li>
                            ))}
                        </GuideGroup>
                    )}
                </>
            )}
        </div>
    );
}

const cardLink =
    'group flex h-full items-start gap-4 rounded-xl border bg-card p-5 outline-none hover:border-primary/40 hover:shadow-sm focus-visible:ring-[3px] focus-visible:ring-ring/50 motion-safe:transition-shadow';

function GuideGroup({ id, title, note, children }: { id: string; title: string; note?: string; children: ReactNode }) {
    return (
        <section aria-labelledby={id} className="flex flex-col gap-3" data-testid={id}>
            <div className="flex flex-col gap-1">
                <h2 id={id} className="text-lg font-semibold">
                    {title}
                </h2>
                {note && <p className="max-w-3xl text-sm text-muted-foreground">{note}</p>}
            </div>
            <ul className={cn('grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3')}>{children}</ul>
        </section>
    );
}

function GuideCard({ guide }: { guide: ReadableGuide }) {
    const t = useT();

    return (
        <li>
            <Link href={guide.url} className={cardLink} data-testid={`panduan-${guide.slug}`}>
                <Icon name={guide.icon as IconName} className="mt-0.5 size-6 shrink-0 text-primary" />
                <span className="flex min-w-0 flex-1 flex-col gap-1">
                    <span className="font-semibold group-hover:text-primary">{guide.title}</span>
                    <span className="text-sm text-muted-foreground">{guide.description}</span>
                    {guide.sections.length > 0 && (
                        <span className="mt-1 text-xs text-muted-foreground">
                            {t('Panduan.sectionsCount', [guide.sections.length])}
                        </span>
                    )}
                </span>
                <Icon
                    name="arrow-right-01-round"
                    flipRtl
                    className="mt-0.5 size-5 shrink-0 text-muted-foreground group-hover:text-primary"
                />
            </Link>
        </li>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
