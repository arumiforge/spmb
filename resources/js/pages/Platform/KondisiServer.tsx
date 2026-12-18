import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { StatusBadge, type StatusTone } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

/**
 * Platform page "Kondisi server" (D-203): versions, the health checks with their latency, queues, backups, disk
 * and migrations. Read-only; per school only the name and whether its database is up to date.
 */

type CheckStatus = 'ok' | 'fail' | 'skip';
type MigrationStatus = 'ok' | 'behind' | 'unknown';
type HorizonStatus = 'running' | 'paused' | 'inactive' | 'unknown';

interface Migrations {
    status: MigrationStatus;
    pending: number | null;
}

export interface KondisiServerProps {
    versions: {
        php: string;
        laravel: string;
        postgresql: string | null;
        valkey: string | null;
        release: string | null;
        environment: string;
    };
    services: { key: string; status: CheckStatus; milliseconds: number }[];
    queues: {
        horizon: HorizonStatus;
        queues: { name: string; pending: number | null; failed: number | null }[];
    };
    backups: { pgbackrest: boolean; r2: boolean };
    disk: { free: number | null; total: number | null };
    migrations: {
        central: Migrations;
        reference: Migrations;
        schools: ({ name: string } & Migrations)[];
    };
    checkedAt: string;
}

const checkTones: Record<CheckStatus, StatusTone> = { ok: 'success', fail: 'danger', skip: 'neutral' };
const migrationTones: Record<MigrationStatus, StatusTone> = { ok: 'success', behind: 'warning', unknown: 'neutral' };
const horizonTones: Record<HorizonStatus, StatusTone> = {
    running: 'success',
    paused: 'warning',
    inactive: 'danger',
    unknown: 'neutral',
};

function formatSize(bytes: number, locale: string): string {
    const gigabytes = bytes / 1024 ** 3;

    return `${new Intl.NumberFormat(locale, { maximumFractionDigits: 1 }).format(gigabytes)} GB`;
}

function Section({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    <h2>{title}</h2>
                </CardTitle>
                {description ? <CardDescription>{description}</CardDescription> : null}
            </CardHeader>
            <CardContent>{children}</CardContent>
        </Card>
    );
}

function Facts({ rows }: { rows: [string, ReactNode][] }) {
    return (
        <dl className="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
            {rows.map(([label, value]) => (
                <div key={label} className="contents">
                    <dt className="text-muted-foreground">{label}</dt>
                    <dd className="font-medium break-all">{value}</dd>
                </div>
            ))}
        </dl>
    );
}

function MigrationBadge({ value, t }: { value: Migrations; t: TFunction }) {
    return (
        <span className="inline-flex flex-wrap items-center gap-2">
            <StatusBadge
                group="server"
                status={value.status}
                tone={migrationTones[value.status]}
                label={t(`PlatformServer.migrations.status.${value.status}`)}
            />
            {value.status === 'behind' && value.pending !== null ? (
                <span className="text-sm text-muted-foreground">
                    {t('PlatformServer.migrations.pending', [value.pending])}
                </span>
            ) : null}
        </span>
    );
}

