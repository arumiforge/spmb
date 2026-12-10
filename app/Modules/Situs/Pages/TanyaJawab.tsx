import { Head, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';

import { Highlight, PageSearch } from '@/components/public/PageSearch';
import { EmptyState } from '@/components/spmb/EmptyState';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { highlight, queryWords } from '@/lib/page-search';
import { cn } from '@/lib/utils';
import { PublicCrumbs } from '@modules/Pendaftaran/Pages/daftar/PublicCrumbs';

import type { TanyaJawabProps } from './situs/types';
import { ContactBlock } from './tanya-jawab/ContactBlock';
import { filterQuestions, indexQuestions } from './tanya-jawab/filter';
import { useActiveSection } from './tanya-jawab/use-active-section';

/** Typography of the answers (safe HTML from Situs AnswerRenderer); logical classes for RTL (D-109). */
const answerClass =
    'space-y-3 leading-relaxed text-muted-foreground [&_a]:font-medium [&_a]:text-primary [&_a]:underline [&_a]:underline-offset-4 [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:ps-6 [&_strong]:text-foreground [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:ps-6';

/**
 * /tanya-jawab: published questions grouped by topic (D-072) with an in-page search (D-097), a contents list of
 * the topics and the committee's contact. Rendered on the server (D-142): the answers are native <details>, so
 * they open without JavaScript; the search, the topic in view and opening the question in the address (#…) run in
 * the browser only. Props: situs/types.ts (TanyaJawabProps).
 */
export default function TanyaJawab() {
    const { site, topics, academicYear, links } = usePage<TanyaJawabProps>().props;
    const t = useT();
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState<Record<string, boolean>>({});
    // Answers open before the search started, put back when the box is cleared.
    const before = useRef<Record<string, boolean> | null>(null);

    const index = useMemo(() => indexQuestions(topics), [topics]);
    const words = useMemo(() => queryWords(query), [query]);
    const searching = words.length > 0;
    const result = useMemo(() => filterQuestions(index, words), [index, words]);
    const active = useActiveSection(useMemo(() => topics.map((topic) => topic.slug), [topics]));

    const search = (value: string) => {
        const next = queryWords(value);
        setQuery(value);

        if (next.length === 0) {
            if (before.current) {
                setOpen(before.current);
                before.current = null;
            }

            return;
        }

        // Matching answers open while searching.
        before.current ??= open;
        const opened = { ...before.current };
        filterQuestions(index, next).items.forEach((id) => (opened[id] = true));
        setOpen(opened);
    };

    // A link to one question (#pertanyaan-12) opens it; the toggle event then updates `open`.
    useEffect(() => {
        const openFromHash = () => {
            const id = decodeURIComponent(window.location.hash.slice(1));
            const target = id === '' ? null : document.getElementById(id);
            if (target instanceof HTMLDetailsElement) {
                target.open = true;
            }
        };
        openFromHash();
        window.addEventListener('hashchange', openFromHash);

        return () => window.removeEventListener('hashchange', openFromHash);
    }, []);

    const title = t('SitusPublik.tanyaJawab.title');

    return (
        <PublicLayout>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <div className="flex flex-col gap-4">
                    <PublicCrumbs items={[{ label: t('App.home'), url: links.home }, { label: title }]} />
                    <header className="flex max-w-3xl flex-col gap-2">
                        <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{title}</h1>
                        {academicYear && (
                            <p className="font-medium text-primary">
                                {t('SitusPublik.common.academicYear', [academicYear])}
                            </p>
                        )}
                        <p className="text-lg text-muted-foreground">{t('SitusPublik.tanyaJawab.intro')}</p>
                    </header>
                </div>

                {topics.length === 0 ? (
                    <EmptyState
                        icon="message-question"
                        className="rounded-xl border bg-card"
                        title={t('SitusPublik.tanyaJawab.emptyTitle')}
                        description={t('SitusPublik.tanyaJawab.emptyText')}
                        data-testid="qa-empty"
                        action={
                            (links.requirements || links.schedule) && (
                                <>
                                    {links.requirements && (
                                        <Button asChild variant="outline">
                                            <a href={links.requirements}>
                                                <Icon name="clipboard" />
                                                {t('SitusPublik.common.seeRequirements')}
                                            </a>
                                        </Button>
                                    )}
                                    {links.schedule && (
                                        <Button asChild variant="outline">
                                            <a href={links.schedule}>
                                                <Icon name="calendar-03" />
                                                {t('SitusPublik.common.seeSchedule')}
                                            </a>
                                        </Button>
                                    )}
                                </>
                            )
                        }
                    />
                ) : (
                    <>
                        <PageSearch
                            className="max-w-2xl"
                            value={query}
                            onValueChange={search}
                            label={t('SitusPublik.tanyaJawab.searchLabel')}
                            hint={t('SitusPublik.tanyaJawab.searchHint')}
                            clearLabel={t('SitusPublik.tanyaJawab.searchClear')}
                            count={searching ? result.count : null}
                            found={(n) => t('SitusPublik.tanyaJawab.searchFound', { 0: n, n })}
                            none={t('SitusPublik.tanyaJawab.searchNone')}
                        />

                        <div className="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-12">
                            <nav
                                aria-labelledby="topik-judul"
                                className="lg:sticky lg:top-24 lg:self-start"
                                data-testid="qa-topics"
                            >
                                <h2 id="topik-judul" className="mb-3 text-sm font-semibold text-muted-foreground">
                                    {t('SitusPublik.tanyaJawab.topics')}
                                </h2>
                                <ul className="flex flex-wrap gap-2 lg:flex-col lg:gap-1">
                                    {topics.map((topic) => {
                                        const current = active === topic.slug;

                                        return (
                                            <li key={topic.slug} hidden={searching && !result.topics.has(topic.slug)}>
                                                <a
                                                    href={`#${topic.slug}`}
                                                    aria-current={current ? 'location' : undefined}
                                                    className={cn(
                                                        'inline-flex min-h-9 items-center rounded-full border px-3 py-1.5 text-sm outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:flex lg:rounded-md lg:border-transparent lg:px-3',
                                                        current
                                                            ? 'border-primary bg-primary/10 font-semibold text-primary lg:border-transparent'
                                                            : 'text-foreground',
                                                    )}
                                                >
                                                    <bdi>{topic.topic}</bdi>
                                                </a>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </nav>

                            <div className="flex min-w-0 flex-col gap-10" data-testid="qa-list">
                                {topics.map((topic) => (
                                    <section
                                        key={topic.slug}
                                        id={topic.slug}
                                        className="scroll-mt-24"
                                        hidden={searching && !result.topics.has(topic.slug)}
                                    >
                                        <h2 className="mb-4 text-xl font-semibold sm:text-2xl">
                                            <bdi>
                                                <Highlight segments={highlight(topic.topic, words)} />
                                            </bdi>
                                        </h2>
                                        <div className="divide-y rounded-xl border bg-card">
                                            {topic.items.map((item) => (
                                                <details
                                                    key={item.id}
                                                    id={item.id}
                                                    className="group scroll-mt-24"
                                                    open={open[item.id] ?? false}
                                                    hidden={searching && !result.items.has(item.id)}
                                                    onToggle={(event) => {
                                                        const now = event.currentTarget.open;
                                                        setOpen((current) =>
                                                            (current[item.id] ?? false) === now
                                                                ? current
                                                                : { ...current, [item.id]: now },
                                                        );
                                                    }}
                                                >
                                                    <summary className="flex cursor-pointer list-none items-start gap-3 rounded-xl px-4 py-4 font-medium outline-none hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:px-5 [&::-webkit-details-marker]:hidden">
                                                        <span className="min-w-0 flex-1">
                                                            <bdi>
                                                                <Highlight segments={highlight(item.question, words)} />
                                                            </bdi>
                                                        </span>
                                                        <Icon
                                                            name="arrow-down-01-round"
                                                            className="mt-0.5 size-5 shrink-0 text-muted-foreground group-open:rotate-180 motion-safe:transition-transform"
                                                        />
                                                    </summary>
                                                    <div
                                                        dir="auto"
                                                        className={cn('px-4 pb-5 sm:px-5', answerClass)}
                                                        dangerouslySetInnerHTML={{ __html: item.html }}
                                                    />
                                                </details>
                                            ))}
                                        </div>
                                    </section>
                                ))}
                            </div>
                        </div>
                    </>
                )}

                <ContactBlock contact={site.contact} />
            </div>
        </PublicLayout>
    );
}
