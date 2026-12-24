import { StatusBadge } from '@/components/spmb';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useT } from '@/lib/i18n';

import { timeRange } from '../jadwal';
import { ApplicantName, ScheduleLink } from './ApplicantCells';
import type { Participant, SessionGroup } from './types';

const COLUMNS = 6;

/**
 * The participants headed per session: one table with a heading row per session on wide screens, a section with cards
 * per session on phones.
 */
export function SessionGroups({ groups }: { groups: SessionGroup[] }) {
    const t = useT();

    return (
        <>
            <Table aria-label={t('TesPeserta.list.seatedTitle')} className="hidden md:table">
                <TableHeader>
                    <TableRow>
                        <TableHead className="w-20">{t('TesPeserta.list.seat')}</TableHead>
                        <TableHead>{t('TesPeserta.list.name')}</TableHead>
                        <TableHead>{t('TesPeserta.list.classType')}</TableHead>
                        <TableHead>{t('TesPeserta.list.wave')}</TableHead>
                        <TableHead>{t('TesPeserta.list.status')}</TableHead>
                        <TableHead className="w-32">
                            <span className="sr-only">{t('TesPeserta.list.actions')}</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                {groups.map((group) => (
                    <TableBody key={group.id}>
                        <TableRow className="bg-muted/50">
                            <th colSpan={COLUMNS} scope="rowgroup" className="p-3 text-start font-normal">
                                <SessionHeading group={group} />
                            </th>
                        </TableRow>
                        {group.participants.map((row) => (
                            <TableRow key={row.id}>
                                <TableCell className="tabular-nums">{row.seatNumber ?? '–'}</TableCell>
                                <TableCell className="whitespace-normal">
                                    <ApplicantName row={row} />
                                </TableCell>
                                <TableCell className="whitespace-normal">{row.className}</TableCell>
                                <TableCell className="whitespace-normal">{row.waveName}</TableCell>
                                <TableCell>
                                    <SeatStatus row={row} />
                                </TableCell>
                                <TableCell className="text-end">
                                    <ScheduleLink row={row} seated />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                ))}
            </Table>

            <div className="flex flex-col gap-6 md:hidden">
                {groups.map((group) => (
                    <section key={group.id} aria-label={`${group.day}, ${timeRange(group.startsAt, group.endsAt)}`}>
                        <div className="rounded-lg bg-muted/50 p-3">
                            <SessionHeading group={group} />
                        </div>
                        <ul className="mt-3 flex flex-col gap-3">
                            {group.participants.map((row) => (
                                <li key={row.id} className="flex flex-col gap-3 rounded-lg border p-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-sm font-medium tabular-nums">
                                            {row.seatNumber === null
                                                ? t('TesPeserta.list.noSeatNumber')
                                                : t('TesPeserta.list.seatNumber', { number: row.seatNumber })}
                                        </span>
                                        <SeatStatus row={row} />
                                    </div>
                                    <ApplicantName row={row} />
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="min-w-0 text-sm text-muted-foreground">
                                            {row.className} · {row.waveName}
                                        </span>
                                        <ScheduleLink row={row} seated />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </>
    );
}

function SessionHeading({ group }: { group: SessionGroup }) {
    const t = useT();
    const shown = group.participants.length;

    return (
        <span className="flex flex-col gap-1">
            <span className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <span className="font-semibold">{group.day}</span>
                <span className="font-semibold tabular-nums">{timeRange(group.startsAt, group.endsAt)}</span>
                {group.label && <span>{group.label}</span>}
            </span>
            <span className="flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted-foreground">
                <span>{group.location ? `${group.room} · ${group.location}` : group.room}</span>
                <span>
                    {shown < group.count
                        ? t('TesPeserta.list.sessionPart', { shown, count: group.count })
                        : t('TesPeserta.list.sessionCount', { count: group.count })}
                </span>
            </span>
        </span>
    );
}

function SeatStatus({ row }: { row: Participant }) {
    return <StatusBadge group="test" status={row.status.value} label={row.status.label} />;
}
