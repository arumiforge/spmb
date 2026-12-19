import { usePage } from '@inertiajs/react';

import { useT } from '@/lib/i18n';
import { formatNumber } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { Section } from './Section';

type Step = App.Modules.Situs.Data.PersyaratanData['steps'][number];

/** The stages of the school's registration flow, numbered; one column on phones, a row of cards from md. */
export function FlowSteps({ steps }: { steps: Step[] }) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;

    return (
        <Section
            id="langkah"
            icon="arrow-right-double-round"
            title={t('SitusPersyaratan.steps.title')}
            lead={t('SitusPersyaratan.steps.lead')}
        >
            <ol className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                {steps.map((step, index) => (
                    <li key={step} className="flex gap-4 rounded-xl border bg-card p-4">
                        <span
                            aria-hidden="true"
                            className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary font-semibold text-primary-foreground"
                        >
                            {formatNumber(index + 1, locale)}
                        </span>
                        <div className="min-w-0">
                            <h3 className="font-semibold">{t(`SitusPersyaratan.steps.${step}.title`)}</h3>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {t(`SitusPersyaratan.steps.${step}.text`)}
                            </p>
                        </div>
                    </li>
                ))}
            </ol>
        </Section>
    );
}
