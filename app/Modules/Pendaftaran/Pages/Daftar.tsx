import { Head, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState, type FormEvent, type ReactNode } from 'react';
import { useForm, useWatch, type FieldPath } from 'react-hook-form';
import { toast } from 'sonner';

import { EmptyState } from '@/components/spmb/EmptyState';
import { RadioGroupField } from '@/components/spmb/form';
import { useConfirm } from '@/components/spmb/useConfirm';
import { Button } from '@/components/ui/button';
import { Form } from '@/components/ui/form';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { translate } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { ClassChoice } from './daftar/ClassChoice';
import { PublicCrumbs } from './daftar/PublicCrumbs';
import { DocumentsStep } from './daftar/DocumentsStep';
import { draftStorage, clearDraft, hasContent, loadDraft, saveDraft } from './daftar/draft';
import { FieldControl } from './daftar/FieldControl';
import { missingDocuments } from './daftar/hooks';
import { RegionPicker } from './daftar/RegionPicker';
import { ReviewSummary, Statements } from './daftar/ReviewStep';
import { validateStep, type FormValues, type StepContext, type Translate } from './daftar/schema';
import { SchoolPicker } from './daftar/SchoolPicker';
import { allRequiredTicked, statementsFor, useStatementTicks } from './daftar/statements';
import { Stepper } from './daftar/Stepper';
import {
    EXTRA_DEFAULTS,
    PHASES,
    REGION_LEVELS,
    firstErrorPhase,
    phaseOfErrorKey,
    sectionFields,
    stepFields,
    type Phase,
    type StepId,
} from './daftar/steps';
import { maybeText, optionsOf } from './daftar/text';
import type { DaftarClosed, DaftarProps, DaftarUpload } from './daftar/types';

const SAVE_DELAY = 600;

type ServerErrors = Record<string, string | string[] | undefined>;

/** A copy of the map without one key. */
function without<T>(map: Record<number, T>, key: number): Record<number, T> {
    const copy = { ...map };
    delete copy[key];

    return copy;
}

function firstMessage(value: string | string[] | undefined): string | undefined {
    return Array.isArray(value) ? value[0] : value;
}

/** Stable `t` (useT builds a new function on every render, which would re-subscribe the form watchers). */
function useStableT(): Translate {
    const { t: translations } = usePage<SharedProps>().props;

    return useCallback<Translate>((key, replacements) => translate(translations, key, replacements), [translations]);
}

function Group({ title, children, note }: { title: string; children: ReactNode; note?: ReactNode }) {
    return (
        <fieldset className="flex min-w-0 flex-col gap-4">
            <legend className="mb-1 text-base font-semibold">{title}</legend>
            {note}
            <div className="grid gap-5 sm:grid-cols-2">{children}</div>
        </fieldset>
    );
}

function ClosedNotice({ closed, links }: { closed: DaftarClosed; links: DaftarProps['links'] }) {
    const t = useStableT();

    return (
        <div className="rounded-xl border bg-card shadow-sm">
            <EmptyState
                icon="calendar-03"
                title={t('Daftar.closed.title')}
                description={
                    <div className="flex flex-col gap-2">
                        <p>{t(`Daftar.closed.${closed.reason}`)}</p>
                        {closed.reason === 'no_wave' && closed.nextWave && (
                            <p className="font-medium text-foreground">
                                {t('Daftar.closed.next', {
                                    name: closed.nextWave.name,
                                    date: closed.nextWave.opensAtLabel,
                                })}
                            </p>
                        )}
                        <p>{t('Daftar.closed.help')}</p>
                    </div>
                }
                action={
                    <>
                        {links?.schedule && (
                            <Button asChild>
                                <a href={links.schedule}>
                                    <Icon name="calendar-03" />
                                    {t('Daftar.closed.schedule')}
                                </a>
                            </Button>
                        )}
                        {links?.home && (
                            <Button asChild variant="outline">
                                <a href={links.home}>
                                    <Icon name="home-01" />
                                    {t('Daftar.closed.home')}
                                </a>
                            </Button>
                        )}
                    </>
                }
            />
        </div>
    );
}

