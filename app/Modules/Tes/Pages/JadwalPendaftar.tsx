import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, StatusBadge } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { ChangeLine } from './penjadwalan/ChangeLine';
import { kindTones } from './penjadwalan/logic';
import { MoveDialog, RemoveDialog, SeatForm } from './penjadwalan/SeatForms';
import type { CurrentSeat, JadwalPendaftarProps } from './penjadwalan/types';

function SeatFacts({ seat }: { seat: CurrentSeat }) {
    const t = useT();
    const rows: Array<[string, string]> = [
        [t('Tes.date'), seat.day],
        [t('Tes.time'), seat.time],
        ...(seat.sessionLabel ? [[t('Tes.session'), seat.sessionLabel] as [string, string]] : []),
        [t('Tes.room'), seat.room],
        ...(seat.location ? [[t('Tes.location'), seat.location] as [string, string]] : []),
        [t('TesPenjadwalan.seatLabel'), seat.number === null ? t('TesPenjadwalan.noSeatNumber') : String(seat.number)],
    ];

    return (
        <dl className="grid gap-x-4 gap-y-2 text-sm sm:grid-cols-[minmax(9rem,1fr)_3fr]">
            {rows.map(([label, value]) => (
                <div key={label} className="contents">
                    <dt className="text-muted-foreground">{label}</dt>
                    <dd className="font-medium">{value}</dd>
                </div>
            ))}
            <dt className="text-muted-foreground">{t('TesPenjadwalan.attendance')}</dt>
            <dd className="flex flex-wrap items-center gap-2">
                <StatusBadge group="test" status={seat.attendance} />
                {seat.attendedAt && (
                    <span className="text-xs text-muted-foreground">
                        {t('TesPenjadwalan.attendedAt', [seat.attendedAt])}
                    </span>
                )}
            </dd>
        </dl>
    );
}

/**
 * Jadwal tes satu pendaftar (/admin/pendaftar/<id>/tes, tes.kehadiran): the current seat or none, give a seat
 * (inline), move to another session (dialog, reason required; a full session only for staff with tes.atur
 * who tick the box), remove (dialog, reason required) and this applicant's change history.
 */
