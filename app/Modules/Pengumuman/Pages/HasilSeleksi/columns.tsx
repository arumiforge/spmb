import { Link } from '@inertiajs/react';

import { StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import type { TFunction } from '@/lib/i18n';

import type { ResultRow } from './types';

const UI = 'HasilSeleksi.ui';

export interface ColumnOptions {
    t: TFunction;
    scores: boolean;
    /** Null for staff who may only read. */
    manage: {
        busy: boolean;
        chosen: (row: ResultRow) => boolean;
        onToggle: (row: ResultRow, checked: boolean) => void;
        onDecide: (row: ResultRow) => void;
        onReopen: (row: ResultRow) => void;
    } | null;
}

const none = (text: string) => <span className="text-muted-foreground">{text}</span>;

/** Columns of Hasil Seleksi; the ids `nomor`, `nama`, `nilai` and `jumlah` are the server's sort keys. */
export function resultColumns({ t, scores, manage }: ColumnOptions): DataTableColumn<ResultRow>[] {
    const columns: DataTableColumn<ResultRow>[] = [
        {
            id: 'nama',
            accessorKey: 'name',
            header: t(`${UI}.colName`),
            meta: { card: 'title' },
            cell: ({ row: { original: row } }) => (
                <div className="flex items-center gap-3">
                    {manage ? (
                        <Checkbox
                            className="size-5"
                            checked={manage.chosen(row)}
                            onCheckedChange={(value) => manage.onToggle(row, value === true)}
                            aria-label={t(`${UI}.selectRow`, { name: row.name })}
                            disabled={manage.busy}
                        />
                    ) : null}
                    {row.url ? (
                        <Link
                            href={row.url}
                            className="min-w-0 font-medium wrap-anywhere whitespace-normal text-primary underline-offset-4 hover:underline"
                        >
                            {row.name}
                        </Link>
                    ) : (
                        <span className="min-w-0 font-medium wrap-anywhere whitespace-normal">{row.name}</span>
                    )}
                </div>
            ),
        },
        {
            id: 'nomor',
            accessorKey: 'number',
            header: t(`${UI}.colNumber`),
            cell: ({ row }) => <span className="font-mono text-sm tabular-nums">{row.original.number}</span>,
        },
        { id: 'kelas', accessorKey: 'className', header: t(`${UI}.colClass`), enableSorting: false },
    ];

    if (scores) {
        columns.push(
            {
                id: 'nilai',
                header: t(`${UI}.colScore`),
                cell: ({ row: { original: row } }) => (
                    <div className="flex max-w-56 flex-col gap-0.5 whitespace-normal">
                        {row.score?.weighted ? (
                            <span className="tabular-nums">{row.score.weighted}</span>
                        ) : (
                            none(t(`${UI}.${row.score?.draft ? 'scoreDraft' : 'noScore'}`))
                        )}
                        {row.score?.recommendation ? (
                            <span className="text-sm wrap-anywhere text-muted-foreground">
                                {t(`${UI}.colRecommendation`)}: {row.score.recommendation}
                            </span>
                        ) : null}
                    </div>
                ),
            },
            {
                id: 'jumlah',
                header: t(`${UI}.colTotal`),
                cell: ({ row }) =>
                    row.original.score?.total ? (
                        <span className="tabular-nums">{row.original.score.total}</span>
                    ) : (
                        none('–')
                    ),
            },
        );
    }

    columns.push(
        {
            id: 'hasil',
            header: t(`${UI}.colResult`),
            enableSorting: false,
            cell: ({ row: { original: row } }) => (
                <div className="flex max-w-64 flex-col gap-0.5 whitespace-normal">
                    {row.result ? (
                        <>
                            <span className="font-medium">{row.result.outcome}</span>
                            {row.result.className ? (
                                <span className="text-sm">{t(`${UI}.placedIn`, { class: row.result.className })}</span>
                            ) : null}
                            {row.result.note ? (
                                <span className="text-sm wrap-anywhere text-muted-foreground">
                                    {t(`${UI}.noteShown`, { note: row.result.note })}
                                </span>
                            ) : null}
                        </>
                    ) : (
                        none(t(`${UI}.noResult`))
                    )}
                    {row.suggestion && row.result?.status !== 'approved' && row.result?.status !== 'published' ? (
                        <span className="text-sm text-muted-foreground">
                            {t(`${UI}.suggestion`, { outcome: row.suggestion.label })}
                        </span>
                    ) : null}
                </div>
            ),
        },
        {
            id: 'status',
            header: t(`${UI}.colStatus`),
            enableSorting: false,
            cell: ({ row: { original: row } }) =>
                row.result ? (
                    <div className="flex max-w-56 flex-col items-start gap-1 whitespace-normal">
                        <StatusBadge group="admission" status={row.result.status} />
                        {row.result.announcement ? (
                            <span className="text-sm wrap-anywhere text-muted-foreground">
                                {row.result.announcement.title} (
                                {t(`${UI}.${row.result.announcement.visible ? 'shown' : 'notShown'}`).toLowerCase()})
                            </span>
                        ) : null}
                    </div>
                ) : (
                    none('–')
                ),
        },
    );

    if (manage) {
        columns.push({
            id: 'aksi',
            header: t(`${UI}.colActions`),
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row: { original: row } }) => {
                const locked = row.result !== null && row.result.status !== 'draft';
                const key = locked ? 'reopen' : row.result ? 'change' : 'decide';

                return (
                    <Button
                        type="button"
                        variant="outline"
                        className="h-11 md:h-8"
                        disabled={manage.busy}
                        aria-label={t(`${UI}.${key}For`, { name: row.name })}
                        onClick={() => (locked ? manage.onReopen(row) : manage.onDecide(row))}
                    >
                        {t(`${UI}.${key}`)}
                    </Button>
                );
            },
        });
    }

    return columns;
}
