import { router } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

import { Stepper } from '@/components/spmb/Stepper';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { simpan } from '@/routes/pendaftaran/draf';
import { cn } from '@/lib/utils';

import {
    STATEMENTS,
    controllerKeys,
    fieldValue,
    firstError,
    flatAnswers,
    hasStatements,
    isVisible,
    splitSendErrors,
    stepFields,
    stepPayload,
    tickedStatements,
} from './answers';
import { requestJson, type InvalidBody } from './api';
import { DocumentUpload } from './DocumentUpload';
import { FieldInput } from './Fields';
import { Confirm, Statements, Summary } from './Review';
import { TurnstileWidget } from './TurnstileWidget';
import type {
    Answers,
    ClassOption,
    DocumentProps,
    DraftState,
    FieldErrors,
    FormProps,
    StepAnswers,
    TurnstileProps,
    UploadedFile,
} from './types';

/**
 * The send route (`pendaftaran.kirim`, POST /daftar/kirim). Kept in one place so it can be switched to the
 * generated Wayfinder helper once the route exists on this branch.
 */
export const SEND_URL = '/daftar/kirim';

/** Wait after the last change before an autosave. */
export const AUTOSAVE_DELAY = 1500;

type SaveState = 'idle' | 'saving' | 'saved' | 'unsaved';

interface SendBody extends InvalidBody {
    redirect?: string;
}

interface SaveBody extends InvalidBody {
    draft?: DraftState;
    form?: FormProps;
}

export interface FormStepsProps {
    initialForm: FormProps;
    initialDraft: DraftState;
    classes: ClassOption[];
    turnstile: TurnstileProps;
    locale: string;
    /** The draft is gone (expired, missing or already sent); the server's message when it gave one. */
    onExpired: (message?: string) => void;
}

function documentsOf(form: FormProps): DocumentProps[] {
    return form.steps.flatMap((step) => step.sections.flatMap((section) => section.documents ?? []));
}

