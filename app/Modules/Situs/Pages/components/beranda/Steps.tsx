import type { SharedProps } from '@/types';
import { Icon, type IconName } from '@/icons/Icon';
import { formatNumber } from '@/lib/locale';
import { useT } from '@/lib/i18n';

import { HomeSection } from './HomeSection';
import type { BerandaStep } from './types';

const ICONS: Record<BerandaStep, IconName> = {
    registration: 'user-add-01',
    documents: 'clipboard',
    test: 'note-edit',
    interview: 'user-group',
    announcement: 'megaphone-01',
    reregistration: 'task-01',
};

interface StepsProps {
    title: string | null;
    steps: BerandaStep[];
    locale: SharedProps['locale'];
    muted: boolean;
}

/** "Cara mendaftar": the stages the school's flow has switched on, in order. */
export function Steps({ title, steps, locale, muted }: StepsProps) {
    const t = useT();

    if (steps.length === 0) {
        return null;
    }

    return (
        <HomeSection
            id="steps"
            title={title ?? t('SitusBeranda.steps.title')}
            intro={t('SitusBeranda.steps.intro')}
            muted={muted}
        >
            <ol className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {steps.map((step, index) => (
                    <li
                        key={step}
                        className="flex gap-4 rounded-xl border bg-card p-4"
                        data-testid="home-step"
                        data-step={step}
                    >
                        <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <Icon name={ICONS[step]} className="size-5" />
                        </span>
                        <div className="flex flex-col gap-1">
                            <p className="text-xs font-semibold text-primary">
                                {t('SitusBeranda.steps.step', { n: formatNumber(index + 1, locale) })}
                            </p>
                            <p className="font-semibold">{t(`SitusBeranda.steps.${step}.title`)}</p>
                            <p className="text-sm text-muted-foreground">{t(`SitusBeranda.steps.${step}.text`)}</p>
                        </div>
                    </li>
                ))}
            </ol>
        </HomeSection>
    );
}
