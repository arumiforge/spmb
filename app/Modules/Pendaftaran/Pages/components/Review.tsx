import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { fieldValue, isVisible, stepFields } from './answers';
import { answerText } from './format';
import type { ClassOption, DocumentProps, StatementProps, StepAnswers, StepProps } from './types';

export interface SummaryProps {
    steps: StepProps[];
    flat: StepAnswers;
    controllers: Set<string>;
    documents: DocumentProps[];
    classes: ClassOption[];
    locale: string;
    onEdit: (stepKey: string) => void;
}

/** "Periksa dan kirim": every answer per step with an "Ubah" link back (D-242). */
export function Summary({ steps, flat, controllers, documents, classes, locale, onEdit }: SummaryProps) {
    const t = useT();

    return (
        <div className="flex flex-col gap-4" data-testid="daftar-summary">
            {steps.map((step) => {
                const fields = stepFields(step).filter((field) => isVisible(field, flat));
                const docs = step.sections.some((section) => section.kind === 'documents') ? documents : [];
                if (fields.length === 0 && docs.length === 0) {
                    return null;
                }

                return (
                    <section
                        key={step.key}
                        className="rounded-lg border"
                        aria-labelledby={`daftar-summary-${step.key}`}
                    >
                        <div className="flex items-center justify-between gap-2 border-b px-4 py-2">
                            <h3 id={`daftar-summary-${step.key}`} className="font-medium">
                                {step.label}
                            </h3>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => onEdit(step.key)}
                                data-testid={`daftar-edit-${step.key}`}
                                aria-label={t('Pendaftaran.page.summary.editStep', { step: step.label })}
                            >
                                <Icon name="edit-02" className="size-4" />
                                {t('Pendaftaran.page.summary.edit')}
                            </Button>
                        </div>
                        <dl className="flex flex-col divide-y text-sm">
                            {fields.map((field) => {
                                const text = answerText(
                                    field,
                                    fieldValue(field, flat, controllers),
                                    t,
                                    locale,
                                    classes,
                                );

                                return (
                                    <div
                                        key={field.key}
                                        className="flex flex-col gap-0.5 px-4 py-2 sm:flex-row sm:gap-4"
                                    >
                                        <dt className="text-muted-foreground sm:w-2/5">{field.label}</dt>
                                        <dd className="font-medium break-words sm:flex-1" dir="auto">
                                            {text === '' ? (
                                                <span className="text-muted-foreground">
                                                    {t('Pendaftaran.page.summary.empty')}
                                                </span>
                                            ) : (
                                                text
                                            )}
                                        </dd>
                                    </div>
                                );
                            })}
                            {docs.map((document) => (
                                <div
                                    key={document.code}
                                    className="flex flex-col gap-0.5 px-4 py-2 sm:flex-row sm:gap-4"
                                >
                                    <dt className="text-muted-foreground sm:w-2/5">{document.name}</dt>
                                    <dd className="font-medium sm:flex-1" dir="auto">
                                        {!document.upload
                                            ? t('Pendaftaran.page.documents.bringToSchool')
                                            : document.file
                                              ? document.file.name
                                              : t('Pendaftaran.page.summary.noFile')}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>
                );
            })}
        </div>
    );
}

export interface StatementsProps {
    statements: StatementProps[];
    ticked: string[];
    cleared: boolean;
    error?: string;
    onChange: (codes: string[]) => void;
}

/** The statements, all unticked at first; a change to any answer clears them (D-108). */
export function Statements({ statements, ticked, cleared, error, onChange }: StatementsProps) {
    const t = useT();
    const toggle = (code: string, on: boolean) =>
        onChange(on ? [...ticked.filter((other) => other !== code), code] : ticked.filter((other) => other !== code));

    return (
        <fieldset
            className="flex flex-col gap-3"
            aria-invalid={error ? true : undefined}
            data-testid="daftar-statements"
        >
            <legend className="mb-2 text-sm text-muted-foreground">{t('Pendaftaran.page.statements.intro')}</legend>
            {cleared && (
                <p
                    className="rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100"
                    role="status"
                >
                    {t('Pendaftaran.page.statements.cleared')}
                </p>
            )}
            {statements.map((statement) => (
                <label
                    key={statement.code}
                    htmlFor={`daftar-statement-${statement.code}`}
                    className="flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm"
                    data-testid={`daftar-statement-${statement.code}`}
                >
                    <Checkbox
                        id={`daftar-statement-${statement.code}`}
                        className="mt-0.5"
                        checked={ticked.includes(statement.code)}
                        onCheckedChange={(state) => toggle(statement.code, state === true)}
                    />
                    <span>{statement.text}</span>
                </label>
            ))}
            {error && (
                <p className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}
        </fieldset>
    );
}

export interface ConfirmProps {
    checked: boolean;
    error?: string;
    onChange: (checked: boolean) => void;
}

/** The built-in "my data is correct" tick, for a class without statements of its own. */
export function Confirm({ checked, error, onChange }: ConfirmProps) {
    const t = useT();

    return (
        <div className="flex flex-col gap-2">
            <label
                htmlFor="daftar-confirm"
                className="flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm"
                data-testid="daftar-confirm"
            >
                <Checkbox
                    id="daftar-confirm"
                    className="mt-0.5"
                    checked={checked}
                    onCheckedChange={(state) => onChange(state === true)}
                    aria-invalid={error ? true : undefined}
                />
                <span>{t('Pendaftaran.page.statements.confirm')}</span>
            </label>
            {error && (
                <p className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}
        </div>
    );
}
