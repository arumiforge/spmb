import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DashboardReregistration, type ReregistrationBlock } from '@/components/admin/DashboardReregistration';
import { EmptyState, StatusBadge } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Breadcrumb, PageProps } from '@/types';

import { formatNumber, nextStep, percentOf, quotaPercent, sparkline } from './dashboard';

export interface AreaItem {
    value: string;
    label: string;
    count: number;
    url: string | null;
}

export interface RegistrationBlock {
    year: string;
    total: number;
    today: number;
    online: number;
    offline: number;
    complete: number;
    duplicates: number;
    waves: Array<{
        id: number;
        name: string;
        dates: string;
        status: string;
        statusLabel: string;
        quota: number | null;
        count: number;
        url: string | null;
    }>;
    classes: Array<{ id: number; name: string; count: number; url: string | null }>;
    areas: Array<{ key: string; group: string; items: AreaItem[] }>;
    links: { list: string | null; complete: string | null; duplicates: string | null; create: string | null };
}

export interface SetupStep {
    key: string;
    group: string;
    title: string;
    hint: string;
    url: string;
    done: boolean;
    required: boolean;
}

export interface SessionItem {
    id: number;
    time: string;
    label: string;
    room: string;
    filled: number;
    quota: number;
    present: number;
    absent: number;
    pending: number;
    url: string | null;
}

export type DashboardProps = PageProps<{
    title: string;
    breadcrumbs: Breadcrumb[];
    greeting: string;
    roles: string[];
    twoFactor: { on: boolean; url: string };
    registrations: RegistrationBlock | null;
    queue: { waiting: number; url: string } | null;
    sessions: { date: string; items: SessionItem[]; url: string | null } | null;
    visitors: { today: number; week: number; days: number[]; url: string } | null;
    /** Stage 15: re-registration counts (DaftarUlang on, daftar-ulang.view or .proses); absent on older pages. */
    reregistration?: ReregistrationBlock | null;
    setup: {
        steps: SetupStep[];
        progress: { done: number; total: number; requiredLeft: number; percent: number };
    } | null;
    links: { guide: string };
}>;

const waveTones: Record<string, 'success' | 'info' | 'neutral' | 'warning'> = {
    aktif: 'success',
    belum_dibuka: 'info',
    ditutup: 'warning',
    selesai: 'neutral',
};

/**
 * Dashboard home (overhaul stage 8): every block comes only when the user may see it, so each role gets
 * its own home (D-130). Registration counts link to the filtered list.
 */
