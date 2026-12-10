import { Head, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { clearDraft, draftStorage } from './daftar/draft';
import { groupPaper } from './daftar/paper';
import { PublicCrumbs } from './daftar/PublicCrumbs';
import type { DaftarSelesaiProps } from './daftar/types';

function CopyButton({ text, testId }: { text: string; testId: string }) {
    const t = useT();
    const [copied, setCopied] = useState(false);
    const timer = useRef<number | undefined>(undefined);

    useEffect(() => () => window.clearTimeout(timer.current), []);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(text);
            setCopied(true);
            window.clearTimeout(timer.current);
            timer.current = window.setTimeout(() => setCopied(false), 2500);
        } catch {
            setCopied(false);
        }
    };

    return (
        <Button type="button" variant="outline" size="sm" onClick={copy} data-testid={testId} className="print:hidden">
            <Icon name={copied ? 'tick-02' : 'copy-01'} />
            <span aria-live="polite">{copied ? t('Daftar.done.copied') : t('Daftar.done.copy')}</span>
        </Button>
    );
}

/**
 * /daftar/selesai: the registration number (large, with copy), class and wave, the private link shown once
 * (D-008), a print button and the next steps (paper documents by due date, the test notice, contact).
 * Clears the browser draft of the form.
 */
export default function DaftarSelesai() {
    const { done, paperDocuments = [], testPending, links } = usePage<DaftarSelesaiProps>().props;
    const t = useT();

    useEffect(() => {
        clearDraft(draftStorage());
    }, []);

    return (
        <PublicLayout>
            <Head title={t('Daftar.done.title')} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <div className="print:hidden">
                    <PublicCrumbs
                        items={[
                            { label: t('App.home'), url: links.home },
                            { label: t('Daftar.crumb') },
                            { label: t('Daftar.done.crumb') },
                        ]}
                    />
                </div>
                <header className="flex flex-col items-center gap-3 text-center">
                    <Icon name="checkmark-circle-02" className="size-14 text-primary" />
                    <h1 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">
                        {t('Daftar.done.title')}
                    </h1>
                    <p className="max-w-xl text-muted-foreground">{t('Daftar.done.lead', [done.name])}</p>
                </header>

                <section className="flex flex-col gap-5 rounded-xl border bg-card p-5 shadow-sm sm:p-6">
                    <div className="flex flex-col items-center gap-2 text-center">
                        <p className="text-sm text-muted-foreground">{t('Daftar.done.number')}</p>
                        <p
                            data-testid="daftar-number"
                            dir="ltr"
                            className="font-mono text-3xl font-bold tracking-wider break-all sm:text-4xl"
                        >
                            {done.number}
                        </p>
                        <CopyButton text={done.number} testId="daftar-copy-number" />
                        <p className="max-w-md text-sm text-muted-foreground">{t('Daftar.done.numberHelp')}</p>
                    </div>
                    <dl className="grid gap-3 border-t pt-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground">{t('Daftar.done.class')}</dt>
                            <dd className="font-medium">
                                <bdi>{done.className}</bdi>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">{t('Daftar.done.wave')}</dt>
                            <dd className="font-medium">
                                <bdi>{done.waveName}</bdi>
                            </dd>
                        </div>
                    </dl>
                    <div className="flex flex-col gap-2 border-t pt-4">
                        <p className="text-sm font-medium">{t('Daftar.done.link')}</p>
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <a
                                href={done.link}
                                data-testid="daftar-link"
                                dir="ltr"
                                className="min-w-0 flex-1 rounded-md border bg-muted/50 px-3 py-2 font-mono text-sm break-all text-primary hover:underline"
                            >
                                {done.link}
                            </a>
                            <CopyButton text={done.link} testId="daftar-copy-link" />
                        </div>
                        <p className="flex items-start gap-2 text-sm text-muted-foreground">
                            <Icon name="square-lock-02" className="mt-0.5 size-4" />
                            {t('Daftar.done.linkHelp')}
                        </p>
                    </div>
                    <div className="flex justify-center print:hidden">
                        <Button type="button" variant="outline" onClick={() => window.print()}>
                            <Icon name="printer" />
                            {t('Daftar.done.print')}
                        </Button>
                    </div>
                </section>

                <section
                    aria-labelledby="daftar-next-title"
                    className="flex flex-col gap-4 rounded-xl border bg-card p-5 sm:p-6"
                >
                    <h2 id="daftar-next-title" className="text-lg font-semibold">
                        {t('Daftar.done.nextTitle')}
                    </h2>
                    <ol className="flex flex-col gap-4 text-sm">
                        <li className="flex items-start gap-3">
                            <Icon name="search" className="mt-0.5 size-5 text-primary" />
                            <span>{t('Daftar.done.nextStatus')}</span>
                        </li>
                        {groupPaper(paperDocuments).map((group) => (
                            <li
                                key={group.due}
                                className="flex items-start gap-3"
                                data-testid={`daftar-paper-${group.due}`}
                            >
                                <Icon name="file-01" className="mt-0.5 size-5 text-primary" />
                                <div className="flex flex-col gap-1">
                                    <span>{t('Daftar.done.nextPaper', [t(`Daftar.done.due.${group.due}`)])}</span>
                                    <ul className="list-disc ps-5 text-muted-foreground">
                                        {group.names.map((name) => (
                                            <li key={name}>
                                                <bdi>{name}</bdi>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            </li>
                        ))}
                        {testPending && (
                            <li className="flex items-start gap-3">
                                <Icon name="calendar-03" className="mt-0.5 size-5 text-primary" />
                                <span>{t('Daftar.done.nextTest')}</span>
                            </li>
                        )}
                        <li className="flex items-start gap-3">
                            <Icon name="call" className="mt-0.5 size-5 text-primary" />
                            <span>{t('Daftar.done.nextContact')}</span>
                        </li>
                    </ol>
                </section>

                <div className="flex flex-col gap-3 sm:flex-row sm:justify-center print:hidden">
                    <Button asChild size="lg">
                        <a href={links.status}>
                            <Icon name="search" />
                            {t('Daftar.done.status')}
                        </a>
                    </Button>
                    <Button asChild size="lg" variant="outline">
                        <a href={links.home}>
                            <Icon name="home-01" />
                            {t('Daftar.done.home')}
                        </a>
                    </Button>
                </div>
            </div>
        </PublicLayout>
    );
}