/**
 * The public registration form at /daftar (overhaul stage 5): class choice (D-115) and method (D-119), then five
 * steps checked one by one (D-107), uploads inside the form (D-118), final statements per class (D-116) and a
 * browser draft of the typed values. Server-rendered: browser APIs only in effects and handlers.
 */
export default function Daftar() {
    const props = usePage<DaftarProps>().props;
    const t = useStableT();

    return (
        <PublicLayout>
            <Head title={t('Daftar.title')} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <PublicCrumbs
                    items={[{ label: t('App.home'), url: props.links?.home ?? '/' }, { label: t('Daftar.crumb') }]}
                />
                <header className="flex flex-col gap-2">
                    <h1 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">{t('Daftar.title')}</h1>
                    {!props.closed && (
                        <>
                            <p className="text-muted-foreground">{t('Daftar.intro', [props.academicYear])}</p>
                            {props.wave && (
                                <p className="flex items-center gap-2 text-sm font-medium">
                                    <Icon name="calendar-check-in-01" className="size-4 text-primary" />
                                    {t('Daftar.waveOpen', { name: props.wave.name, date: props.wave.closesAtLabel })}
                                </p>
                            )}
                        </>
                    )}
                </header>
                {props.closed ? (
                    <ClosedNotice closed={props.closed} links={props.links} />
                ) : (
                    <RegistrationForm {...props} />
                )}
            </div>
        </PublicLayout>
    );
}

