import { Head, usePage } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { type Crumb, PublicCrumbs } from '@modules/Pendaftaran/Pages/daftar/PublicCrumbs';

import { splitAround } from './panduan/filter';
import { GuideReader } from './panduan/GuideReader';
import type { PanduanShowProps } from './panduan/types';

/**
 * /panduan/<halaman>: one public guide (applicants and parents, D-097), cut into sections at its headings, with
 * a contents list (sticky beside the text from lg, folded on phones), an in-page search over the sections and the
 * committee's WhatsApp (panduan/GuideReader, shared with the staff guides). Rendered on the server (D-142); the search and the section in view run in the browser.
 * The section HTML comes from the trusted Markdown files in the repository (GuideBuilder). Props:
 * panduan/types.ts (PanduanShowProps).
 */
export default function Show() {
    const { guide, others, help, links } = usePage<PanduanShowProps>().props;
    const t = useT();

    const crumbs: Crumb[] = [{ label: t('App.home'), url: links.home }];
    if (links.index) {
        crumbs.push({ label: t('Panduan.title'), url: links.index });
    }
    crumbs.push({ label: guide.title });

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

                <GuideReader
                    sections={guide.sections}
                    intro={guide.intro}
                    aside={otherGuides || undefined}
                    footer={
                        help && (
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
                        )
                    }
                />
            </div>
        </PublicLayout>
    );
}
