import { EmptyState } from '@/components/spmb';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { HistoryEntry } from './types';

/** Riwayat tab: every class, wave and status change, newest first, with the reason and the staff member. */
export function HistoryTab({ history }: { history: HistoryEntry[] }) {
    const t = useT();

    return (
        <Card className="py-0">
            <CardContent className="px-0">
                {history.length === 0 ? (
                    <EmptyState compact icon="time-schedule:rounded-bulk" title={t('Pendaftar.history.empty')} />
                ) : (
                    <ol className="flex flex-col divide-y">
                        {history.map((entry) => (
                            <li key={entry.id} className="flex flex-col gap-1 px-6 py-4 text-sm">
                                <div className="flex flex-wrap items-baseline justify-between gap-2">
                                    <p className="font-semibold">{entry.label}</p>
                                    <p className="text-xs text-muted-foreground">{entry.at}</p>
                                </div>
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="text-muted-foreground">
                                        {entry.from ?? t('Pendaftar.history.start')}
                                    </span>
                                    <Icon
                                        name="arrow-right-01-round"
                                        flipRtl
                                        className="size-4 text-muted-foreground"
                                        label={t('Pendaftar.history.to')}
                                    />
                                    <span className="font-medium">{entry.to ?? t('Pendaftar.empty')}</span>
                                </p>
                                {entry.reason && (
                                    <p className="text-muted-foreground">
                                        {t('Pendaftar.history.reason', [entry.reason])}
                                    </p>
                                )}
                                <p className="text-xs text-muted-foreground">
                                    {entry.by ?? t('Pendaftar.history.byNobody')}
                                </p>
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}
