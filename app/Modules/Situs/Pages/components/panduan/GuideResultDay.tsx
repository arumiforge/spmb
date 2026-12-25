import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

const STEPS = ['open', 'read', 'next', 'keep'] as const;

/** What a family does on the day of the results (R17); only while the school announces results here. */
export function GuideResultDay({
    statusUrl,
    announcementsUrl,
}: {
    statusUrl: string;
    announcementsUrl: string | null;
}) {
    const t = useT();

    return (
        <section
            aria-labelledby="guide-result-day"
            className="flex flex-col gap-4 rounded-xl border bg-card p-5 sm:p-6"
            data-testid="guide-result-day"
        >
            <h2 id="guide-result-day" className="flex items-center gap-2 text-xl font-semibold tracking-tight">
                <Icon name="megaphone-01" className="size-6 shrink-0 text-primary" />
                {t('SitusPanduan.resultDay.title')}
            </h2>
            <p>{t('SitusPanduan.resultDay.intro')}</p>
            <ol className="list-decimal space-y-2 ps-6 marker:font-semibold marker:text-primary">
                {STEPS.map((key) => (
                    <li key={key} className="ps-1">
                        {t(`SitusPanduan.resultDay.${key}`)}
                    </li>
                ))}
            </ol>
            <p className="rounded-lg bg-muted/50 p-3 text-sm">{t('SitusPanduan.resultDay.notYet')}</p>
            <div className="flex flex-wrap gap-2">
                <Button asChild>
                    <a href={statusUrl}>
                        <Icon name="search" />
                        {t('SitusPanduan.resultDay.status')}
                    </a>
                </Button>
                {announcementsUrl && (
                    <Button asChild variant="outline">
                        <a href={announcementsUrl}>
                            <Icon name="megaphone-01" />
                            {t('SitusPanduan.resultDay.announcements')}
                        </a>
                    </Button>
                )}
            </div>
        </section>
    );
}