export default function Dashboard() {
    const { greeting, roles, twoFactor, registrations, queue, sessions, visitors, setup, links } =
        usePage<DashboardProps>().props;
    const { reregistration } = usePage<DashboardProps>().props;
    const t = useT();

    return (
        <div className="grid gap-6">
            <header className="flex flex-col gap-2">
                <h2 className="text-xl font-semibold">{greeting}</h2>
                <p className="text-muted-foreground">{t('Dasbor.intro')}</p>
                {roles.length > 0 && (
                    <div className="flex flex-wrap gap-2" aria-label={t('Dasbor.yourRoles')}>
                        {roles.map((role) => (
                            <Badge key={role} variant="secondary">
                                {role}
                            </Badge>
                        ))}
                    </div>
                )}
            </header>

            {setup && setup.steps.length > 0 && <SetupCard setup={setup} />}

            {registrations && <RegistrationTiles data={registrations} />}

            <div className="grid items-start gap-4 xl:grid-cols-2 2xl:grid-cols-3">
                {queue && <QueueCard queue={queue} />}
                {sessions && <SessionsCard sessions={sessions} />}
                {reregistration && <DashboardReregistration data={reregistration} />}
                {registrations && <WavesCard data={registrations} />}
                {registrations && <ClassesCard data={registrations} />}
                {registrations && registrations.areas.map((area) => <AreaCard key={area.key} area={area} />)}
                {registrations && <MethodsCard data={registrations} />}
                {visitors && <VisitorsCard visitors={visitors} />}

                <Card>
                    <CardHeader>
                        <CardTitle>{t('Dasbor.accountTitle')}</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="flex items-start justify-between gap-3">
                            <p className="flex items-start gap-2 text-sm">
                                <Icon
                                    name={twoFactor.on ? 'checkmark-circle-02' : 'alert-circle'}
                                    className={cn(
                                        'mt-0.5 size-4 shrink-0',
                                        twoFactor.on
                                            ? 'text-emerald-700 dark:text-emerald-400'
                                            : 'text-amber-600 dark:text-amber-400',
                                    )}
                                />
                                {twoFactor.on ? t('Dasbor.twoFactorOn') : t('Dasbor.twoFactorOff')}
                            </p>
                            <Button variant="outline" size="sm" asChild>
                                <a href={twoFactor.url}>{t('Dasbor.twoFactorSet')}</a>
                            </Button>
                        </div>
                        <a
                            href={links.guide}
                            className="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline"
                        >
                            <Icon name="book-open-01" />
                            {t('Dasbor.guide')}
                        </a>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

Dashboard.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function Tile({
    label,
    value,
    note,
    icon,
    href,
}: {
    label: string;
    value: number;
    note: string;
    icon: Parameters<typeof Icon>[0]['name'];
    href: string | null;
}) {
    const body = (
        <Card className={cn('h-full gap-2', href && 'transition-colors hover:border-primary/50')}>
            <CardHeader>
                <CardDescription className="flex items-center gap-2">
                    <Icon name={icon} className="size-4" />
                    {label}
                </CardDescription>
                <CardTitle className="text-3xl tabular-nums">{formatNumber(value)}</CardTitle>
                <p className="text-sm text-muted-foreground">{note}</p>
            </CardHeader>
        </Card>
    );

    return href ? (
        <a
            href={href}
            className="block rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            {body}
        </a>
    ) : (
        body
    );
}

function RegistrationTiles({ data }: { data: RegistrationBlock }) {
    const t = useT();

    return (
        <section aria-label={t('Dasbor.year', [data.year])} className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <Tile
                label={t('Dasbor.tiles.total')}
                value={data.total}
                note={t('Dasbor.year', [data.year])}
                icon="user-group"
                href={data.links.list}
            />
            <Tile
                label={t('Dasbor.tiles.today')}
                value={data.today}
                note={t('Dasbor.tiles.totalNote')}
                icon="calendar-03"
                href={null}
            />
            <Tile
                label={t('Dasbor.tiles.complete')}
                value={data.complete}
                note={
                    data.total > 0
                        ? t('Dasbor.tiles.completeNote', [percentOf(data.complete, data.total)])
                        : t('Dasbor.tiles.none')
                }
                icon="file-verified"
                href={data.links.complete}
            />
            <Tile
                label={t('Dasbor.tiles.duplicates')}
                value={data.duplicates}
                note={t('Dasbor.tiles.duplicatesNote')}
                icon="user-question-01"
                href={data.links.duplicates}
            />
        </section>
    );
}

function WavesCard({ data }: { data: RegistrationBlock }) {
    const t = useT();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('Dasbor.waves')}</CardTitle>
                <CardDescription>{t('Dasbor.year', [data.year])}</CardDescription>
            </CardHeader>
            <CardContent>
                {data.waves.length === 0 ? (
                    <EmptyState compact icon="calendar-03" title={t('Dasbor.wavesEmpty')} />
                ) : (
                    <ul className="grid gap-4">
                        {data.waves.map((wave) => (
                            <li key={wave.id} className="grid gap-1.5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="flex flex-wrap items-center gap-2 font-medium">
                                        {wave.url ? (
                                            <a href={wave.url} className="hover:underline">
                                                {wave.name}
                                            </a>
                                        ) : (
                                            wave.name
                                        )}
                                        <StatusBadge
                                            group="wave"
                                            status={wave.status}
                                            label={wave.statusLabel}
                                            tone={waveTones[wave.status] ?? 'neutral'}
                                        />
                                    </span>
                                    <span className="text-sm text-muted-foreground tabular-nums">
                                        {wave.quota === null
                                            ? t('Dasbor.waveCount', [formatNumber(wave.count)])
                                            : t('Dasbor.waveQuota', [
                                                  formatNumber(wave.count),
                                                  formatNumber(wave.quota),
                                              ])}
                                    </span>
                                </div>
                                <p className="text-xs text-muted-foreground">{wave.dates}</p>
                                {wave.quota !== null && (
                                    <Progress
                                        value={quotaPercent(wave.count, wave.quota)}
                                        aria-label={t('Dasbor.waveQuota', [wave.count, wave.quota])}
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function CountList({ items }: { items: Array<{ key: string; label: ReactNode; count: number; url: string | null }> }) {
    return (
        <ul className="grid gap-2">
            {items.map((item) => (
                <li key={item.key} className="flex items-center justify-between gap-3 text-sm">
                    {item.url ? (
                        <a href={item.url} className="hover:underline">
                            {item.label}
                        </a>
                    ) : (
                        <span>{item.label}</span>
                    )}
                    <span className="font-semibold tabular-nums">{formatNumber(item.count)}</span>
                </li>
            ))}
        </ul>
    );
}

function ClassesCard({ data }: { data: RegistrationBlock }) {
    const t = useT();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('Dasbor.classes')}</CardTitle>
            </CardHeader>
            <CardContent>
                {data.classes.length === 0 ? (
                    <EmptyState compact icon="school" title={t('Dasbor.classesEmpty')} />
                ) : (
                    <CountList
                        items={data.classes.map((c) => ({
                            key: String(c.id),
                            label: c.name,
                            count: c.count,
                            url: c.url,
                        }))}
                    />
                )}
            </CardContent>
        </Card>
    );
}

function AreaCard({ area }: { area: RegistrationBlock['areas'][number] }) {
    const t = useT();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t(`Dasbor.areaNames.${area.key}`)}</CardTitle>
                <CardDescription>{t('Dasbor.areas')}</CardDescription>
            </CardHeader>
            <CardContent>
                <CountList
                    items={area.items.map((item) => ({
                        key: item.value,
                        label: <StatusBadge group={area.group} status={item.value} label={item.label} />,
                        count: item.count,
                        url: item.url,
                    }))}
                />
            </CardContent>
        </Card>
    );
}

function MethodsCard({ data }: { data: RegistrationBlock }) {
    const t = useT();
    const rows = [
        { key: 'online', label: t('Dasbor.online'), count: data.online },
        { key: 'offline', label: t('Dasbor.offline'), count: data.offline },
    ];

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('Dasbor.methods')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4">
                {rows.map((row) => (
                    <div key={row.key} className="grid gap-1.5">
                        <div className="flex justify-between text-sm">
                            <span>{row.label}</span>
                            <span className="font-semibold tabular-nums">{formatNumber(row.count)}</span>
                        </div>
                        <Progress value={percentOf(row.count, data.total)} aria-label={row.label} />
                    </div>
                ))}
                {data.links.create && (
                    <Button variant="outline" size="sm" className="justify-self-start" asChild>
                        <a href={data.links.create}>
                            <Icon name="user-add-01" />
                            {t('Dasbor.backupForm')}
                        </a>
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function QueueCard({ queue }: { queue: { waiting: number; url: string } }) {
    const t = useT();

    return (
        <Card data-testid="dasbor-antrean">
            <CardHeader>
                <CardTitle>{t('Dasbor.queueTitle')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4">
                {queue.waiting === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('Dasbor.queueEmpty')}</p>
                ) : (
                    <p className="text-3xl font-semibold tabular-nums">
                        {t('Dasbor.queueCount', [formatNumber(queue.waiting)])}
                    </p>
                )}
                <Button className="justify-self-start" asChild>
                    <a href={queue.url}>
                        <Icon name="file-search" />
                        {t('Dasbor.queueOpen')}
                    </a>
                </Button>
            </CardContent>
        </Card>
    );
}

function SessionsCard({ sessions }: { sessions: { date: string; items: SessionItem[]; url: string | null } }) {
    const t = useT();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('Dasbor.sessionsTitle')}</CardTitle>
                <CardDescription>{sessions.date}</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                {sessions.items.length === 0 ? (
                    <EmptyState compact icon="time-schedule" title={t('Dasbor.sessionsEmpty')} />
                ) : (
                    <ul className="grid gap-3">
                        {sessions.items.map((s) => (
                            <li key={s.id} className="grid gap-1 rounded-lg border p-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-medium">
                                        {s.time} · {s.room}
                                        {s.label !== '' && <span className="text-muted-foreground"> · {s.label}</span>}
                                    </span>
                                    <span className="text-sm text-muted-foreground tabular-nums">
                                        {t('Dasbor.sessionSeats', [s.filled, s.quota])}
                                    </span>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {t('Dasbor.sessionAttend', [s.present, s.absent, s.pending])}
                                </p>
                                {s.url && (
                                    <a href={s.url} className="text-sm font-medium text-primary hover:underline">
                                        {t('Dasbor.sessionOpen')}
                                    </a>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                {sessions.url && (
                    <a href={sessions.url} className="text-sm font-medium text-primary hover:underline">
                        {t('Dasbor.sessionsAll')}
                    </a>
                )}
            </CardContent>
        </Card>
    );
}

function SetupCard({ setup }: { setup: NonNullable<DashboardProps['setup']> }) {
    const t = useT();
    const { progress, steps } = setup;
    const next = nextStep(steps);

    return (
        <Card data-testid="dasbor-persiapan">
            <CardHeader>
                <CardTitle className="flex flex-wrap items-center gap-2">
                    {t('Dasbor.setupTitle')}
                    <StatusBadge
                        group="setup"
                        status={progress.requiredLeft > 0 ? 'left' : 'ready'}
                        label={
                            progress.requiredLeft > 0
                                ? t('Dasbor.setupLeft', [progress.requiredLeft])
                                : t('Dasbor.setupReady')
                        }
                        tone={progress.requiredLeft > 0 ? 'warning' : 'success'}
                    />
                </CardTitle>
                <CardDescription>{t('Dasbor.setupProgress', [progress.done, progress.total])}</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                <Progress value={progress.percent} aria-label={t('Dasbor.setupTitle')} />
                {next ? (
                    <div className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p className="font-medium">{t('Dasbor.setupNext', [next.title])}</p>
                            <p className="text-sm text-muted-foreground">{next.hint}</p>
                        </div>
                        <Button asChild className="shrink-0">
                            <a href={next.url}>
                                {t('Dasbor.setupDo')}
                                <Icon name="arrow-right-01-round" className="rtl:rotate-180" />
                            </a>
                        </Button>
                    </div>
                ) : (
                    <p className="flex items-center gap-2 text-sm text-emerald-700 dark:text-emerald-400">
                        <Icon name="checkmark-circle-02" />
                        {t('Dasbor.setupAllDone')}
                    </p>
                )}
                <ul className="grid gap-2 sm:grid-cols-2">
                    {steps.map((step) => (
                        <li key={step.key} data-langkah={step.key} className="flex items-start gap-2 text-sm">
                            <Icon
                                name={step.done ? 'checkmark-circle-02' : 'circle'}
                                className={cn(
                                    'mt-0.5 size-4 shrink-0',
                                    step.done ? 'text-emerald-700 dark:text-emerald-400' : 'text-muted-foreground',
                                )}
                            />
                            {step.done ? (
                                <span className="text-muted-foreground">{step.title}</span>
                            ) : (
                                <a href={step.url} className="hover:underline">
                                    {step.title}
                                    {!step.required && (
                                        <span className="text-muted-foreground"> ({t('Dasbor.setupOptional')})</span>
                                    )}
                                </a>
                            )}
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

function VisitorsCard({ visitors }: { visitors: NonNullable<DashboardProps['visitors']> }) {
    const t = useT();
    const line = sparkline(visitors.days, 280, 56, 4);
    const total = visitors.days.reduce((sum, n) => sum + n, 0);
    const busiest = Math.max(0, ...visitors.days);

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('Analitik.dashTitle')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4">
                <dl className="grid grid-cols-2 gap-4">
                    <div>
                        <dt className="text-sm text-muted-foreground">{t('Analitik.today')}</dt>
                        <dd className="text-2xl font-semibold tabular-nums">{formatNumber(visitors.today)}</dd>
                    </div>
                    <div>
                        <dt className="text-sm text-muted-foreground">{t('Analitik.week')}</dt>
                        <dd className="text-2xl font-semibold tabular-nums">{formatNumber(visitors.week)}</dd>
                    </div>
                </dl>
                {line && (
                    <svg
                        viewBox="0 0 280 56"
                        className="h-auto w-full text-primary"
                        role="img"
                        aria-label={t('Analitik.dashSpark', [formatNumber(total), formatNumber(busiest)])}
                    >
                        <polyline
                            points={line}
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinejoin="round"
                            strokeLinecap="round"
                        />
                    </svg>
                )}
                <a href={visitors.url} className="text-sm font-medium text-primary hover:underline">
                    {t('Analitik.dashOpen')}
                </a>
            </CardContent>
        </Card>
    );
}
