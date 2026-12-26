import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatNumber, useDocumentLanguage } from '@/lib/locale';
import { cn } from '@/lib/utils';

import type { AiState } from './admin-types';

/** In plain words: whether AI answers work now, what the plan allows per day and how much is used today. */
export function AiStatus({ ai, enabled }: { ai: AiState; enabled: boolean }) {
    const t = useT();
    const { locale } = useDocumentLanguage();
    const usedUp = ai.limit !== null && ai.used >= ai.limit;
    const works = ai.limit !== 0 && ai.ready && !usedUp;

    const lines =
        ai.limit === 0
            ? [t('AsistenAdmin.ai.notInPlan')]
            : [
                  t(
                      !ai.ready
                          ? 'AsistenAdmin.ai.notReady'
                          : usedUp
                            ? 'AsistenAdmin.ai.usedUp'
                            : enabled
                              ? 'AsistenAdmin.ai.ready'
                              : 'AsistenAdmin.ai.readyOff',
                  ),
                  ai.limit === null
                      ? t('AsistenAdmin.ai.unlimited')
                      : t('AsistenAdmin.ai.limit', [formatNumber(ai.limit, locale)]),
                  t('AsistenAdmin.ai.used', [formatNumber(ai.used, locale)]),
              ];

    return (
        <div
            data-testid="asisten-ai-status"
            className="flex items-start gap-3 rounded-lg border bg-muted/40 p-3 text-sm"
        >
            <Icon
                name={works ? 'sparkles' : 'information-circle'}
                className={cn('mt-0.5 size-5 shrink-0', works ? 'text-primary' : 'text-muted-foreground')}
                aria-hidden
            />
            <div className="flex min-w-0 flex-col gap-1">
                {lines.map((line) => (
                    <p key={line}>{line}</p>
                ))}
            </div>
        </div>
    );
}