function RegistrationForm({
    classes,
    statements,
    fields,
    documents,
    uploads: initialUploads,
    links,
    errors,
}: DaftarProps) {
    const t = useStableT();
    const { t: translations } = usePage<SharedProps>().props;
    const { confirm, dialog } = useConfirm();

    const defaults = useMemo<FormValues>(() => {
        const values: FormValues = { ...EXTRA_DEFAULTS };
        for (const key of Object.keys(fields)) {
            values[key] = '';
        }
        if (classes.length === 1 && classes[0]) {
            values.class_type_id = String(classes[0].id);
        }

        return values;
    }, [fields, classes]);

    const form = useForm<FormValues>({ defaultValues: defaults });
    const { control } = form;
    const [phase, setPhase] = useState<Phase>('class');
    const [uploads, setUploads] = useState<Record<number, DaftarUpload>>(() =>
        Object.fromEntries((initialUploads ?? []).map((upload) => [upload.documentTypeId, upload])),
    );
    const [docErrors, setDocErrors] = useState<Record<number, string>>({});
    const [statementError, setStatementError] = useState<string | undefined>();
    const [stepProblem, setStepProblem] = useState(false);
    const [restored, setRestored] = useState(false);
    const [processing, setProcessing] = useState(false);
    const { ticked, toggle, reset: resetTicks, clear: clearTicks, wasReset } = useStatementTicks();

    const honeypot = useRef<HTMLInputElement>(null);
    const headingRef = useRef<HTMLHeadingElement>(null);
    const ready = useRef(false);
    const phaseRef = useRef<Phase>(phase);
    const saveTimer = useRef<number | undefined>(undefined);
    const firstPhase = useRef(true);

    const context = useMemo<StepContext>(
        () => ({ fields, t, regionPicker: Boolean(links.regionChildren) }),
        [fields, t, links.regionChildren],
    );
    const classIds = useMemo(() => classes.map((klass) => String(klass.id)), [classes]);
    const classId = (useWatch({ control, name: 'class_type_id' }) as string | undefined) ?? '';
    const hasGuardian = (useWatch({ control, name: 'has_guardian' }) as string | undefined) === '1';
    const shownStatements = useMemo(() => statementsFor(classId, statements ?? []), [classId, statements]);
    const allTicked = allRequiredTicked(shownStatements, ticked);
    const chosenClass = classes.find((klass) => String(klass.id) === classId);

    // Browser draft: saved a moment after each change (never before the saved one was read back).
    const save = useCallback(() => {
        window.clearTimeout(saveTimer.current);
        if (!ready.current) {
            return;
        }
        saveTimer.current = window.setTimeout(() => {
            const values = form.getValues();
            const storage = draftStorage();
            if (!hasContent(values, defaults)) {
                clearDraft(storage);

                return;
            }
            saveDraft(storage, { step: phaseRef.current, classId: values.class_type_id ?? '', values });
        }, SAVE_DELAY);
    }, [form, defaults]);

    /** Keys checked on a phase (cleared before its new problems are put on the fields). */
    const phaseKeys = useCallback(
        (target: Phase): string[] => (target === 'class' ? ['class_type_id', 'method'] : stepFields(fields, target)),
        [fields],
    );

    /** Checks one phase and shows its problems; true when it may be left. */
    const check = useCallback(
        (target: Phase, focus: boolean): boolean => {
            if (target === 'berkas') {
                const missing = missingDocuments(documents ?? [], uploads);
                setDocErrors(
                    Object.fromEntries(
                        missing.map((document) => [document.id, t('Daftar.documents.missing', [document.name])]),
                    ),
                );

                return missing.length === 0;
            }
            if (target === 'konfirmasi') {
                return true;
            }
            const problems = validateStep(target, form.getValues(), context);
            form.clearErrors(phaseKeys(target) as FieldPath<FormValues>[]);
            Object.entries(problems).forEach(([key, message], index) => {
                form.setError(key, { type: 'client', message }, { shouldFocus: focus && index === 0 });
            });

            return Object.keys(problems).length === 0;
        },
        [context, documents, form, phaseKeys, t, uploads],
    );

    const go = useCallback((target: Phase) => {
        setPhase(target);
        setStepProblem(false);
    }, []);

    const applyServerErrors = useCallback(
        (serverErrors: ServerErrors) => {
            const docs: Record<number, string> = {};
            let statementMessage: string | undefined;
            let count = 0;
            for (const [key, value] of Object.entries(serverErrors)) {
                const message = firstMessage(value);
                if (!message) {
                    continue;
                }
                count++;
                if (key === 'statements' || key.startsWith('statements.')) {
                    statementMessage = message;
                } else if (key.startsWith('documents.')) {
                    docs[Number(key.slice('documents.'.length))] = message;
                } else if (phaseOfErrorKey(key) !== null) {
                    form.setError(key, { type: 'server', message });
                }
            }
            if (count === 0) {
                return;
            }
            setDocErrors(docs);
            setStatementError(statementMessage);
            const target = firstErrorPhase(serverErrors);
            if (target) {
                setPhase(target);
                setStepProblem(target !== 'konfirmasi');
            }
        },
        [form],
    );

    // After mount: read the browser draft back, then show errors already on the page (a full reload after a save).
    useEffect(() => {
        const timer = window.setTimeout(() => {
            const draft = loadDraft(draftStorage(), classIds);
            if (draft && hasContent(draft.values, defaults)) {
                const values: FormValues = { ...defaults };
                for (const key of Object.keys(defaults)) {
                    if (typeof draft.values[key] === 'string') {
                        values[key] = draft.values[key] as string;
                    }
                }
                form.reset(values);
                const classDone = values.class_type_id !== '' && values.method !== '';
                setPhase(classDone ? draft.step : 'class');
                setRestored(true);
            }
            ready.current = true;
            if (errors && Object.keys(errors).length > 0) {
                applyServerErrors(errors);
            }
        }, 0);

        return () => window.clearTimeout(timer);
        // Runs once after the first render; later errors arrive through the visit's onError.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Any change: clear the statement ticks (D-116), recheck a field that shows a problem, save the draft.
    useEffect(() => {
        const subscription = form.watch((_values, { name }) => {
            resetTicks();
            setStatementError(undefined);
            save();
            if (name && form.getFieldState(name).error) {
                const target = phaseOfErrorKey(name);
                if (target && target !== 'berkas' && target !== 'konfirmasi') {
                    const message = validateStep(target, form.getValues(), context)[name];
                    if (message) {
                        form.setError(name, { type: 'client', message });
                    } else {
                        form.clearErrors(name);
                    }
                }
            }
        });

        return () => {
            subscription.unsubscribe();
            window.clearTimeout(saveTimer.current);
        };
    }, [form, resetTicks, save, context]);

    // A new phase: remember it for the draft, then move focus to its heading (not on the first render).
    useEffect(() => {
        phaseRef.current = phase;
        save();
        if (firstPhase.current) {
            firstPhase.current = false;

            return;
        }
        headingRef.current?.focus({ preventScroll: true });
        headingRef.current?.scrollIntoView({ block: 'start', behavior: 'smooth' });
    }, [phase, save]);

    const next = () => {
        if (!check(phase, true)) {
            setStepProblem(true);

            return;
        }
        const index = PHASES.indexOf(phase);
        go(PHASES[index + 1] ?? phase);
    };

    const back = () => {
        const index = PHASES.indexOf(phase);
        go(PHASES[index - 1] ?? 'class');
    };

    const submit = () => {
        for (const target of PHASES) {
            if (target !== 'konfirmasi' && !check(target, false)) {
                go(target);
                setStepProblem(true);

                return;
            }
        }
        if (!allRequiredTicked(shownStatements, ticked)) {
            setStatementError(t('Daftar.statements.needed'));

            return;
        }
        const values = form.getValues();
        const data: Record<string, unknown> = { ...values };
        if (values.has_guardian !== '1') {
            for (const key of Object.keys(fields)) {
                if (key.startsWith('guardian_')) {
                    data[key] = '';
                }
            }
        }
        data.statements = shownStatements
            .filter((statement) => ticked.has(statement.id))
            .map((statement) => statement.id);
        data.website = honeypot.current?.value ?? '';

        router.post(links.submit, data as Parameters<typeof router.post>[1], {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onError: (serverErrors) => applyServerErrors(serverErrors as ServerErrors),
        });
    };

    const onSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (processing) {
            return;
        }
        if (phase === 'konfirmasi') {
            if (allTicked) {
                submit();
            } else {
                setStatementError(t('Daftar.statements.needed'));
            }
        } else {
            next();
        }
    };

    const emptyForm = async () => {
        const ok = await confirm({
            title: t('Daftar.draft.confirmTitle'),
            description: t('Daftar.draft.confirmText'),
            confirmLabel: t('Daftar.draft.clear'),
            tone: 'destructive',
        });
        if (!ok) {
            return;
        }
        clearDraft(draftStorage());
        form.reset(defaults);
        clearTicks();
        setRestored(false);
        setDocErrors({});
        setStatementError(undefined);
        go('class');
        toast.success(t('Daftar.draft.cleared'));
    };

    const onUploaded = (upload: DaftarUpload) => {
        setUploads((current) => ({ ...current, [upload.documentTypeId]: upload }));
        setDocErrors((current) => without(current, upload.documentTypeId));
        resetTicks();
    };

    const onRemoved = (documentTypeId: number) => {
        setUploads((current) => without(current, documentTypeId));
        resetTicks();
        toast.success(t('Daftar.documents.removed'));
    };

    const step = phase === 'class' ? null : (phase as StepId);
    const heading = phase === 'class' ? t('Daftar.class.title') : t(`Daftar.steps.${phase}`);
    const regionUrl = links.regionChildren;
    const regionKeys = REGION_LEVELS.filter((level) => level in fields);
    const guardianKeys = sectionFields(fields, 'parents').filter((key) => key.startsWith('guardian_'));
    const parentNames = ['father_name', 'mother_name', 'guardian_name'].filter((key) => key in fields);

    const renderIdentitas = () => {
        const address = sectionFields(fields, 'address').filter(
            (key) => !(REGION_LEVELS as readonly string[]).includes(key),
        );
        const beforeRegion = address.filter((key) => key !== 'postal_code');

        return (
            <div className="flex flex-col gap-8">
                <Group title={t('Daftar.groups.student')}>
                    {sectionFields(fields, 'student').map((key) => (
                        <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} />
                    ))}
                </Group>
                {(address.length > 0 || regionKeys.length > 0) && (
                    <Group title={t('Daftar.groups.address')}>
                        {beforeRegion.map((key) => (
                            <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} />
                        ))}
                        {regionKeys.length > 0 &&
                            (regionUrl ? (
                                <RegionPicker url={regionUrl} fields={fields} />
                            ) : (
                                regionKeys.map((key) => (
                                    <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} />
                                ))
                            ))}
                        {'postal_code' in fields && (
                            <FieldControl name="postal_code" mode={fields.postal_code ?? 'optional'} />
                        )}
                    </Group>
                )}
            </div>
        );
    };

    const renderSekolah = () => (
        <div className="grid gap-5 sm:grid-cols-2">
            {sectionFields(fields, 'school').map((key) =>
                key === 'origin_school_name' ? (
                    <SchoolPicker key={key} url={links.schoolSearch} required={fields[key] === 'required'} />
                ) : (
                    <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} />
                ),
            )}
        </div>
    );

    const renderOrtu = () => {
        const parents = sectionFields(fields, 'parents');
        const of = (prefix: string) => parents.filter((key) => key.startsWith(prefix));

        return (
            <div className="flex flex-col gap-8">
                {parentNames.length > 0 && (
                    <p className="flex items-start gap-2 text-sm text-muted-foreground">
                        <Icon name="information-circle" className="mt-0.5 size-4 text-primary" />
                        {t('Daftar.guardian.parentNote')}
                    </p>
                )}
                {of('father_').length > 0 && (
                    <Group title={t('Daftar.groups.father')}>
                        {of('father_').map((key) => (
                            <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} />
                        ))}
                    </Group>
                )}
                {of('mother_').length > 0 && (
                    <Group title={t('Daftar.groups.mother')}>
                        {of('mother_').map((key) => (
                            <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} />
                        ))}
                    </Group>
                )}
                {guardianKeys.length > 0 && (
                    <div className="flex flex-col gap-5">
                        <RadioGroupField
                            name="has_guardian"
                            label={t('Daftar.guardian.question')}
                            description={t('Daftar.guardian.help')}
                            options={
                                optionsOf(translations, 'Daftar.guardian.options').length > 0
                                    ? optionsOf(translations, 'Daftar.guardian.options').map((option) => ({
                                          ...option,
                                          description: maybeText(t, `Daftar.guardian.optionHelp.${option.value}`),
                                      }))
                                    : [
                                          { value: '0', label: '0' },
                                          { value: '1', label: '1' },
                                      ]
                            }
                        />
                        {hasGuardian && (
                            <Group title={t('Daftar.groups.guardian')}>
                                {guardianKeys.map((key) => (
                                    <FieldControl
                                        key={key}
                                        name={key}
                                        mode={key === 'guardian_name' ? 'required' : (fields[key] ?? 'optional')}
                                    />
                                ))}
                            </Group>
                        )}
                    </div>
                )}
                {sectionFields(fields, 'contact').length > 0 && (
                    <Group title={t('Daftar.groups.contact')}>
                        {sectionFields(fields, 'contact').map((key) => (
                            <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} />
                        ))}
                    </Group>
                )}
            </div>
        );
    };

    const renderStep = () => {
        switch (phase) {
            case 'class':
                return <ClassChoice classes={classes} />;
            case 'identitas':
                return renderIdentitas();
            case 'sekolah':
                return renderSekolah();
            case 'ortu':
                return renderOrtu();
            case 'berkas':
                return (
                    <DocumentsStep
                        documents={documents ?? []}
                        uploads={uploads}
                        errors={docErrors}
                        uploadUrl={links.upload}
                        removeUrl={links.removeUpload}
                        requirementsUrl={links.requirements}
                        onUploaded={onUploaded}
                        onRemoved={onRemoved}
                    />
                );
            case 'konfirmasi':
                return (
                    <div className="flex flex-col gap-6">
                        <ReviewSummary fields={fields} documents={documents ?? []} uploads={uploads} onEdit={go} />
                        <Statements
                            statements={shownStatements}
                            ticked={ticked}
                            onToggle={(id, on) => {
                                toggle(id, on);
                                setStatementError(undefined);
                            }}
                            wasReset={wasReset}
                            error={statementError}
                        />
                    </div>
                );
        }
    };

    return (
        <Form {...form}>
            <form noValidate onSubmit={onSubmit} aria-busy={processing || undefined} className="flex flex-col gap-6">
                {restored && (
                    <p role="status" className="flex items-start gap-2 rounded-lg bg-muted px-4 py-3 text-sm">
                        <Icon name="information-circle" className="mt-0.5 size-4 text-primary" />
                        {t('Daftar.draft.restored')}
                    </p>
                )}

                {step && (
                    <div className="flex flex-col gap-4">
                        <Stepper current={step} onOpen={go} />
                        {chosenClass && (
                            <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-4 py-3 text-sm">
                                <p>
                                    <span className="text-muted-foreground">{t('Daftar.class.label')}: </span>
                                    <span className="font-medium">
                                        <bdi>{chosenClass.name}</bdi>
                                    </span>
                                </p>
                                <Button
                                    type="button"
                                    variant="link"
                                    className="h-auto px-0"
                                    onClick={() => go('class')}
                                >
                                    <Icon name="repeat" />
                                    {t('Daftar.class.change')}
                                </Button>
                            </div>
                        )}
                    </div>
                )}

                <section
                    aria-labelledby="daftar-step-title"
                    className="flex flex-col gap-6 rounded-xl border bg-card p-4 shadow-sm sm:p-6"
                >
                    <div className="flex flex-col gap-1">
                        <h2
                            id="daftar-step-title"
                            ref={headingRef}
                            tabIndex={-1}
                            className="scroll-mt-24 text-xl font-semibold outline-none"
                        >
                            {heading}
                        </h2>
                        {phase !== 'class' && phase !== 'berkas' && phase !== 'konfirmasi' && (
                            <p className="text-sm text-muted-foreground">{t('Daftar.requiredNote')}</p>
                        )}
                    </div>

                    {stepProblem && (
                        <p
                            role="alert"
                            className="flex items-start gap-2 rounded-md bg-destructive/10 px-3 py-2 text-sm text-destructive"
                        >
                            <Icon name="alert-circle" className="mt-0.5 size-4" />
                            {t('Daftar.stepErrors')}
                        </p>
                    )}

                    {renderStep()}

                    {/* Honeypot: people never see or fill this; bots that fill every box are refused. */}
                    <div aria-hidden="true" className="sr-only">
                        <label htmlFor="daftar-website">website</label>
                        <input
                            ref={honeypot}
                            id="daftar-website"
                            type="text"
                            name="website"
                            tabIndex={-1}
                            autoComplete="off"
                            defaultValue=""
                        />
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            {phase !== 'class' && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    data-testid="daftar-back"
                                    onClick={back}
                                    className="w-full sm:w-auto"
                                >
                                    <Icon name="arrow-left-01-round" flipRtl />
                                    {t('Daftar.back')}
                                </Button>
                            )}
                        </div>
                        {phase === 'class' ? (
                            <Button type="submit" size="lg" data-testid="daftar-start" className="w-full sm:w-auto">
                                {t('Daftar.start')}
                                <Icon name="arrow-right-01-round" flipRtl />
                            </Button>
                        ) : phase === 'konfirmasi' ? (
                            <Button
                                type="submit"
                                size="lg"
                                data-testid="daftar-submit"
                                disabled={!allTicked || processing}
                                aria-busy={processing || undefined}
                                className="w-full sm:w-auto"
                            >
                                {processing ? (
                                    <Icon name="loading" className="animate-spin" />
                                ) : (
                                    <Icon name="tick-02" />
                                )}
                                {processing ? t('Daftar.submitting') : t('Daftar.submit')}
                            </Button>
                        ) : (
                            <Button type="submit" data-testid="daftar-next" className="w-full sm:w-auto">
                                {t('Daftar.next')}
                                <Icon name="arrow-right-01-round" flipRtl />
                            </Button>
                        )}
                    </div>
                </section>

                <div className="flex flex-col gap-2 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <p>{t('Daftar.draft.note')}</p>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={emptyForm}
                        className="self-start sm:self-auto"
                    >
                        <Icon name="delete-02" />
                        {t('Daftar.draft.clear')}
                    </Button>
                </div>
                {dialog}
            </form>
        </Form>
    );
}
