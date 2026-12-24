import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import type { Crumb } from './jadwal';
import { SeatDialog } from './jadwal-pendaftar/SeatDialog';
import { SeatHistory } from './jadwal-pendaftar/SeatHistory';
import {
    sessionWhen,
    type ReasonLimits,
    type Seat,
    type SeatChange,
    type SessionChoice,
} from './jadwal-pendaftar/types';

export interface JadwalPendaftarProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    applicant: {
        name: string;
        number: string;
        className: string | null;
        waveName: string | null;
        cancelled: boolean;
    };
    seat: Seat | null;
    /** `tes.atur`: full sessions, earlier and past dates. */
    canManage: boolean;
    choices: SessionChoice[];
    reason: ReasonLimits;
    history: SeatChange[];
    /** Null when the action is not possible now. */
    actions: { assign: string | null; move: string | null; remove: string | null };
    /** Null when the page does not exist or the staff member may not open it. */
    links: {
        registration: string | null;
        participants: string | null;
        changes: string | null;
        sessions: string | null;
    };
}

function Facts({ rows }: { rows: { label: string; value: ReactNode }[] }) {
    return (
        <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            {rows.map((row) => (
                <div key={row.label} className="flex min-w-0 flex-col gap-1">
                    <dt className="text-muted-foreground">{row.label}</dt>
                    <dd className="font-medium break-words">{row.value}</dd>
                </div>
            ))}
        </dl>
    );
}

function SectionTitle({ children }: { children: ReactNode }) {
    return (
        <CardHeader>
            <CardTitle>
                <h2>{children}</h2>
            </CardTitle>
        </CardHeader>
    );
}

/** Links to the other test pages, above the cards. */
function PageLinks({ links }: { links: JadwalPendaftarProps['links'] }) {
    const t = useT();
    const items = [
        { url: links.registration, icon: 'user' as const, label: t('TesJadwalPendaftar.ui.applicant.open') },
        {
            url: links.participants,
            icon: 'user-multiple' as const,
            label: t('TesJadwalPendaftar.ui.links.participants'),
        },
        { url: links.changes, icon: 'time-schedule' as const, label: t('TesJadwalPendaftar.ui.links.changes') },
    ].filter((item): item is typeof item & { url: string } => item.url !== null);

    return items.length === 0 ? null : (
        <div className="flex flex-wrap gap-2">
            {items.map((item) => (
                <Button key={item.url} asChild variant="outline" size="sm">
                    <Link href={item.url}>
                        <Icon name={item.icon} />
                        {item.label}
                    </Link>
                </Button>
            ))}
        </div>
    );
}

/**
 * "Jadwal Tes" of one applicant (`tes.kehadiran`; D-059, D-061, D-064, D-151): the present seat, giving, moving and
 * taking away a seat, and the history. Read-only for a cancelled registration and once attendance is recorded.
 */