export default function KondisiServer({
    versions,
    services,
    queues,
    backups,
    disk,
    migrations,
    checkedAt,
}: KondisiServerProps) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    const unknown = t('PlatformServer.unknown');
    const count = (value: number | null) => (value === null ? unknown : value.toLocaleString(locale));
    const usedPercent =
        disk.free !== null && disk.total ? Math.round(((disk.total - disk.free) / disk.total) * 100) : null;

    return (
        <div className="grid gap-6">
            <p className="text-sm text-muted-foreground">
                {t('PlatformServer.checkedAt', [
                    formatDate(checkedAt, locale, { dateStyle: 'long', timeStyle: 'medium' }),
                ])}
            </p>

            <div className="grid gap-6 lg:grid-cols-2">
                <Section title={t('PlatformServer.versions.title')}>
                    <Facts
                        rows={[
                            [t('PlatformServer.versions.php'), versions.php],
                            [t('PlatformServer.versions.laravel'), versions.laravel],
                            [t('PlatformServer.versions.postgresql'), versions.postgresql ?? unknown],
                            [t('PlatformServer.versions.valkey'), versions.valkey ?? unknown],
                            [
                                t('PlatformServer.versions.release'),
                                versions.release ?? t('PlatformServer.versions.noRelease'),
                            ],
                            [t('PlatformServer.versions.environment'), versions.environment],
                        ]}
                    />
                </Section>

                <Section title={t('PlatformServer.disk.title')} description={t('PlatformServer.disk.description')}>
                    {disk.free !== null && disk.total !== null ? (
                        <div className="grid gap-2">
                            <p className="font-medium">
                                {t('PlatformServer.disk.free', [
                                    formatSize(disk.free, locale),
                                    formatSize(disk.total, locale),
                                ])}
                            </p>
                            {usedPercent !== null ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('PlatformServer.disk.used', [usedPercent])}
                                </p>
                            ) : null}
                        </div>
                    ) : (
                        <p>{unknown}</p>
                    )}
                </Section>
            </div>

            <Section title={t('PlatformServer.services.title')} description={t('PlatformServer.services.description')}>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('PlatformServer.services.colService')}</TableHead>
                            <TableHead>{t('PlatformServer.services.colStatus')}</TableHead>
                            <TableHead className="text-right">{t('PlatformServer.services.colTime')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {services.map((service) => (
                            <TableRow key={service.key}>
                                <TableCell className="font-medium">
                                    {t.or(`PlatformServer.services.names.${service.key}`, service.key)}
                                </TableCell>
                                <TableCell>
                                    <StatusBadge
                                        group="server"
                                        status={service.status}
                                        tone={checkTones[service.status]}
                                        label={t(`PlatformServer.services.status.${service.status}`)}
                                    />
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {t('PlatformServer.services.milliseconds', [service.milliseconds])}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Section>

            <Section title={t('PlatformServer.queues.title')}>
                <div className="mb-4 flex flex-wrap items-center gap-3">
                    <span className="text-muted-foreground">{t('PlatformServer.queues.horizon')}</span>
                    <StatusBadge
                        group="server"
                        status={queues.horizon}
                        tone={horizonTones[queues.horizon]}
                        label={t(`PlatformServer.queues.status.${queues.horizon}`)}
                    />
                    <Button asChild size="sm" variant="outline">
                        {/* Horizon is its own app, not an Inertia page. */}
                        <a href="/horizon">{t('PlatformServer.queues.open')}</a>
                    </Button>
                </div>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('PlatformServer.queues.colQueue')}</TableHead>
                            <TableHead className="text-right">{t('PlatformServer.queues.colPending')}</TableHead>
                            <TableHead className="text-right">{t('PlatformServer.queues.colFailed')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {queues.queues.map((queue) => (
                            <TableRow key={queue.name}>
                                <TableCell className="font-mono">{queue.name}</TableCell>
                                <TableCell className="text-right tabular-nums">{count(queue.pending)}</TableCell>
                                <TableCell className="text-right tabular-nums">{count(queue.failed)}</TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Section>

            <Section title={t('PlatformServer.backups.title')} description={t('PlatformServer.backups.note')}>
                <Facts
                    rows={(['pgbackrest', 'r2'] as const).map((key) => [
                        t(`PlatformServer.backups.${key}`),
                        <StatusBadge
                            key={key}
                            group="server"
                            status={backups[key] ? 'configured' : 'not_configured'}
                            tone={backups[key] ? 'success' : 'neutral'}
                            label={t(`PlatformServer.backups.${backups[key] ? 'configured' : 'notConfigured'}`)}
                        />,
                    ])}
                />
            </Section>

            <Section title={t('PlatformServer.migrations.title')}>
                <div className="grid gap-4">
                    <Facts
                        rows={[
                            [
                                t('PlatformServer.migrations.central'),
                                <MigrationBadge key="central" value={migrations.central} t={t} />,
                            ],
                            [
                                t('PlatformServer.migrations.reference'),
                                <MigrationBadge key="reference" value={migrations.reference} t={t} />,
                            ],
                        ]}
                    />
                    {migrations.schools.length === 0 ? (
                        <p className="text-muted-foreground">{t('PlatformServer.migrations.noSchools')}</p>
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('PlatformServer.migrations.colSchool')}</TableHead>
                                    <TableHead>{t('PlatformServer.migrations.colStatus')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {migrations.schools.map((school, index) => (
                                    <TableRow key={`${school.name}-${index}`}>
                                        <TableCell className="font-medium">{school.name}</TableCell>
                                        <TableCell>
                                            <MigrationBadge value={school} t={t} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </div>
            </Section>
        </div>
    );
}

KondisiServer.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
