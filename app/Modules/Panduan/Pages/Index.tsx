import { Head, usePage } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { PublicCrumbs } from '@modules/Pendaftaran/Pages/daftar/PublicCrumbs';

import type { PanduanIndexProps } from './panduan/types';

/**
 * /panduan: the public guides as cards (applicants and parents; staff guides live in the dashboard, D-097).
 * Shown only with more than one public guide; with one, /panduan opens it straight away. Rendered on the server
 * (D-142). Props: panduan/types.ts (PanduanIndexProps).
 */
export default function Index() {
    const { guides, links } = usePage<PanduanIndexProps>().props;
    const t = useT();
    const title = t('Panduan.title');

    return (
        <PublicLayout>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <div className="flex flex-col gap-4">
                    <PublicCrumbs items={[{ label: t('App.home'), url: links.home }, { label: title }]} />
                    <header className="flex max-w-3xl flex-col gap-2">
                        <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{title}</h1>
                        <p className="text-lg text-muted-foreground">{t('Panduan.intro')}</p>
                    </header>
                </div>

                <ul className="grid gap-4 sm:grid-cols-2" data-testid="guide-list">
                    {guides.map((guide) => (
                        <li key={guide.slug}>
                            <a
                                href={guide.url}
                                className="group flex h-full flex-col gap-3 rounded-xl border bg-card p-5 shadow-sm outline-none hover:border-primary/40 hover:shadow-md focus-visible:ring-[3px] focus-visible:ring-ring/50 motion-safe:transition-shadow sm:p-6"
                            >
                                <Icon name="book-open-01" className="size-7 text-primary" />
                                <h2 className="text-lg font-semibold text-balance sm:text-xl">
                                    <bdi>{guide.title}</bdi>
                                </h2>
                                {guide.description && (
                                    <p className="text-muted-foreground">
                                        <bdi>{guide.description}</bdi>
                                    </p>
                                )}
                                <span className="mt-auto inline-flex items-center gap-1.5 pt-1 font-medium text-primary group-hover:underline group-hover:underline-offset-4">
                                    {t('Panduan.read')}
                                    <Icon name="arrow-right-01-round" flipRtl className="size-4" />
                                </span>
                            </a>
                        </li>
                    ))}
                </ul>
            </div>
        </PublicLayout>
    );
}
