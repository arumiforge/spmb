import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { kindTones } from './pertanyaan/kinds';
import { RetentionForm } from './pertanyaan/RetentionForm';
import type { LogRow, PertanyaanProps } from './types';

const number = new Intl.NumberFormat('id-ID');

/** The address of the page for another range: the table goes back to its first page. */
function rangeHref(currentUrl: string, days: number): string {
    const url = new URL(currentUrl, 'http://localhost');
    url.searchParams.delete('page');
    url.searchParams.set('rentang', String(days));

    return `${url.pathname}?${url.searchParams.toString()}`;
}

/**
 * Website → Pertanyaan pengunjung (asisten.atur): what visitors asked Tanya Asisten in the last 7, 30 or 90
 * days. Tiles count how questions were answered; the most common unanswered ones can become a Tanya Jawab
 * question; the latest questions are a server-paged table; the retention setting sits at the bottom.
 */
export default function Pertanyaan() {
    const page = usePage<PertanyaanProps>();
    const { range, ranges, total, tiles, top, rows, kinds, retention, limits, links } = page.props;
    const t = useT();
    const kindLabel = (kind: string) => kinds.find((option) => option.value === kind)?.label ?? kind;

    const badge = (kind: string) => (
        <StatusBadge
            key={kind}
            group="assistantAnswer"
            status={kind}
            label={kindLabel(kind)}
            tone={kindTones[kind] ?? 'neutral'}
        />
    );

    const columns: DataTableColumn<LogRow>[] = [
        {
            id: 'pertanyaan',
            header: t('Asisten.colQuestion'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex max-w-xl min-w-52 flex-col gap-1 whitespace-normal">
                    <span className="break-words" dir="auto">
                        {row.original.question}
                    </span>
                    {(row.original.provider || row.original.qaUrl) && (
                        <span className="flex flex-wrap gap-x-2 text-xs text-muted-foreground">
                            {row.original.provider && <span>{row.original.provider}</span>}
                            {row.original.qaUrl && (
                                <Link href={row.original.qaUrl} className="text-primary underline underline-offset-4">
                                    {t('Asisten.seeQa')}
                                </Link>
                            )}
                        </span>
                    )}
                </div>
            ),
        },
        {
            id: 'jenis',
            header: t('Asisten.colAnswer'),
            enableSorting: false,
            cell: ({ row }) => badge(row.original.kind),
        },
        {
            id: 'waktu',
            header: t('Asisten.colWhen'),
            cell: ({ row }) => (
                <div className="flex flex-col gap-0.5 whitespace-nowrap">
                    <span>{row.original.when}</span>
                    <span className="text-xs text-muted-foreground">{row.original.locale}</span>
                </div>
            ),
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">{t('Asisten.logTotal', [number.format(total), range])}</p>
                <nav aria-label={t('Asisten.rangeLabel')} className="inline-flex rounded-md shadow-xs">
                    {ranges.map((days, index) => (
                        <Button
                            key={days}
                            asChild
                            variant={days === range ? 'default' : 'outline'}
                            className={cn(
                                'rounded-none shadow-none',
                                index === 0 && 'rounded-s-md',
                                index === ranges.length - 1 && 'rounded-e-md',
                                index > 0 && '-ms-px',
                            )}
                        >
                            <Link
                                href={rangeHref(page.url, days)}
                                preserveScroll
                                aria-current={days === range ? 'page' : undefined}
                            >
                                {t('Asisten.rangeDays', [days])}
                            </Link>
                        </Button>
                    ))}
                </nav>
            </div>

            <section aria-label={t('Asisten.tilesLabel')} className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                {tiles.map((tile) => (
                    <Card key={tile.key} className="gap-2 px-4 py-4 sm:px-5">
                        <p className="text-sm text-muted-foreground">{tile.label}</p>
                        <p className="text-2xl font-bold tabular-nums sm:text-3xl">{number.format(tile.value)}</p>
                    </Card>
                ))}
            </section>

            {total === 0 ? (
                <Card className="py-0">
                    <EmptyState
                        icon="inbox"
                        title={t('Asisten.logEmptyTitle')}
                        description={t('Asisten.logEmptyText')}
                    />
                </Card>
            ) : (
                <>
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                <h2>{t('Asisten.topTitle')}</h2>
                            </CardTitle>
                            <p className="text-sm text-muted-foreground">{t('Asisten.topIntro')}</p>
                        </CardHeader>
                        <CardContent>
                            {top.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('Asisten.topEmpty')}</p>
                            ) : (
                                <ol className="divide-y">
                                    {top.map((item) => (
                                        <li
                                            key={item.question}
                                            className="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center"
                                        >
                                            <div className="min-w-0 flex-1">
                                                <p className="font-medium break-words" dir="auto">
                                                    {item.question}
                                                </p>
                                                <p className="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                                    <span className="tabular-nums">
                                                        {t('Asisten.askedTimes', [number.format(item.count)])}
                                                    </span>
                                                    <span aria-hidden="true">·</span>
                                                    <span>{item.last}</span>
                                                    {item.kinds.map(badge)}
                                                </p>
                                            </div>
                                            {item.makeQa && (
                                                <Button variant="outline" size="sm" asChild className="shrink-0">
                                                    <Link href={item.makeQa}>
                                                        <Icon name="add-01" />
                                                        {t('Asisten.makeQa')}
                                                    </Link>
                                                </Button>
                                            )}
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </CardContent>
                    </Card>

                    <section className="flex flex-col gap-3" aria-labelledby="asisten-terbaru">
                        <h2 id="asisten-terbaru" className="font-semibold">
                            {t('Asisten.recentTitle')}
                        </h2>
                        <DataTable
                            columns={columns}
                            result={rows}
                            prop="rows"
                            caption={t('Asisten.recentTable')}
                            searchPlaceholder={t('Asisten.recentSearch')}
                            getRowId={(row) => String(row.id)}
                            filters={[
                                {
                                    key: 'jenis',
                                    label: t('Asisten.filterKind'),
                                    allLabel: t('Asisten.filterAll'),
                                    options: kinds,
                                },
                            ]}
                            empty={<EmptyState compact icon="inbox" title={t('Asisten.recentEmpty')} />}
                        />
                    </section>
                </>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>
                        <h2>{t('Asisten.retentionTitle')}</h2>
                    </CardTitle>
                    <p className="text-sm text-muted-foreground">{t('Asisten.retentionIntro')}</p>
                </CardHeader>
                <CardContent>
                    <RetentionForm
                        value={retention.retentionDays}
                        min={limits.retentionMin}
                        max={limits.retentionMax}
                        action={links.retention}
                    />
                </CardContent>
            </Card>
        </div>
    );
}

Pertanyaan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
