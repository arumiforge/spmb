import type { ReactNode } from 'react';

import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export interface Column<T> {
    key: string;
    header: string;
    cell: (row: T) => ReactNode;
    className?: string;
}

export interface ResponsiveTableProps<T> {
    rows: readonly T[];
    getId: (row: T) => number | string;
    /** Bold first line of each row (the first column on wide screens, the card title on phones). */
    title: Column<T>;
    columns: Column<T>[];
    actions: (row: T) => ReactNode;
    caption: string;
}

/** A table on wide screens and one card per row on phones (D-124), with the row menu at the end. */
export function ResponsiveTable<T>({ rows, getId, title, columns, actions, caption }: ResponsiveTableProps<T>) {
    const t = useT();

    return (
        <>
            <Table aria-label={caption} className="hidden md:table">
                <TableHeader>
                    <TableRow>
                        <TableHead>{title.header}</TableHead>
                        {columns.map((column) => (
                            <TableHead key={column.key} className={column.className}>
                                {column.header}
                            </TableHead>
                        ))}
                        <TableHead className="w-12">
                            <span className="sr-only">{t('PengaturanPendaftaran.common.actions')}</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => (
                        <TableRow key={getId(row)}>
                            <TableCell className="font-medium whitespace-normal">{title.cell(row)}</TableCell>
                            {columns.map((column) => (
                                <TableCell key={column.key} className={cn('whitespace-normal', column.className)}>
                                    {column.cell(row)}
                                </TableCell>
                            ))}
                            <TableCell className="text-end">{actions(row)}</TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>

            <ul aria-label={caption} className="flex flex-col gap-3 md:hidden">
                {rows.map((row) => (
                    <li key={getId(row)} className="rounded-lg border p-3 sm:p-4">
                        <div className="flex items-start justify-between gap-2">
                            <div className="min-w-0 font-medium">{title.cell(row)}</div>
                            <div className="-me-2 -mt-1 shrink-0">{actions(row)}</div>
                        </div>
                        <dl className="mt-3 grid gap-3 text-sm">
                            {columns.map((column) => (
                                <div key={column.key} className="grid gap-0.5 sm:grid-cols-[7.5rem_1fr] sm:gap-2">
                                    <dt className="text-xs text-muted-foreground sm:text-sm">{column.header}</dt>
                                    <dd className="min-w-0">{column.cell(row)}</dd>
                                </div>
                            ))}
                        </dl>
                    </li>
                ))}
            </ul>
        </>
    );
}