export default function JadwalPendaftar() {
    const props = usePage<JadwalPendaftarProps>().props;
    const { registration, seat, choices, canOverQuota, minReason, maxReason, notice, actions, removeNote } = props;
    const { history, links } = props;
    const t = useT();
    const [open, setOpen] = useState<'move' | 'remove' | null>(null);
    const rules = { choices, canOverQuota, minReason, maxReason };

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-wrap items-center gap-2 text-sm">
                <Badge variant="outline">{registration.className}</Badge>
                <Badge variant="outline">{registration.waveName}</Badge>
                {registration.cancelled && <StatusBadge group="applicant" status="cancelled" />}
            </div>

            {notice && <Notice tone="warning">{notice}</Notice>}

            <div className="grid grid-cols-1 gap-6 xl:grid-cols-5">
                <Card className="xl:col-span-3">
                    <CardHeader>
                        <CardTitle>
                            <h2>
                                {seat || !actions.assign
                                    ? t('TesPenjadwalan.currentSchedule')
                                    : t('TesPenjadwalan.assignTitle')}
                            </h2>
                        </CardTitle>
                        {!seat && actions.assign && <CardDescription>{t('TesPenjadwalan.noSeatText')}</CardDescription>}
                        {seat && (actions.move || actions.remove) && (
                            <CardAction className="flex flex-wrap gap-2">
                                {actions.move && (
                                    <Button type="button" variant="outline" size="sm" onClick={() => setOpen('move')}>
                                        <Icon name="user-arrow-left-right" />
                                        {t('TesPenjadwalan.moveOpen')}
                                    </Button>
                                )}
                                {actions.remove && (
                                    <Button type="button" variant="outline" size="sm" onClick={() => setOpen('remove')}>
                                        <Icon name="user-remove-01" />
                                        {t('TesPenjadwalan.removeOpen')}
                                    </Button>
                                )}
                            </CardAction>
                        )}
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        {seat ? (
                            <>
                                <SeatFacts seat={seat} />
                                {seat.past && <Notice tone="info">{t('TesPenjadwalan.pastSession')}</Notice>}
                                {removeNote && <Notice tone="info">{removeNote}</Notice>}
                            </>
                        ) : actions.assign ? (
                            <SeatForm
                                {...rules}
                                reasonRequired={false}
                                action={actions.assign}
                                submitLabel={t('TesPenjadwalan.assignButton')}
                                submitIcon="calendar-plus-01"
                            />
                        ) : (
                            <EmptyState
                                compact
                                icon="calendar-block-01:rounded-bulk"
                                title={t('TesPenjadwalan.noSeatTitle')}
                            />
                        )}
                        {!seat && actions.assign && choices.length === 0 && links.sessions && (
                            <Button asChild variant="outline" className="w-fit">
                                <a href={links.sessions}>
                                    <Icon name="clock-01" />
                                    {t('TesPenjadwalan.manageSessionsShort')}
                                </a>
                            </Button>
                        )}
                    </CardContent>
                </Card>

                <Card className="xl:col-span-2">
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('TesPenjadwalan.historyTitle')}</h2>
                        </CardTitle>
                        {history.length > 0 && (
                            <CardAction>
                                <Button asChild variant="link" size="sm" className="px-0">
                                    <a href={links.log}>{t('TesPenjadwalan.allChanges')}</a>
                                </Button>
                            </CardAction>
                        )}
                    </CardHeader>
                    <CardContent>
                        {history.length === 0 ? (
                            <EmptyState
                                compact
                                icon="time-schedule:rounded-bulk"
                                title={t('TesPenjadwalan.noChanges')}
                            />
                        ) : (
                            <ol className="flex flex-col divide-y" aria-label={t('TesPenjadwalan.historyTitle')}>
                                {history.map((change) => (
                                    <li
                                        key={change.id}
                                        className="flex flex-col gap-1.5 py-3 text-sm first:pt-0 last:pb-0"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <StatusBadge
                                                group="scheduleChange"
                                                status={change.kind}
                                                label={change.kindLabel}
                                                tone={kindTones[change.kind] ?? 'neutral'}
                                            />
                                            <span className="text-xs text-muted-foreground">{change.at}</span>
                                        </div>
                                        <ChangeLine from={change.from} to={change.to} />
                                        {change.reason && <p className="text-muted-foreground">“{change.reason}”</p>}
                                        <p className="text-xs text-muted-foreground">
                                            {t('TesPenjadwalan.colBy')}: {change.by}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>
            </div>

            {seat && actions.move && (
                <MoveDialog
                    {...rules}
                    open={open === 'move'}
                    onOpenChange={(next) => setOpen(next ? 'move' : null)}
                    action={actions.move}
                    current={seat.label}
                />
            )}
            {seat && actions.remove && (
                <RemoveDialog
                    open={open === 'remove'}
                    onOpenChange={(next) => setOpen(next ? 'remove' : null)}
                    action={actions.remove}
                    name={registration.name}
                    minReason={minReason}
                    maxReason={maxReason}
                />
            )}
        </div>
    );
}

/** Links next to the page title: the registration page (pendaftar.view) and the participant list. */
function HeaderActions() {
    const { links } = usePage<JadwalPendaftarProps>().props;
    const t = useT();

    return (
        <>
            {links.detail && (
                <Button asChild variant="outline">
                    <a href={links.detail}>
                        <Icon name="user" />
                        {t('TesPenjadwalan.openDetail')}
                    </a>
                </Button>
            )}
            <Button asChild variant="outline">
                <a href={links.participants}>
                    <Icon name="user-multiple" />
                    {t('TesPenjadwalan.participantsTitle')}
                </a>
            </Button>
        </>
    );
}

JadwalPendaftar.layout = (page: ReactNode) => <AdminLayout actions={<HeaderActions />}>{page}</AdminLayout>;