/** The form steps (D-242): stepper, fields per section, uploads, per-step save, autosave, review and send. */
export function FormSteps({ initialForm, initialDraft, classes, turnstile, locale, onExpired }: FormStepsProps) {
    const t = useT();
    const [form, setForm] = useState(initialForm);
    const [answers, setAnswers] = useState<Answers>(initialDraft.answers ?? {});
    const [files, setFiles] = useState<Record<string, UploadedFile | null>>(() =>
        Object.fromEntries(documentsOf(initialForm).map((document) => [document.code, document.file])),
    );
    const steps = form.steps;
    const keys = steps.map((step) => step.key);
    const [current, setCurrent] = useState(() => Math.max(0, keys.indexOf(initialDraft.step ?? '')));
    const [furthest, setFurthest] = useState(() => Math.max(0, keys.indexOf(initialDraft.step ?? '')));
    const [errors, setErrors] = useState<Record<string, FieldErrors>>({});
    const [general, setGeneral] = useState<Record<string, string>>({});
    const [saveState, setSaveState] = useState<SaveState>('idle');
    const [busy, setBusy] = useState(false);
    const [cleared, setCleared] = useState(false);
    const [token, setToken] = useState('');
    const [confirm, setConfirm] = useState(false);
    const [turnstileReset, setTurnstileReset] = useState(0);
    const dirty = useRef(new Set<string>());
    const answersRef = useRef(answers);
    useEffect(() => {
        answersRef.current = answers;
    });
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const top = useRef<HTMLDivElement>(null);

    const controllers = useMemo(() => controllerKeys(form), [form]);
    const statementsStep = steps.find(hasStatements)?.key ?? null;
    const statements = steps.flatMap((step) => step.sections.flatMap((section) => section.statements ?? []));
    const ticked = tickedStatements(answers, statementsStep);
    const allTicked = statements.every((statement) => !statement.required || ticked.includes(statement.code));
    const flat = flatAnswers(answers);
    const step = steps[current] ?? steps[0];
    const documents = documentsOf(form).map((document) => ({ ...document, file: files[document.code] ?? null }));
    const last = current === steps.length - 1;

    /** Save one step; autosave keeps going past errors and does not move the furthest step. */
    const save = useCallback(
        async (key: string, autosave: boolean): Promise<'ok' | 'invalid' | 'failed'> => {
            const target = form.steps.find((candidate) => candidate.key === key);
            if (!target) {
                return 'ok';
            }
            dirty.current.delete(key);
            const result = await requestJson<SaveBody>('PUT', simpan.url({ step: key }), {
                answers: stepPayload(target, answersRef.current, controllers),
                autosave,
            });

            if (result.status === 409) {
                onExpired();

                return 'failed';
            }
            if (result.status === 200) {
                if (!autosave) {
                    setErrors((all) => ({ ...all, [key]: {} }));
                    if (result.data?.form) {
                        setForm(result.data.form);
                    }
                }

                return 'ok';
            }
            dirty.current.add(key);
            if (result.status === 422 && result.data?.errors) {
                setErrors((all) => ({ ...all, [key]: result.data?.errors ?? {} }));

                return 'invalid';
            }

            return 'failed';
        },
        [form, controllers, onExpired],
    );

    /** Save every changed step now (autosave). */
    const flush = useCallback(async (): Promise<boolean> => {
        if (timer.current) {
            clearTimeout(timer.current);
            timer.current = null;
        }
        const pending = [...dirty.current];
        if (pending.length === 0) {
            return true;
        }
        setSaveState('saving');
        let ok = true;
        for (const key of pending) {
            ok = (await save(key, true)) === 'ok' && ok;
        }
        setSaveState(ok ? 'saved' : 'unsaved');

        return ok;
    }, [save]);

    const flushRef = useRef(flush);
    useEffect(() => {
        flushRef.current = flush;
    });

    useEffect(
        () => () => {
            if (timer.current) {
                clearTimeout(timer.current);
            }
        },
        [],
    );

    const change = (key: string, patch: StepAnswers) => {
        const clearTicks = key !== statementsStep && statementsStep !== null && ticked.length > 0;
        setAnswers((all) => {
            const next = { ...all, [key]: { ...(all[key] ?? {}), ...patch } };
            if (clearTicks && statementsStep) {
                next[statementsStep] = { ...(next[statementsStep] ?? {}), [STATEMENTS]: [] };
            }

            return next;
        });
        if (clearTicks && statementsStep) {
            setCleared(true);
            dirty.current.add(statementsStep);
        }
        if (key !== statementsStep) {
            setConfirm(false);
        }
        setErrors((all) => {
            const own = { ...(all[key] ?? {}) };
            for (const name of Object.keys(patch)) {
                delete own[name];
            }

            return { ...all, [key]: own };
        });
        dirty.current.add(key);
        setSaveState('unsaved');
        if (timer.current) {
            clearTimeout(timer.current);
        }
        timer.current = setTimeout(() => void flushRef.current(), AUTOSAVE_DELAY);
    };

    const goTo = (index: number) => {
        setCurrent(index);
        setGeneral({});
        top.current?.scrollIntoView?.({ block: 'start' });
    };

    const next = async () => {
        if (!step) {
            return;
        }
        if (timer.current) {
            clearTimeout(timer.current);
            timer.current = null;
        }
        setBusy(true);
        setSaveState('saving');
        const others = [...dirty.current].filter((key) => key !== step.key);
        for (const key of others) {
            await save(key, true);
        }
        const outcome = await save(step.key, false);
        setBusy(false);
        setSaveState(outcome === 'ok' ? 'saved' : 'unsaved');
        if (outcome === 'ok') {
            setFurthest((value) => Math.max(value, current + 1));
            goTo(Math.min(current + 1, steps.length - 1));
        } else if (outcome === 'failed') {
            setGeneral({ form: t('Pendaftaran.page.network') });
        }
    };

    const back = () => {
        void flush();
        goTo(Math.max(0, current - 1));
    };

    const send = async () => {
        if (!statementsStep || !allTicked || (statements.length === 0 && !confirm)) {
            return;
        }
        setBusy(true);
        setGeneral({});
        await flush();
        const outcome = await save(statementsStep, false);
        if (outcome !== 'ok') {
            setBusy(false);
            if (outcome === 'failed') {
                setGeneral({ form: t('Pendaftaran.page.network') });
            }

            return;
        }
        const result = await requestJson<SendBody>('POST', SEND_URL, {
            turnstile: token,
            statements: ticked,
            ...(statements.length === 0 ? { confirm } : {}),
        });

        if (result.status === 201 && result.data?.redirect) {
            router.visit(result.data.redirect);

            return;
        }
        setBusy(false);

        if (result.status === 409) {
            onExpired(result.data?.message);

            return;
        }
        setToken('');
        setTurnstileReset((value) => value + 1);

        if (result.status === 422 && result.data?.errors) {
            const split = splitSendErrors(result.data.errors, statementsStep);
            setErrors((all) => {
                const merged = { ...all };
                for (const [key, list] of Object.entries(split.steps)) {
                    merged[key] = { ...(merged[key] ?? {}), ...list };
                }

                return merged;
            });
            setGeneral(split.general);

            return;
        }
        setGeneral({ form: result.data?.message ?? t('Pendaftaran.page.network') });
    };

    if (!step) {
        return null;
    }

    const stepErrors = errors[step.key];
    const errorSteps = keys.filter((key) => Object.keys(errors[key] ?? {}).length > 0);
    // The general message (`form`) first; a consent error shown under the statements is not repeated.
    const generalMessages = Object.entries(general)
        .filter(([key]) => key !== 'consent' || !stepErrors?.[STATEMENTS])
        .sort(([a], [b]) => Number(b === 'form') - Number(a === 'form'));
    const summaryError = errorSteps.length > 0 || generalMessages.length > 0;
    const sendBlocked =
        busy || !allTicked || (statements.length === 0 && !confirm) || (turnstile.required && token === '');

    return (
        <div className="flex flex-col gap-6" ref={top}>
            <Stepper
                label={t('Pendaftaran.page.stepsLabel')}
                current={current}
                steps={steps.map((candidate, index) => ({
                    id: candidate.key,
                    title: candidate.label,
                    done: index < furthest && index !== current,
                    error: errorSteps.includes(candidate.key),
                }))}
                onSelect={(index) => {
                    if (index <= furthest) {
                        void flush();
                        goTo(index);
                    }
                }}
            />

            <div className="flex items-center justify-end">
                <AutosaveIndicator state={saveState} />
            </div>

            {summaryError && (
                <div
                    className="flex flex-col gap-2 rounded-lg border border-destructive/50 bg-destructive/5 p-4 text-sm"
                    role="alert"
                    data-testid="daftar-errors"
                >
                    <p className="flex items-center gap-2 font-medium text-destructive">
                        <Icon name="alert-circle" className="size-5" />
                        {t('Pendaftaran.page.errorSummary')}
                    </p>
                    <ul className="flex flex-col gap-1 ps-7">
                        {generalMessages.map(([key, message]) => (
                            <li key={key}>{message}</li>
                        ))}
                        {errorSteps
                            .filter((key) => key !== step.key)
                            .map((key) => (
                                <li key={key}>
                                    <button
                                        type="button"
                                        className="font-medium underline underline-offset-4"
                                        onClick={() => goTo(keys.indexOf(key))}
                                    >
                                        {t('Pendaftaran.page.fixStep', {
                                            step: steps[keys.indexOf(key)]?.label ?? key,
                                        })}
                                    </button>
                                </li>
                            ))}
                    </ul>
                </div>
            )}

            <section
                className="flex flex-col gap-6"
                data-testid={`daftar-step-${step.key}`}
                aria-labelledby="daftar-step-title"
            >
                <h2 id="daftar-step-title" className="text-xl font-semibold">
                    {step.label}
                </h2>

                {step.sections.map((section) => (
                    <div key={section.key} className="flex flex-col gap-4">
                        {step.sections.length > 1 && <h3 className="font-medium">{section.label}</h3>}

                        {section.kind === 'fields' &&
                            (section.fields ?? [])
                                .filter((field) => isVisible(field, flat))
                                .map((field) => (
                                    <FieldInput
                                        key={field.key}
                                        field={field}
                                        answers={answers[step.key] ?? {}}
                                        value={fieldValue(
                                            field,
                                            { ...flat, ...(answers[step.key] ?? {}) },
                                            controllers,
                                        )}
                                        stepFields={stepFields(step)}
                                        classes={classes}
                                        error={firstError(stepErrors, field.key)}
                                        onChange={(patch) => change(step.key, patch)}
                                    />
                                ))}

                        {section.kind === 'documents' &&
                            (section.documents ?? []).map((document) => (
                                <DocumentUpload
                                    key={document.code}
                                    document={{ ...document, file: files[document.code] ?? null }}
                                    error={
                                        firstError(stepErrors, `documents.${document.code}`) ??
                                        firstError(stepErrors, document.code)
                                    }
                                    onExpired={onExpired}
                                    onChange={(code, file) => {
                                        setFiles((all) => ({ ...all, [code]: file }));
                                        setConfirm(false);
                                        if (statementsStep && ticked.length > 0) {
                                            change(statementsStep, { [STATEMENTS]: [] });
                                            setCleared(true);
                                        }
                                    }}
                                />
                            ))}

                        {section.kind === 'summary' && (
                            <Summary
                                steps={steps.filter((candidate) => candidate.key !== step.key)}
                                flat={flat}
                                controllers={controllers}
                                documents={documents}
                                classes={classes}
                                locale={locale}
                                onEdit={(key) => {
                                    void flush();
                                    goTo(keys.indexOf(key));
                                }}
                            />
                        )}

                        {section.kind === 'statements' &&
                            ((section.statements ?? []).length > 0 ? (
                                <Statements
                                    statements={section.statements ?? []}
                                    ticked={ticked}
                                    cleared={cleared && ticked.length === 0}
                                    error={firstError(stepErrors, STATEMENTS)}
                                    onChange={(codes) => {
                                        setCleared(false);
                                        change(step.key, { [STATEMENTS]: codes });
                                    }}
                                />
                            ) : (
                                <Confirm
                                    checked={confirm}
                                    error={firstError(stepErrors, STATEMENTS)}
                                    onChange={setConfirm}
                                />
                            ))}
                    </div>
                ))}

                {last && statementsStep && (
                    <div className="flex flex-col gap-3">
                        <TurnstileWidget
                            turnstile={turnstile}
                            locale={locale}
                            onToken={setToken}
                            resetKey={turnstileReset}
                        />
                        {general.turnstile && (
                            <p className="text-sm text-destructive" role="alert">
                                {general.turnstile}
                            </p>
                        )}
                        {(!allTicked || (statements.length === 0 && !confirm)) && (
                            <p className="text-sm text-muted-foreground">
                                {t('Pendaftaran.page.statements.allNeeded')}
                            </p>
                        )}
                    </div>
                )}
            </section>

            <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                {current > 0 ? (
                    <Button
                        type="button"
                        variant="outline"
                        size="lg"
                        className="h-12"
                        onClick={back}
                        disabled={busy}
                        data-testid="daftar-back"
                    >
                        <Icon name="arrow-left-01-round" flipRtl className="size-5" />
                        {t('Pendaftaran.page.back')}
                    </Button>
                ) : (
                    <span />
                )}
                {last && statementsStep ? (
                    <Button
                        type="button"
                        size="lg"
                        className="h-12"
                        disabled={sendBlocked}
                        onClick={() => void send()}
                        data-testid="daftar-send"
                    >
                        <Icon name="checkmark-circle-02" className="size-5" />
                        {busy ? t('Pendaftaran.page.sending') : t('Pendaftaran.page.send')}
                    </Button>
                ) : (
                    <Button
                        type="button"
                        size="lg"
                        className="h-12"
                        onClick={() => void next()}
                        disabled={busy}
                        data-testid="daftar-next"
                    >
                        {busy ? t('Pendaftaran.page.saving') : t('Pendaftaran.page.next')}
                        <Icon name="arrow-right-01-round" flipRtl className="size-5" />
                    </Button>
                )}
            </div>
        </div>
    );
}

export function AutosaveIndicator({ state }: { state: SaveState }) {
    const t = useT();
    if (state === 'idle') {
        return <span data-testid="daftar-autosave" data-state="idle" className="sr-only" />;
    }
    const text =
        state === 'saving'
            ? t('Pendaftaran.page.autosave.saving')
            : state === 'saved'
              ? t('Pendaftaran.page.autosave.saved')
              : t('Pendaftaran.page.autosave.unsaved');

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 text-sm',
                state === 'unsaved' ? 'text-amber-700 dark:text-amber-300' : 'text-muted-foreground',
            )}
            role="status"
            aria-live="polite"
            data-testid="daftar-autosave"
            data-state={state}
        >
            <Icon
                name={state === 'saving' ? 'loading' : state === 'saved' ? 'checkmark-circle-02' : 'floppy-disk'}
                className={cn('size-4', state === 'saving' && 'animate-spin')}
            />
            {text}
        </span>
    );
}
