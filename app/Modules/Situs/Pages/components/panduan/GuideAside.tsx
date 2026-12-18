import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

const DOCUMENTS = ['familyCard', 'birthCertificate', 'report', 'photo'] as const;
const TIPS = ['phone', 'data', 'early'] as const;

/** Side column of the guide: documents usually asked for, tips, and where to get help. */
export function GuideAside({ requirementsUrl, qnaUrl }: { requirementsUrl: string | null; qnaUrl: string | null }) {
    const t = useT();

    return (
        <div className="flex flex-col gap-4">
            <section aria-labelledby="guide-documents" className="rounded-xl border bg-card p-5">
                <h2 id="guide-documents" className="mb-3 flex items-center gap-2 font-semibold">
                    <Icon name="file-01" className="size-5 text-primary" />
                    {t('SitusPanduan.documentsTitle')}
                </h2>
                <ul className="flex flex-col gap-2">
                    {DOCUMENTS.map((key) => (
                        <li key={key} className="flex items-start gap-2">
                            <Icon name="checkmark-circle-02" className="mt-0.5 size-4 shrink-0 text-primary" />
                            <span>{t(`SitusPanduan.documents.${key}`)}</span>
                        </li>
                    ))}
                </ul>
                <p className="mt-3 text-sm text-muted-foreground">{t('SitusPanduan.documentsNote')}</p>
                {requirementsUrl && (
                    <Button asChild size="sm" variant="link" className="mt-1 px-0">
                        <a href={requirementsUrl}>
                            {t('SitusPanduan.steps.requirements.action')}
                            <Icon name="arrow-right-01-round" flipRtl />
                        </a>
                    </Button>
                )}
            </section>

            <section aria-labelledby="guide-tips" className="rounded-xl border bg-card p-5">
                <h2 id="guide-tips" className="mb-3 flex items-center gap-2 font-semibold">
                    <Icon name="sparkles" className="size-5 text-primary" />
                    {t('SitusPanduan.tipsTitle')}
                </h2>
                <ul className="flex flex-col gap-2">
                    {TIPS.map((key) => (
                        <li key={key} className="flex items-start gap-2">
                            <Icon name="tick-02" className="mt-0.5 size-4 shrink-0 text-primary" />
                            <span>{t(`SitusPanduan.tips.${key}`)}</span>
                        </li>
                    ))}
                </ul>
            </section>

            <section aria-labelledby="guide-help" className="rounded-xl border bg-muted/40 p-5">
                <h2 id="guide-help" className="mb-1 flex items-center gap-2 font-semibold">
                    <Icon name="help-circle" className="size-5 text-primary" />
                    {t('SitusPanduan.helpTitle')}
                </h2>
                <p className="text-sm text-muted-foreground">{t('SitusPanduan.helpText')}</p>
                {qnaUrl && (
                    <Button asChild size="sm" variant="outline" className="mt-3">
                        <a href={qnaUrl}>
                            <Icon name="message-question" />
                            {t('SitusPanduan.helpQna')}
                        </a>
                    </Button>
                )}
            </section>
        </div>
    );
}
