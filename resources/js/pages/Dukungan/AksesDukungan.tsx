import { router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

/**
 * Support access (D-209): the school decides whether, until when and with which role the platform's support
 * team may sign in, and sees every support visit. Props come from SchoolSupportAccessController::show().
 */

export interface SupportGrantProps {
    role: string;
    roleLabel: string;
    startsAt: string;
    until: string;
    grantedByName: string | null;
}

export interface SupportRoleOption {
    value: string;
    label: string;
    description: string;
}

export interface SupportSessionRow {
    id: string;
    platformUserName: string;
    startedAt: string | null;
    lastSeenAt: string | null;
    endedAt: string | null;
    endReason: string | null;
    open: boolean;
}

export interface AksesDukunganProps {
    planAllows: boolean;
    grant: SupportGrantProps | null;
    roles: SupportRoleOption[];
    defaultRole: string;
    maxDays: number;
    defaultUntil: string;
    latestUntil: string;
    timezone: string;
    sessions: SupportSessionRow[];
}

const BASE_URL = '/pengguna/keamanan/akses-dukungan';

/** "Y-m-d\TH:i" in the school's time zone, for the datetime-local input. */
function localInputValue(iso: string, timeZone: string): string {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-CA', {
            timeZone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(new Date(iso))
            .map((part) => [part.type, part.value]),
    );

    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

export default function AksesDukungan({
    planAllows,
    grant,
    roles,
    defaultRole,
    maxDays,
    defaultUntil,
    latestUntil,
    timezone,
    sessions,
}: AksesDukunganProps) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    const { confirm, dialog } = useConfirm();
    const when = (iso: string) =>
        formatDate(iso, locale, { dateStyle: 'long', timeStyle: 'short', timeZone: timezone });

    const form = useForm({
        until: grant ? localInputValue(grant.until, timezone) : defaultUntil,
        role: grant?.role ?? defaultRole,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(BASE_URL, { preserveScroll: true });
    };

    const stop = async () => {
        const ok = await confirm({
            title: t('Dukungan.school.stopTitle'),
            description: t('Dukungan.school.stopDescription'),
            confirmLabel: t('Dukungan.school.stop'),
            tone: 'destructive',
        });

        if (ok) {
            router.delete(BASE_URL, { preserveScroll: true });
        }
    };

    const endSession = async (session: SupportSessionRow) => {
        const ok = await confirm({
            title: t('Dukungan.school.endSessionTitle', { name: session.platformUserName }),
            description: t('Dukungan.school.endSessionDescription'),
            confirmLabel: t('Dukungan.school.endSession'),
            tone: 'destructive',
        });

        if (ok) {
            router.delete(`${BASE_URL}/sesi/${session.id}`, { preserveScroll: true });
        }
    };

    const selectedRole = roles.find((role) => role.value === form.data.role);

    return (
        <div className="flex flex-col gap-6">
            {grant ? (
                <Notice tone="warning">
                    <strong>{t('Dukungan.school.statusOn')}</strong>
                    <br />
                    {t('Dukungan.school.statusOnDetail', {
                        until: when(grant.until),
                        role: grant.roleLabel,
                        by: grant.grantedByName ?? '-',
                    })}
                </Notice>
            ) : (
                <Notice tone="info">
                    <strong>{t('Dukungan.school.statusOff')}</strong>
                    <br />
                    {t('Dukungan.school.statusOffDetail')}
                </Notice>
            )}

            {!planAllows && <Notice tone="error">{t('Dukungan.school.planOff')}</Notice>}

            <Card>
                <CardHeader>
                    <CardTitle>{t(grant ? 'Dukungan.school.formEditTitle' : 'Dukungan.school.formTitle')}</CardTitle>
                    <CardDescription>{t('Dukungan.school.noChildData')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="support-until">{t('Dukungan.school.until')}</Label>
                            <Input
                                id="support-until"
                                type="datetime-local"
                                className="w-fit"
                                value={form.data.until}
                                max={latestUntil}
                                onChange={(event) => form.setData('until', event.target.value)}
                                aria-invalid={form.errors.until ? true : undefined}
                                aria-describedby="support-until-help"
                                disabled={!planAllows}
                                required
                            />
                            <p id="support-until-help" className="text-sm text-muted-foreground">
                                {t('Dukungan.school.untilHelp', { days: maxDays })}
                            </p>
                            {form.errors.until && <p className="text-sm text-destructive">{form.errors.until}</p>}
                        </div>

                        <div className="flex flex-col gap-2">
                            <Label htmlFor="support-role">{t('Dukungan.school.role')}</Label>
                            <Select
                                value={form.data.role}
                                onValueChange={(value) => form.setData('role', value)}
                                disabled={!planAllows}
                            >
                                <SelectTrigger
                                    id="support-role"
                                    className="w-full sm:w-80"
                                    aria-invalid={form.errors.role ? true : undefined}
                                    aria-describedby="support-role-help"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {roles.map((role) => (
                                        <SelectItem key={role.value} value={role.value}>
                                            {role.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <p id="support-role-help" className="text-sm text-muted-foreground">
                                {selectedRole?.description ?? t('Dukungan.school.roleHelp')}
                            </p>
                            {form.errors.role && <p className="text-sm text-destructive">{form.errors.role}</p>}
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={!planAllows || form.processing}>
                                {t(grant ? 'Dukungan.school.update' : 'Dukungan.school.start')}
                            </Button>
                            {grant && (
                                <Button type="button" variant="destructive" onClick={() => void stop()}>
                                    {t('Dukungan.school.stop')}
                                </Button>
                            )}
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('Dukungan.school.sessionsTitle')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {sessions.length === 0 ? (
                        <EmptyState icon="inbox:rounded-bulk" title={t('Dukungan.school.sessionsEmpty')} />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('Dukungan.school.colName')}</TableHead>
                                    <TableHead>{t('Dukungan.school.colStarted')}</TableHead>
                                    <TableHead>{t('Dukungan.school.colEnded')}</TableHead>
                                    <TableHead>{t('Dukungan.school.colReason')}</TableHead>
                                    <TableHead className="w-0" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {sessions.map((session) => (
                                    <TableRow key={session.id}>
                                        <TableCell className="font-medium">{session.platformUserName}</TableCell>
                                        <TableCell>{session.startedAt ? when(session.startedAt) : '-'}</TableCell>
                                        <TableCell>{session.endedAt ? when(session.endedAt) : '-'}</TableCell>
                                        <TableCell>
                                            {session.open ? (
                                                <StatusBadge
                                                    group="support"
                                                    status="open"
                                                    tone="warning"
                                                    label={t('Dukungan.school.active')}
                                                />
                                            ) : session.endReason ? (
                                                t(`Dukungan.reasons.${session.endReason}`)
                                            ) : (
                                                '-'
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {session.open && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => void endSession(session)}
                                                >
                                                    {t('Dukungan.school.endSession')}
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </CardContent>
            </Card>

            {dialog}
        </div>
    );
}

AksesDukungan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
