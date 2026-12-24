import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { StatusBadge } from '@/components/spmb';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useT } from '@/lib/i18n';

import { kindTone, type ChangeRow, type ChangeSession } from './types';

/** The log as a table on wide screens and one card per change on phones (D-124). Nothing here can be changed. */
export function ChangeList({ rows, caption }: { rows: readonly ChangeRow[]; caption: string }) {
    const t = useT();

    return (
        <>
            <Table aria-label={caption} className="hidden lg:table">
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('TesRiwayat.at')}</TableHead>
                        <TableHead>{t('TesRiwayat.applicant')}</TableHead>
                        <TableHead>{t('TesRiwayat.kind')}</TableHead>
                        <TableHead>{t('TesRiwayat.change')}</TableHead>
                        <TableHead>{t('TesRiwayat.reason')}</TableHead>
                        <TableHead>{t('TesRiwayat.by')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => (
                        <TableRow key={row.id} className="align-top">
                            <Cell>
                                <When row={row} />
                            </Cell>
                            <Cell>
                                <Applicant row={row} />
                            </Cell>
                            <Cell>
                                <Kind row={row} />
                            </Cell>
                            <Cell>
                                <Change row={row} />
                            </Cell>
                            <Cell>
                                <Reason row={row} />
                            </Cell>
                            <Cell>{row.by ?? t('TesRiwayat.bySystem')}</Cell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>

            <ul aria-label={caption} className="flex flex-col gap-3 lg:hidden">
                {rows.map((row) => (
                    <li key={row.id} className="flex flex-col gap-3 rounded-lg border p-3 text-sm sm:p-4">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <Applicant row={row} />
                            <Kind row={row} />
                        </div>
                        <Change row={row} />
                        <dl className="grid gap-3 border-t pt-3">
                            <Item label={t('TesRiwayat.at')}>
                                <When row={row} />
                            </Item>
                            <Item label={t('TesRiwayat.reason')}>
                                <Reason row={row} />
                            </Item>
                            <Item label={t('TesRiwayat.by')}>{row.by ?? t('TesRiwayat.bySystem')}</Item>
                        </dl>
                    </li>
                ))}
            </ul>
        </>
    );
}

function Cell({ children }: { children: ReactNode }) {
    return <TableCell className="align-top break-words whitespace-normal">{children}</TableCell>;
}

function Item({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid gap-0.5 sm:grid-cols-[7.5rem_1fr] sm:gap-2">
            <dt className="text-xs text-muted-foreground sm:text-sm">{label}</dt>
            <dd className="min-w-0 break-words">{children}</dd>
        </div>
    );
}

function When({ row }: { row: ChangeRow }) {
    return (
        <span className="flex flex-col">
            <span>{row.day}</span>
            <span className="text-muted-foreground tabular-nums">{row.time}</span>
        </span>
    );
}

function Applicant({ row }: { row: ChangeRow }) {
    const t = useT();
    const { name, number, deleted, url } = row.applicant;

    return (
        <span className="flex min-w-0 flex-col">
            {url ? (
                <Link href={url} className="font-medium break-words underline underline-offset-4">
                    {name}
                </Link>
            ) : (
                <span className="font-medium break-words">{name}</span>
            )}
            <span className="text-muted-foreground tabular-nums">{number}</span>
            {deleted && <span className="text-muted-foreground">{t('TesRiwayat.applicantDeleted')}</span>}
        </span>
    );
}

function Kind({ row }: { row: ChangeRow }) {
    return <StatusBadge group="scheduleChange" status={row.kind} label={row.kindLabel} tone={kindTone(row.kind)} />;
}

function Reason({ row }: { row: ChangeRow }) {
    const t = useT();

    return row.reason ?? <span className="text-muted-foreground">{t('TesRiwayat.noReason')}</span>;
}

/** "Dari …" and "Menjadi …"; a first seat has only the second line. */
function Change({ row }: { row: ChangeRow }) {
    const t = useT();

    return (
        <div className="flex min-w-0 flex-col gap-2">
            {row.from && <Side label={t('TesRiwayat.from')} session={row.from} />}
            <Side label={t('TesRiwayat.to')} session={row.to} />
        </div>
    );
}

function Side({ label, session }: { label: string; session: ChangeSession | null }) {
    const t = useT();

    return (
        <p className="flex min-w-0 flex-col">
            <span className="text-xs text-muted-foreground">{label}</span>
            {session === null ? (
                <span>{t('TesRiwayat.noSchedule')}</span>
            ) : session.day === null ? (
                <span>{t('TesRiwayat.sessionUnknown')}</span>
            ) : (
                <>
                    <span>
                        {session.day}, <span className="whitespace-nowrap tabular-nums">{session.time}</span>
                    </span>
                    <span className="break-words text-muted-foreground">
                        {session.room}
                        {session.deleted && ` ${t('TesRiwayat.sessionDeleted')}`}
                    </span>
                </>
            )}
        </p>
    );
}
