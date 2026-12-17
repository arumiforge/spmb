import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { LookupPanel } from './cari/LookupPanel';
import type { CariPageProps } from './cari/types';

/**
 * The re-registration desk (/admin/daftar-ulang, daftar-ulang.proses): find the child by registration number or
 * the QR on the card (camera, typed, USB scanner) and open the workspace; when the child cannot re-register, the
 * reason shows under the field. Next to it, the re-registrations in progress of this year to resume.
 */
export default function Cari() {
    const { inProgress, limits, links, errors } = usePage<CariPageProps>().props;
    const t = useT();
    const [busy, setBusy] = useState(false);

    const lookup = (code: string) => {
        setBusy(true);
        router.post(
            links.find,
            { kode: code },
            { preserveScroll: true, preserveState: true, onFinish: () => setBusy(false) },
        );
    };

    return (
        <div className="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <LookupPanel error={errors?.kode ?? null} maxLength={limits.input} busy={busy} onLookup={lookup} />

            <Card className="h-fit">
                <CardHeader>
                    <CardTitle>
                        <h2>{t('DaftarUlang.inProgress.title')}</h2>
                    </CardTitle>
                    <CardDescription>{t('DaftarUlang.inProgress.intro')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {inProgress.length === 0 ? (
                        <EmptyState
                            compact
                            icon="task-daily-01"
                            title={t('DaftarUlang.inProgress.emptyTitle')}
                            description={t('DaftarUlang.inProgress.emptyText')}
                        />
                    ) : (
                        <ul
                            className="flex flex-col divide-y rounded-lg border"
                            aria-label={t('DaftarUlang.inProgress.title')}
                        >
                            {inProgress.map((row) => (
                                <li
                                    key={row.id}
                                    className="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium break-words">{row.name}</p>
                                        <p className="text-sm text-muted-foreground">
                                            <span className="font-mono">{row.number}</span> · {row.className} ·{' '}
                                            {row.waveName}
                                        </p>
                                        {row.startedAt && (
                                            <p className="text-sm text-muted-foreground">
                                                {t('DaftarUlang.inProgress.startedAt', [row.startedAt])}
                                            </p>
                                        )}
                                    </div>
                                    <Button asChild variant="outline" size="sm" className="self-start sm:self-center">
                                        <Link
                                            href={row.url}
                                            aria-label={t('DaftarUlang.inProgress.resumeFor', [row.name])}
                                        >
                                            {t('DaftarUlang.inProgress.resume')}
                                            <Icon name="arrow-right-01-round" className="rtl:-scale-x-100" />
                                        </Link>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}

Cari.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
