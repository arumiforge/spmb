import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useIsMobile } from '@/hooks/use-mobile';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import type { ApprovalSession, NilaiPersetujuanProps, ScoreStatus } from './persetujuan/types';

const UI = 'NilaiPersetujuan.ui';

const statuses: Array<{ status: ScoreStatus; tone: 'warning' | 'info' | 'success'; label: string }> = [
    { status: 'draft', tone: 'warning', label: `${UI}.draftCount` },
    { status: 'approved', tone: 'info', label: `${UI}.approvedCount` },
    { status: 'published', tone: 'success', label: `${UI}.publishedCount` },
];

/** "3 draf", "2 disetujui"; statuses without values are left out. */
function Counts({ session }: { session: ApprovalSession }) {
    const t = useT();
    const present = statuses.filter(({ status }) => session.counts[status] > 0);

    return present.length === 0 ? (
        <span className="text-sm text-muted-foreground">{t(`${UI}.noValues`)}</span>
    ) : (
        <span className="flex flex-wrap gap-1.5">
            {present.map(({ status, tone, label }) => (
                // A group without texts of its own, so the badge shows the count.
                <StatusBadge
                    key={status}
                    group="scoreCount"
                    status={status}
                    tone={tone}
                    label={t(label, { count: session.counts[status] })}
                />
            ))}
        </span>
    );
}

function OpenButton({ session, className }: { session: ApprovalSession; className?: string }) {
    const t = useT();
    const name = [session.label || session.room, session.day, session.time].join(', ');

    return (
        <Button asChild variant={session.counts.draft > 0 ? 'default' : 'outline'} className={className}>
            <Link href={session.url} aria-label={t(`${UI}.openFor`, { session: name })}>
                {t(`${UI}.open`)}
                <Icon name="arrow-right-01-round" flipRtl />
            </Link>
        </Button>
    );
}

/** Persetujuan Nilai (/admin/tes/nilai/persetujuan): the sessions with values, and those still waiting. */
export default function NilaiPersetujuan() {
    const { sessions, filter, totals, hasComponents, links } = usePage<SharedProps & NilaiPersetujuanProps>().props;
    const t = useT();
    const phone = useIsMobile();
    const key = filter === null || totals.all === 0 ? 'empty' : 'emptyDrafts';

    return (
        <div className="flex min-w-0 flex-col gap-6">
            {!hasComponents && (
                <Notice tone="warning">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <span>{t(`${UI}.noComponents`)}</span>
                        {links.components && (
                            <Button asChild variant="outline" className="h-11 self-start sm:h-9">
                                <Link href={links.components}>{t(`${UI}.toComponents`)}</Link>
                            </Button>
                        )}
                    </div>
                </Notice>
            )}

            <nav aria-label={t(`${UI}.filter`)} className="flex flex-wrap gap-2">
                {(
                    [
                        [null, links.all, 'filterAll', totals.all],
                        ['draf', links.drafts, 'filterDrafts', totals.drafts],
                    ] as const
                ).map(([value, href, label, count]) => (
                    <Button key={label} asChild variant={filter === value ? 'default' : 'outline'} className="h-11">
                        <Link href={href} preserveScroll aria-current={filter === value ? 'page' : undefined}>
                            {t(`${UI}.${label}`)} ({count})
                        </Link>
                    </Button>
                ))}
            </nav>

            {sessions.length === 0 ? (
                <EmptyState
                    icon="task-done-02:rounded-bulk"
                    title={t(`${UI}.${key}Title`)}
                    description={t(`${UI}.${key}Text`)}
                />
            ) : phone ? (
                <ul className="flex flex-col gap-3" aria-label={t(`${UI}.sessions`)}>
                    {sessions.map((session) => (
                        <li key={session.id} className="flex min-w-0 flex-col gap-3 rounded-lg border bg-card p-4">
                            <div className="flex flex-col gap-0.5">
                                <h2 className="font-medium">{session.day}</h2>
                                <p className="text-sm text-muted-foreground">
                                    {[session.time, session.label, session.room].filter(Boolean).join(' · ')}
                                </p>
                                <p className="text-sm">{t(`${UI}.cameCount`, { count: session.counts.came })}</p>
                            </div>
                            <Counts session={session} />
                            <OpenButton session={session} className="h-11 w-full" />
                        </li>
                    ))}
                </ul>
            ) : (
                <div className="overflow-x-auto rounded-md border bg-card">
                    <Table aria-label={t(`${UI}.sessions`)}>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="ps-4">{t(`${UI}.session`)}</TableHead>
                                <TableHead>{t(`${UI}.room`)}</TableHead>
                                <TableHead>{t(`${UI}.came`)}</TableHead>
                                <TableHead>{t(`${UI}.values`)}</TableHead>
                                <TableHead className="pe-4">
                                    <span className="sr-only">{t(`${UI}.action`)}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {sessions.map((session) => (
                                <TableRow key={session.id} className="[&>td]:py-3">
                                    <TableCell className="ps-4">
                                        <span className="block font-medium">{session.day}</span>
                                        <span className="text-sm text-muted-foreground">
                                            {[session.time, session.label].filter(Boolean).join(' · ')}
                                        </span>
                                    </TableCell>
                                    <TableCell className="whitespace-normal">{session.room}</TableCell>
                                    <TableCell className="tabular-nums">{session.counts.came}</TableCell>
                                    <TableCell className="whitespace-normal">
                                        <Counts session={session} />
                                    </TableCell>
                                    <TableCell className="pe-4 text-end">
                                        <OpenButton session={session} />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            )}
        </div>
    );
}

NilaiPersetujuan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
