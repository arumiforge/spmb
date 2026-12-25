import { useMemo, useState } from 'react';

import { EmptyState, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { filterRoster, isWaiting, ROSTER_FILTERS, statusGroup, type RosterFilter } from './roster';
import type { RecordStatus, RosterRow, SessionCounts } from './types';

const filterLabel: Record<RosterFilter, string> = {
    all: 'TesKehadiran.ui.filterAll',
    pending: 'TesKehadiran.ui.countPending',
    present: 'TesKehadiran.ui.countPresent',
    absent: 'TesKehadiran.ui.countAbsent',
    finished: 'TesKehadiran.ui.countFinished',
};

const actions: Array<{ status: Exclude<RecordStatus, 'pending'>; label: string; icon: IconName }> = [
    { status: 'present', label: 'TesKehadiran.ui.present', icon: 'user-check-01' },
    { status: 'absent', label: 'TesKehadiran.ui.absent', icon: 'user-remove-01' },
    { status: 'finished', label: 'TesKehadiran.ui.finished', icon: 'task-done-02' },
];

export interface RosterProps {
    rows: RosterRow[];
    counts: SessionCounts;
    busy: boolean;
    /** Registration id to mark (the participant in the scan panel). */
    highlight: number | null;
    onRecord: (row: RosterRow, status: RecordStatus) => void;
}

/**
 * The session's participants (seat, number, name, status) with a search, a status filter and large buttons
 * per row: Hadir, Tidak hadir, Selesai, and "Batalkan" back to "Belum tes". Rows become cards on phones.
 */
export function Roster({ rows, counts, busy, highlight, onRecord }: RosterProps) {
    const t = useT();
    const [query, setQuery] = useState('');
    const [filter, setFilter] = useState<RosterFilter>('all');
    const visible = useMemo(() => filterRoster(rows, query, filter), [rows, query, filter]);
    const count = (key: RosterFilter) => (key === 'all' ? counts.seated : counts[key]);

    return (
        <Card className="gap-4">
            <CardHeader className="flex min-w-0 flex-col gap-3 px-4 sm:px-6">
                <CardTitle>
                    <h2>{t('TesKehadiran.ui.rosterTitle')}</h2>
                </CardTitle>
                {rows.length > 0 && (
                    <>
                        <div className="relative w-full">
                            <Icon
                                name="search"
                                className="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                type="search"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder={t('TesKehadiran.ui.search')}
                                aria-label={t('TesKehadiran.ui.search')}
                                className="h-11 ps-9 text-base sm:text-sm"
                            />
                        </div>
                        <div
                            role="group"
                            aria-label={t('TesKehadiran.ui.filterLabel')}
                            className="-mx-1 flex max-w-[calc(100%+0.5rem)] min-w-0 gap-2 overflow-x-auto px-1 pb-1 sm:flex-wrap"
                        >
                            {ROSTER_FILTERS.map((key) => (
                                <Button
                                    key={key}
                                    type="button"
                                    size="sm"
                                    variant={filter === key ? 'default' : 'outline'}
                                    aria-pressed={filter === key}
                                    className="h-11 shrink-0 rounded-full"
                                    onClick={() => setFilter(key)}
                                >
                                    {t(filterLabel[key])}
                                    <span className="tabular-nums opacity-80">{count(key)}</span>
                                </Button>
                            ))}
                        </div>
                    </>
                )}
            </CardHeader>
            <CardContent className="px-4 sm:px-6">
                {rows.length === 0 ? (
                    <EmptyState
                        compact
                        icon="user-multiple:rounded-bulk"
                        title={t('TesKehadiran.ui.noParticipants')}
                        description={t('TesKehadiran.ui.noParticipantsText')}
                    />
                ) : visible.length === 0 ? (
                    <EmptyState
                        compact
                        icon="search-remove:rounded-bulk"
                        title={t('TesKehadiran.ui.noMatch')}
                        description={t('TesKehadiran.ui.noMatchText')}
                    />
                ) : (
                    <ul className="-mx-2 divide-y" aria-label={t('TesKehadiran.ui.rosterTitle')}>
                        {visible.map((row) => (
                            <li
                                key={row.id}
                                data-registration={row.id}
                                className={cn(
                                    'flex flex-col gap-3 rounded-md px-2 py-3 2xl:flex-row 2xl:items-center',
                                    highlight === row.id && 'bg-primary/5 ring-2 ring-primary/40',
                                )}
                            >
                                <div className="flex min-w-0 flex-1 items-start gap-3">
                                    <span
                                        className="grid size-10 shrink-0 place-items-center rounded-md bg-muted text-sm font-semibold tabular-nums"
                                        aria-label={
                                            row.seat !== null
                                                ? t('TesKehadiran.ui.seat', { number: row.seat })
                                                : undefined
                                        }
                                    >
                                        {row.seat ?? '–'}
                                    </span>
                                    <div className="flex min-w-0 flex-col gap-1">
                                        <p className="leading-tight font-medium break-words">{row.name}</p>
                                        <p className="text-sm text-muted-foreground">
                                            {[row.number, row.className].filter(Boolean).join(' · ')}
                                        </p>
                                        <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <StatusBadge group="test" status={row.status} />
                                            {row.attendedAt && row.status !== 'absent' && (
                                                <span className="text-xs text-muted-foreground">
                                                    {t('TesKehadiran.ui.presentAt', { time: row.attendedAt })}
                                                </span>
                                            )}
                                            {!isWaiting(row.status) && (
                                                <Button
                                                    type="button"
                                                    variant="link"
                                                    size="sm"
                                                    className="h-11 px-1"
                                                    disabled={busy}
                                                    onClick={() => onRecord(row, 'pending')}
                                                    aria-label={t('TesKehadiran.ui.actionFor', {
                                                        action: t('TesKehadiran.ui.undo'),
                                                        name: row.name,
                                                    })}
                                                >
                                                    <Icon name="rotate-clockwise" className="-scale-x-100" />
                                                    {t('TesKehadiran.ui.undo')}
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                </div>
                                <div className="grid grid-cols-3 gap-2 2xl:flex 2xl:shrink-0">
                                    {actions.map((action) => {
                                        const current = statusGroup(row.status) === action.status;

                                        return (
                                            <Button
                                                key={action.status}
                                                type="button"
                                                variant={current ? 'default' : 'outline'}
                                                aria-pressed={current}
                                                disabled={busy || current}
                                                className={cn(
                                                    'h-11 px-1 has-[>svg]:px-1 sm:has-[>svg]:px-2 2xl:has-[>svg]:px-3',
                                                    current && 'disabled:opacity-100',
                                                )}
                                                onClick={() => onRecord(row, action.status)}
                                                aria-label={t('TesKehadiran.ui.actionFor', {
                                                    action: t(action.label),
                                                    name: row.name,
                                                })}
                                            >
                                                <Icon name={action.icon} className="hidden sm:block" />
                                                <span className="truncate">{t(action.label)}</span>
                                            </Button>
                                        );
                                    })}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
