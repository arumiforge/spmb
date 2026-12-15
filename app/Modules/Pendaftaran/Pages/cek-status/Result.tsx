import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { AdmissionResult } from './types';

/**
 * The announced admission result on the status page (D-124): outcome, class placed in, the committee's note,
 * the school's note under every result and a link to the public announcement. Only rendered when the server
 * sends a result, which it does only once the result announcement is visible.
 */
export function Result({ result }: { result: AdmissionResult }) {
    const t = useT();

    return (
        <div className="flex flex-col gap-4" data-testid="cek-status-result">
            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                <div className="rounded-lg border bg-muted/30 p-4">
                    <dt className="text-muted-foreground">{t('CekStatus.resultOutcome')}</dt>
                    <dd className="text-xl font-semibold" data-field="outcome">
                        <bdi>{result.outcomeLabel}</bdi>
                    </dd>
                </div>
                {result.className && (
                    <div className="rounded-lg border bg-muted/30 p-4">
                        <dt className="text-muted-foreground">{t('CekStatus.resultClass')}</dt>
                        <dd className="text-xl font-semibold" data-field="class">
                            <bdi>{result.className}</bdi>
                        </dd>
                    </div>
                )}
            </dl>
            {result.note && (
                <div className="flex flex-col gap-1 text-sm">
                    <p className="text-muted-foreground">{t('CekStatus.resultStaffNote')}</p>
                    <p className="break-words whitespace-pre-line" data-field="note">
                        <bdi>{result.note}</bdi>
                    </p>
                </div>
            )}
            {result.resultNote && (
                <p className="flex items-start gap-2 rounded-lg border p-3 text-sm" data-field="result-note">
                    <Icon name="information-circle" className="mt-0.5 size-4 shrink-0" />
                    <span className="break-words">{result.resultNote}</span>
                </p>
            )}
            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-muted-foreground">
                    {t('CekStatus.resultAnnounced', [result.announcement.date])} <bdi>{result.announcement.title}</bdi>
                </p>
                <Button asChild variant="outline" className="self-start">
                    <a href={result.announcement.url} data-testid="cek-status-result-announcement">
                        <Icon name="megaphone-01" />
                        {t('CekStatus.resultRead')}
                    </a>
                </Button>
            </div>
        </div>
    );
}
