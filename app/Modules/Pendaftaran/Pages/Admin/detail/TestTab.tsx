import { EmptyState, StatusBadge } from '@/components/spmb';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useT } from '@/lib/i18n';

import type { TestInfo } from './types';

/** Tes tab: the assigned session, room, seat and attendance, or why there is no schedule yet. */
export function TestTab({ test }: { test: TestInfo }) {
    const t = useT();
    const { schedule } = test;

    if (!schedule) {
        return (
            <Card>
                <CardContent>
                    <EmptyState
                        compact
                        icon="time-schedule:rounded-bulk"
                        title={test.pending ? t('Pendaftar.test.pendingTitle') : t('Pendaftar.test.noneTitle')}
                        description={test.pending ? t('Pendaftar.test.pendingText') : t('Pendaftar.test.noneText')}
                    />
                </CardContent>
            </Card>
        );
    }

    const rows: Array<[string, string]> = [
        [t('Pendaftar.test.day'), schedule.day],
        [t('Pendaftar.test.time'), schedule.time],
        ...(schedule.session ? [[t('Pendaftar.test.session'), schedule.session] as [string, string]] : []),
        [t('Pendaftar.test.room'), schedule.room],
        ...(schedule.location ? [[t('Pendaftar.test.location'), schedule.location] as [string, string]] : []),
        [t('Pendaftar.test.seat'), schedule.seat === null ? t('Pendaftar.test.noSeat') : String(schedule.seat)],
    ];

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>
                    <h3>{t('Pendaftar.test.title')}</h3>
                </CardTitle>
            </CardHeader>
            <CardContent>
                <dl className="grid gap-x-4 gap-y-2 text-sm sm:grid-cols-[minmax(10rem,1fr)_3fr]">
                    {rows.map(([label, value]) => (
                        <div key={label} className="contents">
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="font-medium">{value}</dd>
                        </div>
                    ))}
                    <dt className="text-muted-foreground">{t('Pendaftar.test.attendance')}</dt>
                    <dd className="flex flex-wrap items-center gap-2">
                        <StatusBadge group="test" status={schedule.attendance} />
                        {schedule.attendedAt && (
                            <span className="text-xs text-muted-foreground">
                                {t('Pendaftar.test.attendedAt', [schedule.attendedAt])}
                            </span>
                        )}
                    </dd>
                </dl>
            </CardContent>
        </Card>
    );
}
