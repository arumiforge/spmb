import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { mulai } from '@/routes/pendaftaran/draf';

import { requestJson, type InvalidBody } from './api';
import { FullBadge } from './Fields';
import { localDateTime } from './format';
import type { Availability, ClassChoiceProps, DraftState, FormProps, Wave } from './types';

export interface Started {
    draft: DraftState;
    form: FormProps;
}

export interface ClassChoiceScreenProps {
    choice: ClassChoiceProps;
    availability: Availability;
    locale: string;
    onStarted: (started: Started) => void;
}

function waveTone(wave: Wave): string {
    return wave.status === 'open' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground';
}

/** First screen: the class, the method question, the open wave and the steps ahead; or why it is closed (D-240). */
export function ClassChoiceScreen({ choice, availability, locale, onStarted }: ClassChoiceScreenProps) {
    const t = useT();
    const choosable = choice.classes.filter((option) => !option.full);
    const [classId, setClassId] = useState<string>(
        choice.classes.length === 1 && choosable.length === 1 ? String(choosable[0]?.id) : '',
    );
    const [method, setMethod] = useState<string>(choice.method_question ? '' : 'mandiri');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [closed, setClosed] = useState<Availability | null>(availability.open ? null : availability);
    const [busy, setBusy] = useState(false);
    const when = (value: string | null) => localDateTime(value, locale, choice.timezone);

    const start = async () => {
        const missing: Record<string, string> = {};
        if (classId === '') {
            missing.class_type_id = t('Pendaftaran.page.choose.classMissing');
        }
        if (choice.method_question && method === '') {
            missing.method = t('Pendaftaran.page.choose.methodMissing');
        }
        setErrors(missing);
        if (Object.keys(missing).length > 0) {
            return;
        }

        setBusy(true);
        const body: Record<string, unknown> = { class_type_id: Number(classId), locale };
        if (choice.method_question) {
            body.method = method;
        }
        const result = await requestJson<Started & InvalidBody & { availability?: Availability }>(
            'POST',
            mulai.url(),
            body,
        );
        setBusy(false);

        if (result.status === 201 && result.data?.draft && result.data.form) {
            onStarted({ draft: result.data.draft, form: result.data.form });

            return;
        }
        if (result.data?.availability && !result.data.availability.open) {
            setClosed(result.data.availability);

            return;
        }
        const server = result.data?.errors ?? {};
        setErrors(
            Object.keys(server).length > 0
                ? Object.fromEntries(Object.entries(server).map(([key, list]) => [key, list[0] ?? '']))
                : { form: result.data?.message ?? t('Pendaftaran.page.network') },
        );
    };

    if (closed) {
        return (
            <section className="flex flex-col gap-4 rounded-xl border p-5" data-testid="daftar-closed">
                <div className="flex items-start gap-3">
                    <Icon name="calendar-03" className="mt-0.5 size-6 text-primary" />
                    <div className="flex flex-col gap-2">
                        <h2 className="text-lg font-semibold">{t('Pendaftaran.page.closed.title')}</h2>
                        <p data-testid="daftar-closed-message">{closed.message ?? t('Pendaftaran.drafts.closed')}</p>
                        {closed.next_opening && (
                            <p className="font-medium" data-testid="daftar-next-opening">
                                {closed.next_opening}
                            </p>
                        )}
                        <p className="text-sm text-muted-foreground">{t('Pendaftaran.page.closed.help')}</p>
                    </div>
                </div>
                {choice.waves.length > 0 && <WaveList waves={choice.waves} when={when} />}
            </section>
        );
    }

    return (
        <div className="flex flex-col gap-6" data-testid="daftar-choose">
            <div className="flex flex-col gap-1">
                <h2 className="text-xl font-semibold">{t('Pendaftaran.page.choose.title')}</h2>
                <p className="text-muted-foreground">{t('Pendaftaran.page.choose.lead')}</p>
                {choice.academic_year && (
                    <p className="text-sm" data-testid="daftar-academic-year">
                        {t('Pendaftaran.page.choose.academicYear', { year: choice.academic_year.name })}
                    </p>
                )}
            </div>

            {choice.waves.length > 0 && <WaveList waves={choice.waves} when={when} />}

            <fieldset className="flex flex-col gap-3">
                <legend className="mb-2 font-medium">{t('Pendaftaran.page.choose.classes')}</legend>
                {choice.classes.length === 0 ? (
                    <p className="text-muted-foreground">{t('Pendaftaran.page.choose.noClasses')}</p>
                ) : (
                    <RadioGroup
                        value={classId}
                        onValueChange={setClassId}
                        className="grid gap-2"
                        aria-invalid={errors.class_type_id ? true : undefined}
                    >
                        {choice.classes.map((option) => (
                            <label
                                key={option.id}
                                htmlFor={`daftar-class-${option.id}`}
                                className={cn(
                                    'flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border p-4 has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5',
                                    option.full && 'cursor-not-allowed opacity-60',
                                )}
                            >
                                <RadioGroupItem
                                    id={`daftar-class-${option.id}`}
                                    value={String(option.id)}
                                    disabled={option.full === true}
                                    className="mt-1"
                                    data-testid={`daftar-class-${option.code}`}
                                />
                                <span className="flex flex-col gap-1">
                                    <span className="flex flex-wrap items-center gap-2">
                                        <span className="font-medium">{option.name}</span>
                                        {option.full && <FullBadge>{t('Pendaftaran.page.choose.full')}</FullBadge>}
                                    </span>
                                    {option.description && (
                                        <span className="text-sm text-muted-foreground">{option.description}</span>
                                    )}
                                </span>
                            </label>
                        ))}
                    </RadioGroup>
                )}
                {errors.class_type_id && (
                    <p className="text-sm text-destructive" role="alert">
                        {errors.class_type_id}
                    </p>
                )}
            </fieldset>

            {choice.method_question && (
                <fieldset className="flex flex-col gap-3">
                    <legend className="mb-2 font-medium">{t('Pendaftaran.methods.question')}</legend>
                    <RadioGroup
                        value={method}
                        onValueChange={setMethod}
                        className="grid gap-2"
                        aria-invalid={errors.method ? true : undefined}
                    >
                        {choice.methods.map((option) => (
                            <label
                                key={option.value}
                                htmlFor={`daftar-method-${option.value}`}
                                className="flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border p-4 has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                            >
                                <RadioGroupItem
                                    id={`daftar-method-${option.value}`}
                                    value={option.value}
                                    className="mt-1"
                                    data-testid={`daftar-method-${option.value}`}
                                />
                                <span className="flex flex-col gap-1">
                                    <span className="font-medium">{option.label}</span>
                                    <span className="text-sm text-muted-foreground">{option.help}</span>
                                </span>
                            </label>
                        ))}
                    </RadioGroup>
                    {errors.method && (
                        <p className="text-sm text-destructive" role="alert">
                            {errors.method}
                        </p>
                    )}
                </fieldset>
            )}

            {choice.stages.length > 0 && (
                <section className="flex flex-col gap-2" aria-labelledby="daftar-stages-title">
                    <h3 id="daftar-stages-title" className="font-medium">
                        {t('Pendaftaran.page.choose.stages')}
                    </h3>
                    <ol className="flex flex-col gap-1.5 text-sm" data-testid="daftar-stages">
                        {choice.stages.map((stage, index) => (
                            <li key={stage.key} className="flex items-center gap-2">
                                <span className="flex size-6 items-center justify-center rounded-full bg-muted text-xs font-medium">
                                    {index + 1}
                                </span>
                                {stage.label}
                            </li>
                        ))}
                    </ol>
                </section>
            )}

            {errors.form && (
                <p className="text-sm text-destructive" role="alert">
                    {errors.form}
                </p>
            )}

            <Button
                type="button"
                size="lg"
                className="h-12 w-full sm:w-auto"
                disabled={busy || choosable.length === 0}
                onClick={() => void start()}
                data-testid="daftar-start"
            >
                {busy ? t('Pendaftaran.page.choose.starting') : t('Pendaftaran.page.choose.start')}
                <Icon name="arrow-right-01-round" flipRtl className="size-5" />
            </Button>
        </div>
    );
}

function WaveList({ waves, when }: { waves: Wave[]; when: (value: string | null) => string | null }) {
    const t = useT();

    return (
        <section className="flex flex-col gap-2" aria-labelledby="daftar-waves-title">
            <h3 id="daftar-waves-title" className="font-medium">
                {t('Pendaftaran.page.choose.waves')}
            </h3>
            <ul className="flex flex-col gap-2" data-testid="daftar-waves">
                {waves.map((wave) => (
                    <li
                        key={wave.id}
                        className={cn(
                            'flex flex-col gap-1 rounded-lg border p-3',
                            wave.status === 'open' && 'border-primary',
                        )}
                        data-testid={`daftar-wave-${wave.id}`}
                    >
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="font-medium">{wave.name}</span>
                            <Badge className={waveTone(wave)}>{wave.status_label}</Badge>
                        </div>
                        {wave.opens_at && wave.closes_at && (
                            <span className="text-sm text-muted-foreground">
                                {t('Pendaftaran.page.choose.waveDates', {
                                    from: when(wave.opens_at) ?? '',
                                    until: when(wave.closes_at) ?? '',
                                })}
                            </span>
                        )}
                    </li>
                ))}
            </ul>
        </section>
    );
}