export default function JadwalPendaftar() {
    const { applicant, seat, canManage, choices, reason, history, actions, links } = usePage<
        SharedProps & JadwalPendaftarProps
    >().props;
    const t = useT();
    const noChoices = choices.length === 0 && (actions.assign !== null || actions.move !== null);
    const common = { canManage, reasonLimits: reason };

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <PageLinks links={links} />

            {applicant.cancelled ? <Notice tone="warning">{t('TesJadwalPendaftar.ui.notes.cancelled')}</Notice> : null}

            <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
                <div className="flex min-w-0 flex-col gap-6">
                    <Card>
                        <SectionTitle>{t('TesJadwalPendaftar.ui.applicant.title')}</SectionTitle>
                        <CardContent>
                            <Facts
                                rows={[
                                    { label: t('TesJadwalPendaftar.ui.applicant.name'), value: applicant.name },
                                    { label: t('TesJadwalPendaftar.ui.applicant.number'), value: applicant.number },
                                    {
                                        label: t('TesJadwalPendaftar.ui.applicant.class'),
                                        value: applicant.className ?? '–',
                                    },
                                    {
                                        label: t('TesJadwalPendaftar.ui.applicant.wave'),
                                        value: applicant.waveName ?? '–',
                                    },
                                ]}
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <SectionTitle>{t('TesJadwalPendaftar.ui.seat.title')}</SectionTitle>
                        <CardContent className="flex flex-col gap-4">
                            {seat ? (
                                <Facts
                                    rows={[
                                        { label: t('TesJadwalPendaftar.ui.seat.date'), value: seat.date },
                                        { label: t('TesJadwalPendaftar.ui.seat.time'), value: seat.time },
                                        { label: t('TesJadwalPendaftar.ui.seat.session'), value: seat.label ?? '–' },
                                        { label: t('TesJadwalPendaftar.ui.seat.room'), value: seat.room },
                                        {
                                            label: t('TesJadwalPendaftar.ui.seat.location'),
                                            value: seat.location ?? '–',
                                        },
                                        {
                                            label: t('TesJadwalPendaftar.ui.seat.number'),
                                            value: seat.seatNumber ?? '–',
                                        },
                                        {
                                            label: t('TesJadwalPendaftar.ui.seat.status'),
                                            value: (
                                                <StatusBadge
                                                    group="test"
                                                    status={seat.status}
                                                    label={seat.statusLabel}
                                                />
                                            ),
                                        },
                                    ]}
                                />
                            ) : (
                                <EmptyState
                                    compact
                                    icon="calendar-03"
                                    title={t('TesJadwalPendaftar.ui.seat.emptyTitle')}
                                    description={t(
                                        `TesJadwalPendaftar.ui.seat.${actions.assign ? 'emptyBody' : 'emptyClosed'}`,
                                    )}
                                />
                            )}

                            {seat && !seat.movable && !applicant.cancelled ? (
                                <Notice>
                                    {t('TesJadwalPendaftar.ui.notes.recorded', {
                                        status: seat.statusLabel.toLowerCase(),
                                    })}
                                </Notice>
                            ) : null}
                            {seat?.past && actions.move ? (
                                <Notice>{t('TesJadwalPendaftar.ui.notes.past')}</Notice>
                            ) : null}
                            {noChoices ? (
                                <Notice>
                                    <p>
                                        {t('TesJadwalPendaftar.ui.picker.empty')}{' '}
                                        {t(`TesJadwalPendaftar.ui.picker.${canManage ? 'emptyManage' : 'emptyAsk'}`)}
                                    </p>
                                    {links.sessions ? (
                                        <Link
                                            href={links.sessions}
                                            className="mt-1 inline-block font-medium underline underline-offset-4"
                                        >
                                            {t('TesJadwalPendaftar.ui.picker.sessions')}
                                        </Link>
                                    ) : null}
                                </Notice>
                            ) : null}

                            <div className="flex flex-wrap gap-2 empty:hidden">
                                {actions.assign && choices.length > 0 ? (
                                    <SeatDialog
                                        {...common}
                                        id="assign"
                                        trigger={
                                            <Button type="button">
                                                <Icon name="calendar-plus-01" />
                                                {t('TesJadwalPendaftar.ui.actions.assign')}
                                            </Button>
                                        }
                                        title={t('TesJadwalPendaftar.ui.actions.assign')}
                                        description={t('TesJadwalPendaftar.ui.dialog.assignBody', {
                                            name: applicant.name,
                                        })}
                                        submitLabel={t('TesJadwalPendaftar.ui.actions.assignSubmit')}
                                        action={actions.assign}
                                        choices={choices}
                                        reasonRequired={false}
                                    />
                                ) : null}
                                {seat && actions.move && choices.length > 0 ? (
                                    <SeatDialog
                                        {...common}
                                        id="move"
                                        trigger={
                                            <Button type="button" variant="outline">
                                                <Icon name="user-arrow-left-right" />
                                                {t('TesJadwalPendaftar.ui.actions.move')}
                                            </Button>
                                        }
                                        title={t('TesJadwalPendaftar.ui.actions.move')}
                                        description={t('TesJadwalPendaftar.ui.dialog.moveBody', {
                                            name: applicant.name,
                                            current: sessionWhen(seat),
                                        })}
                                        submitLabel={t('TesJadwalPendaftar.ui.actions.moveSubmit')}
                                        action={actions.move}
                                        choices={choices}
                                        reasonRequired
                                    />
                                ) : null}
                                {actions.remove ? (
                                    <SeatDialog
                                        {...common}
                                        id="remove"
                                        trigger={
                                            <Button type="button" variant="outline">
                                                <Icon name="user-remove-01" />
                                                {t('TesJadwalPendaftar.ui.actions.remove')}
                                            </Button>
                                        }
                                        title={t('TesJadwalPendaftar.ui.dialog.removeTitle')}
                                        description={t('TesJadwalPendaftar.ui.dialog.removeBody', {
                                            name: applicant.name,
                                        })}
                                        submitLabel={t('TesJadwalPendaftar.ui.actions.removeSubmit')}
                                        action={actions.remove}
                                        choices={null}
                                        reasonRequired
                                        destructive
                                    />
                                ) : null}
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <SectionTitle>{t('TesJadwalPendaftar.ui.history.title')}</SectionTitle>
                    <CardContent>
                        <SeatHistory changes={history} />
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

JadwalPendaftar.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
