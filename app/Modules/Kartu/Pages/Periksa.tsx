import { Head, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Icon, type IconName } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { type CardCheckState, cardFacts, type PeriksaProps } from './periksa';

const looks: Record<CardCheckState, { icon: IconName; tone: string; title: string; text: string }> = {
    valid: {
        icon: 'checkmark-circle-02',
        tone: 'text-emerald-600 dark:text-emerald-400',
        title: 'Kartu.validTitle',
        text: 'Kartu.validText',
    },
    cancelled: {
        icon: 'alert-02',
        tone: 'text-amber-600 dark:text-amber-400',
        title: 'Kartu.invalidTitle',
        text: 'Kartu.cancelledText',
    },
    invalid: { icon: 'cancel-01', tone: 'text-destructive', title: 'Kartu.invalidTitle', text: 'Kartu.invalidText' },
    throttled: {
        icon: 'clock-01',
        tone: 'text-muted-foreground',
        title: 'Kartu.tooManyTitle',
        text: 'Kartu.tooManyChecks',
    },
};

/**
 * /kartu/<token>: the page the QR code on a registration card opens. Says whether the card is valid and shows a
 * few facts to compare with the child in front of you; staff get a link to the full record.
 */
export default function Periksa() {
    const { check, school } = usePage<PeriksaProps>().props;
    const t = useT();
    const look = looks[check.state] ?? looks.invalid;
    const facts = cardFacts(check);

    return (
        <PublicLayout>
            <Head title={t('Kartu.checkTitle')} />
            <div className="mx-auto flex w-full max-w-lg flex-col gap-4 px-4 py-8 sm:py-12">
                <section
                    className="flex flex-col items-center gap-3 rounded-xl border bg-card p-6 text-center shadow-sm sm:p-8"
                    data-testid="kartu-periksa"
                    data-state={check.state}
                >
                    <Icon name={look.icon} className={cn('size-14', look.tone)} />
                    <p className="text-sm font-medium text-muted-foreground">{t('Kartu.checkTitle')}</p>
                    <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">{t(look.title)}</h1>
                    <p className="text-muted-foreground">{t(look.text, [school.name])}</p>

                    {facts.length > 0 && (
                        <dl className="mt-2 w-full divide-y rounded-lg border text-start">
                            {facts.map((fact) => (
                                <div
                                    key={fact.key}
                                    className="flex flex-col gap-0.5 px-4 py-3 sm:flex-row sm:justify-between sm:gap-4"
                                >
                                    <dt className="text-sm text-muted-foreground">{t(fact.key)}</dt>
                                    <dd className="font-semibold break-words sm:text-end">
                                        <bdi>{fact.value}</bdi>
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    )}

                    {check.staffLink && (
                        <Button asChild className="mt-2 w-full sm:w-auto">
                            <a href={check.staffLink}>
                                <Icon name="user" />
                                {t('Kartu.openApplicant')}
                            </a>
                        </Button>
                    )}
                </section>
                <p className="flex items-start justify-center gap-2 text-center text-xs text-muted-foreground">
                    <Icon name="square-lock-02" className="size-4 shrink-0" />
                    {t('Kartu.checkPrivacy')}
                </p>
            </div>
        </PublicLayout>
    );
}
