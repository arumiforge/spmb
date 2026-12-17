import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatNumber } from '@/pages/dashboard';

/** The `reregistration` prop of App/Dashboard (Modules\DaftarUlang\Services\ReregistrationStats::dashboard). */
export interface ReregistrationBlock {
    year: string | null;
    /** Children of the current year who may re-register (accepted and announced). */
    total: number;
    interviewDone: number;
    statuses: Array<{ value: string; label: string; count: number; url: string | null }>;
    links: { list: string | null; lookup: string | null };
}

/**
 * "Daftar ulang" card of the dashboard home (overhaul stage 15, D-160): how many accepted children there are,
 * how many per re-registration status (each linking to the filtered list) and how many finished the interview.
 */
export function DashboardReregistration({ data }: { data: ReregistrationBlock }) {
    const t = useT();

    return (
        <Card data-testid="dasbor-daftar-ulang">
            <CardHeader>
                <CardTitle>{t('Dasbor.reregistration.title')}</CardTitle>
                {data.year && <CardDescription>{t('Dasbor.year', [data.year])}</CardDescription>}
            </CardHeader>
            <CardContent className="grid gap-4">
                {data.total === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('Dasbor.reregistration.empty')}</p>
                ) : (
                    <>
                        <p className="text-3xl font-semibold tabular-nums">
                            {t('Dasbor.reregistration.eligible', [formatNumber(data.total)])}
                        </p>
                        <ul className="grid gap-2">
                            {data.statuses.map((item) => {
                                const badge = (
                                    <StatusBadge group="reregistration" status={item.value} label={item.label} />
                                );

                                return (
                                    <li key={item.value} className="flex items-center justify-between gap-3 text-sm">
                                        {item.url ? (
                                            <a href={item.url} className="hover:underline">
                                                {badge}
                                            </a>
                                        ) : (
                                            badge
                                        )}
                                        <span className="font-semibold tabular-nums">{formatNumber(item.count)}</span>
                                    </li>
                                );
                            })}
                            <li className="flex items-center justify-between gap-3 border-t pt-2 text-sm">
                                <span>{t('Dasbor.reregistration.interviewDone')}</span>
                                <span className="font-semibold tabular-nums" data-count="wawancara">
                                    {formatNumber(data.interviewDone)}
                                </span>
                            </li>
                        </ul>
                    </>
                )}
                {(data.links.lookup || data.links.list) && (
                    <div className="flex flex-wrap gap-2">
                        {data.links.lookup && (
                            <Button size="sm" asChild>
                                <a href={data.links.lookup}>
                                    <Icon name="qr-code" />
                                    {t('Dasbor.reregistration.openLookup')}
                                </a>
                            </Button>
                        )}
                        {data.links.list && (
                            <Button variant="outline" size="sm" asChild>
                                <a href={data.links.list}>
                                    <Icon name="task-01" />
                                    {t('Dasbor.reregistration.openList')}
                                </a>
                            </Button>
                        )}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
