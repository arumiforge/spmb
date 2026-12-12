import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { Section } from './Section';

const STEP_ICONS: IconName[] = ['clipboard', 'note-edit', 'id', 'checkmark-badge-01'];

/**
 * "Cara mendaftar" as an ordered timeline (D-108): numbered circles joined by a line, vertical on phones and
 * horizontal from md. The circles are decoration; "Langkah N" is written in each step for screen readers.
 */
export function HowToSteps({ muted = false }: { muted?: boolean }) {
    const t = useT();

    return (
        <Section
            id="cara-mendaftar"
            title={t('SitusPublik.home.stepsTitle')}
            intro={t('SitusPublik.home.stepsIntro')}
            muted={muted}
            testId="how-to-steps"
        >
            <ol className="grid gap-0 md:grid-cols-4 md:gap-6">
                {STEP_ICONS.map((icon, i) => {
                    const last = i === STEP_ICONS.length - 1;

                    return (
                        <li key={icon} className="relative flex gap-4 pb-8 last:pb-0 md:flex-col md:pb-0">
                            {!last && (
                                <span
                                    aria-hidden="true"
                                    className="absolute start-5 top-11 bottom-1 w-px bg-border md:start-14 md:end-[-1.5rem] md:top-5 md:bottom-auto md:h-px md:w-auto"
                                />
                            )}
                            <span
                                aria-hidden="true"
                                className="relative z-10 grid size-10 shrink-0 place-items-center rounded-full bg-primary text-base font-bold text-primary-foreground ring-4 ring-background"
                            >
                                {i + 1}
                            </span>
                            <div className="flex min-w-0 flex-col gap-1.5 pt-1.5 md:pt-0">
                                <h3 className="flex items-center gap-2 text-lg leading-snug font-semibold">
                                    <Icon name={icon} className="size-5 text-primary" />
                                    <span>
                                        <span className="sr-only">{t('SitusPublik.home.step', [i + 1])}: </span>
                                        {t(`SitusPublik.home.steps.${i}.title`)}
                                    </span>
                                </h3>
                                <p className="text-sm text-muted-foreground">{t(`SitusPublik.home.steps.${i}.text`)}</p>
                            </div>
                        </li>
                    );
                })}
            </ol>
        </Section>
    );
}
