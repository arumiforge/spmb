import { Head, usePage } from '@inertiajs/react';
import { useMemo, useRef, useState } from 'react';

import { Highlight, PageSearch } from '@/components/public/PageSearch';
import { EmptyState } from '@/components/spmb/EmptyState';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { highlight, queryWords } from '@/lib/page-search';
import { cn } from '@/lib/utils';
import { type Crumb, PublicCrumbs } from '@modules/Pendaftaran/Pages/daftar/PublicCrumbs';
// Shared with Tanya Jawab; a candidate for resources/js/hooks.
import { useActiveSection } from '@modules/Situs/Pages/tanya-jawab/use-active-section';

import { filterSections, indexSections, splitAround } from './panduan/filter';
import { GuideContents } from './panduan/GuideContents';
import { guideProse } from './panduan/prose';
import type { PanduanShowProps } from './panduan/types';

/**
 * /panduan/<halaman>: one public guide (applicants and parents, D-097), cut into sections at its headings, with
 * a contents list (sticky beside the text from lg, folded on phones), an in-page search over the sections and the
 * committee's WhatsApp. Rendered on the server (D-142); the search and the section in view run in the browser.
 * The section HTML comes from the trusted Markdown files in the repository (GuideBuilder). Props:
 * panduan/types.ts (PanduanShowProps).
 */
export default function Show() {
    const { guide, others, help, links } = usePage<PanduanShowProps>().props;
    const t = useT();
    const [query, setQuery] = useState('');
    const phoneContents = useRef<HTMLDetailsElement>(null);

    const sections = guide.sections;
    const index = useMemo(() => indexSections(sections), [sections]);
    const words = useMemo(() => queryWords(query), [query]);
    const searching = words.length > 0;
    const shown = useMemo(() => (searching ? filterSections(index, words) : null), [index, words, searching]);
    const active = useActiveSection(useMemo(() => sections.map((section) => section.id), [sections]));

    const crumbs: Crumb[] = [{ label: t('App.home'), url: links.home }];
    if (links.index) {
        crumbs.push({ label: t('Panduan.title'), url: links.index });
    }
    crumbs.push({ label: guide.title });

    const hasContent = sections.length > 0 || guide.intro !== '';
    const [helpBefore, helpAfter] = splitAround(t('Panduan.help'));

    const otherGuides = others.length > 0 && (
        <nav aria-labelledby="panduan-lain" data-testid="guide-others">
            <h2 id="panduan-lain" className="mb-2 px-3 text-sm font-semibold text-muted-foreground">
                {t('Panduan.otherGuides')}
            </h2>
            <ul className="flex flex-col gap-0.5">
                {others.map((other) => (
                    <li key={other.slug}>
                        <a
                            href={other.url}
                            className="flex min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-primary outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            <Icon name="book-open-01" className="size-4" />
                            <bdi>{other.title}</bdi>
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );

    return (
        <PublicLayout>
            <Head title={guide.title} />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <div className="flex flex-col gap-4">
                    <PublicCrumbs items={crumbs} />
                    <header className="flex max-w-3xl flex-col gap-2">
                        <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">
                            <bdi>{guide.title}</bdi>
                        </h1>
                        {guide.description && <p className="text-lg text-muted-foreground">{guide.description}</p>}
                    </header>
                </div>

                <div
                    className={cn(
                        'grid gap-8',
                        (sections.length > 0 || others.length > 0) && 'lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-12',
                    )}
                >
                    {(sections.length > 0 || others.length > 0) && (
                        <aside className="flex flex-col gap-6 lg:sticky lg:top-24 lg:max-h-[calc(100dvh-7rem)] lg:self-start lg:overflow-y-auto">
                            {sections.length > 0 && (
                                <>
                                    {/* Phones and tablets: folded, so the text starts near the top. */}
                                    <details
                                        ref={phoneContents}
                                        className="group rounded-xl border bg-card lg:hidden"
                                        data-testid="guide-contents-phone"
                                    >
                                        <summary className="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl px-4 py-2 font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 [&::-webkit-details-marker]:hidden">
                                            <Icon name="menu-01" className="size-5 text-muted-foreground" />
                                            <span className="flex-1">{t('Panduan.contents')}</span>
                                            <Icon
                                                name="arrow-down-01-round"
                                                className="size-5 text-muted-foreground group-open:rotate-180 motion-safe:transition-transform"
                                            />
                                        </summary>
                                        <nav aria-label={t('Panduan.contents')} className="px-1 pb-2">
                                            <GuideContents
                                                sections={sections}
                                                shown={shown}
                                                active={active}
                                                onNavigate={() => phoneContents.current?.removeAttribute('open')}
                                            />
                                        </nav>
                                    </details>
                                    {/* From lg: beside the text, the section in view highlighted. */}
                                    <nav
                                        aria-labelledby="daftar-isi"
                                        className="hidden lg:block"
                                        data-testid="guide-contents"
                                    >
                                        <h2
                                            id="daftar-isi"
                                            className="mb-2 px-3 text-sm font-semibold text-muted-foreground"
                                        >
                                            {t('Panduan.contents')}
                                        </h2>
                                        <GuideContents sections={sections} shown={shown} active={active} />
                                    </nav>
                                </>
                            )}
                            {otherGuides}
                        </aside>
                    )}

                    <div className="flex min-w-0 flex-col gap-8">
                        {sections.length > 0 && (
                            <PageSearch
                                value={query}
                                onValueChange={setQuery}
                                label={t('Panduan.searchLabel')}
                                hint={t('Panduan.searchHint')}
                                clearLabel={t('Panduan.searchClear')}
                                count={shown === null ? null : shown.size}
                                found={(n) => t('Panduan.searchFound', { n, 0: n })}
                                none={t('Panduan.searchNone')}
                            />
                        )}

                        {hasContent ? (
                            <div className="flex flex-col gap-10" data-testid="guide-text">
                                {guide.intro !== '' && (
                                    <div
                                        className={guideProse}
                                        hidden={searching}
                                        data-testid="guide-intro"
                                        dangerouslySetInnerHTML={{ __html: guide.intro }}
                                    />
                                )}
                                {sections.map((section) => (
                                    <section
                                        key={section.id}
                                        id={section.id}
                                        aria-labelledby={`${section.id}-judul`}
                                        className="scroll-mt-24"
                                        hidden={shown !== null && !shown.has(section.id)}
                                    >
                                        <h2
                                            id={`${section.id}-judul`}
                                            className="mb-4 text-xl font-semibold tracking-tight text-balance sm:text-2xl"
                                        >
                                            <Highlight segments={highlight(section.title, words)} />
                                        </h2>
                                        <div
                                            className={guideProse}
                                            dangerouslySetInnerHTML={{ __html: section.html }}
                                        />
                                    </section>
                                ))}
                            </div>
                        ) : (
                            <EmptyState
                                icon="book-open-01"
                                className="rounded-xl border bg-card"
                                title={t('Panduan.empty')}
                                data-testid="guide-empty"
                            />
                        )}

                        {help && (
                            <p
                                className="flex items-start gap-3 rounded-xl border bg-card p-4 sm:p-5"
                                data-testid="guide-help"
                            >
                                <Icon name="whatsapp" className="mt-0.5 size-5 shrink-0 text-primary" />
                                <span>
                                    {helpBefore}
                                    <a
                                        href={help.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="font-medium text-primary underline underline-offset-4"
                                    >
                                        <bdi dir="ltr">{help.whatsapp}</bdi>
                                        <span className="sr-only"> {t('App.opensNewTab')}</span>
                                    </a>
                                    {helpAfter}
                                </span>
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
