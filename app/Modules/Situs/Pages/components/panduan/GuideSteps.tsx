import { Button } from '@/components/ui/button';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

export interface GuideStep {
    key: string;
    icon: IconName;
    /** Link of the step's button; the button is left out when the page does not exist (yet). */
    url?: string | null;
}

/** The registration steps as a numbered list: number, icon, title, short text and an optional link. */
export function GuideSteps({ steps }: { steps: GuideStep[] }) {
    const t = useT();

    return (
        <ol className="relative flex flex-col gap-4" data-testid="guide-steps">
            {steps.map((step, index) => (
                <li key={step.key} className="flex gap-4 rounded-xl border bg-card p-4 sm:p-5">
                    <div className="flex flex-col items-center gap-2">
                        <span
                            aria-hidden="true"
                            className="ltr-isi flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-lg font-bold text-primary-foreground"
                        >
                            {index + 1}
                        </span>
                    </div>
                    <div className="flex min-w-0 flex-1 flex-col gap-2">
                        <p className="text-sm font-medium text-muted-foreground">
                            {t.or('SitusPanduan.step', 'Langkah {n}', { n: index + 1 })}
                        </p>
                        <h3 className="flex items-center gap-2 text-lg font-semibold">
                            <Icon name={step.icon} className="size-5 shrink-0 text-primary" />
                            {t(`SitusPanduan.steps.${step.key}.title`)}
                        </h3>
                        <p className="leading-relaxed text-muted-foreground">
                            {t(`SitusPanduan.steps.${step.key}.text`)}
                        </p>
                        {step.url && (
                            <div>
                                <Button asChild size="sm" variant={step.key === 'form' ? 'default' : 'outline'}>
                                    <a href={step.url}>
                                        {t(`SitusPanduan.steps.${step.key}.action`)}
                                        <Icon name="arrow-right-01-round" flipRtl />
                                    </a>
                                </Button>
                            </div>
                        )}
                    </div>
                </li>
            ))}
        </ol>
    );
}
