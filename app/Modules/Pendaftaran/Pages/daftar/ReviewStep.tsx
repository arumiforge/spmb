import { useWatch } from 'react-hook-form';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { useChoiceOptions, useFormatBytes } from './hooks';
import type { FormValues } from './schema';
import { sectionFields, type StepId } from './steps';
import type { DaftarDocument, DaftarFields, DaftarStatement, DaftarUpload } from './types';

interface Row {
    key: string;
    label: string;
    value: string;
}

function SummaryCard({
    step,
    rows,
    onEdit,
}: {
    step: Exclude<StepId, 'konfirmasi'>;
    rows: Row[];
    onEdit: (step: StepId) => void;
}) {
    const t = useT();
    const title = t(`Daftar.steps.${step}`);

    return (
        <section aria-label={title} className="rounded-xl border bg-card p-4 sm:p-5">
            <div className="mb-3 flex items-center justify-between gap-3">
                <h3 className="font-semibold">{title}</h3>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    aria-label={t('Daftar.review.editStep', [title])}
                    onClick={() => onEdit(step)}
                >
                    <Icon name="edit-02" />
                    {t('Daftar.review.edit')}
                </Button>
            </div>
            <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[minmax(0,14rem)_1fr]">
                {rows.map((row) => (
                    <div key={row.key} className="contents">
                        <dt className="text-muted-foreground">{row.label}</dt>
                        <dd className="font-medium break-words sm:mb-0">
                            {row.value.trim() === '' ? (
                                <span className="font-normal text-muted-foreground italic">
                                    {t('Daftar.review.empty')}
                                </span>
                            ) : (
                                <bdi>{row.value}</bdi>
                            )}
                        </dd>
                    </div>
                ))}
            </dl>
        </section>
    );
}

export interface ReviewProps {
    fields: DaftarFields;
    documents: DaftarDocument[];
    uploads: Record<number, DaftarUpload>;
    onEdit: (step: StepId) => void;
}

/** Summary of every step with "Ubah" buttons that jump back to it (D-107). */
export function ReviewSummary({ fields, documents, uploads, onEdit }: ReviewProps) {
    const t = useT();
    const values = useWatch() as FormValues;
    const options = useChoiceOptions();
    const size = useFormatBytes();
    const guardian = values.has_guardian === '1';

    const display = (key: string): string => {
        const value = values[key] ?? '';
        if (key === 'gender' || key === 'religion' || key === 'contact_phone_owner') {
            return options(key).find((option) => option.value === value)?.label ?? value;
        }

        return value;
    };
    const rows = (keys: string[]): Row[] =>
        keys.map((key) => ({ key, label: t(`Daftar.fields.${key}`), value: display(key) }));

    const parentKeys = sectionFields(fields, 'parents').filter((key) => guardian || !key.startsWith('guardian_'));
    const hasGuardianQuestion = sectionFields(fields, 'parents').some((key) => key.startsWith('guardian_'));
    const parentRows = rows(parentKeys);
    if (hasGuardianQuestion) {
        const answer = t(`Daftar.guardian.options.${guardian ? '1' : '0'}`);
        parentRows.splice(
            parentKeys.findIndex((key) => key.startsWith('guardian_')) === -1
                ? parentRows.length
                : parentKeys.findIndex((key) => key.startsWith('guardian_')),
            0,
            { key: 'has_guardian', label: t('Daftar.fields.has_guardian'), value: answer },
        );
    }

    return (
        <div className="flex flex-col gap-4">
            <p className="text-sm text-muted-foreground">{t('Daftar.review.intro')}</p>
            <SummaryCard
                step="identitas"
                rows={rows([...sectionFields(fields, 'student'), ...sectionFields(fields, 'address')])}
                onEdit={onEdit}
            />
            <SummaryCard step="sekolah" rows={rows(sectionFields(fields, 'school'))} onEdit={onEdit} />
            <SummaryCard
                step="ortu"
                rows={[...parentRows, ...rows(sectionFields(fields, 'contact'))]}
                onEdit={onEdit}
            />
            {documents.length > 0 && (
                <SummaryCard
                    step="berkas"
                    rows={documents.map((document) => {
                        const upload = uploads[document.id];

                        return {
                            key: `doc-${document.id}`,
                            label: document.name,
                            value: upload ? `${upload.name} (${size(upload.size)})` : '',
                        };
                    })}
                    onEdit={onEdit}
                />
            )}
        </div>
    );
}

export interface StatementsProps {
    statements: DaftarStatement[];
    ticked: ReadonlySet<number>;
    onToggle: (id: number, on: boolean) => void;
    wasReset: boolean;
    error: string | undefined;
}

/** The statements of the chosen class (D-116); privacy and WhatsApp notes are plain text, not ticks. */
export function Statements({ statements, ticked, onToggle, wasReset, error }: StatementsProps) {
    const t = useT();

    return (
        <section
            aria-labelledby="daftar-statements-title"
            className="flex flex-col gap-4 rounded-xl border bg-card p-4 sm:p-5"
        >
            <div className="flex flex-col gap-1">
                <h3 id="daftar-statements-title" className="font-semibold">
                    {t('Daftar.statements.title')}
                </h3>
                <p className="text-sm text-muted-foreground">{t('Daftar.statements.intro')}</p>
            </div>
            {wasReset && (
                <p role="status" className="flex items-start gap-2 rounded-md bg-muted px-3 py-2 text-sm">
                    <Icon name="information-circle" className="mt-0.5 size-4 text-primary" />
                    {t('Daftar.statements.reset')}
                </p>
            )}
            <ul className="flex flex-col gap-3">
                {statements.map((statement) => {
                    const id = `daftar-statement-${statement.code}`;

                    return (
                        <li key={statement.id} className="flex items-start gap-3">
                            <Checkbox
                                id={id}
                                data-testid={id}
                                checked={ticked.has(statement.id)}
                                onCheckedChange={(checked) => onToggle(statement.id, checked === true)}
                                aria-required={statement.required || undefined}
                                aria-invalid={
                                    error && statement.required && !ticked.has(statement.id) ? true : undefined
                                }
                                className="mt-0.5"
                            />
                            <label htmlFor={id} className="text-sm leading-snug">
                                <bdi>{statement.text}</bdi>
                                {statement.required && (
                                    <span aria-hidden="true" className="ms-1 text-destructive">
                                        *
                                    </span>
                                )}
                            </label>
                        </li>
                    );
                })}
            </ul>
            {error && (
                <p role="alert" className="flex items-start gap-2 text-sm text-destructive">
                    <Icon name="alert-circle" className="mt-0.5 size-4" />
                    {error}
                </p>
            )}
            <div className="flex flex-col gap-2 text-sm text-muted-foreground">
                <p className="flex items-start gap-2">
                    <Icon name="lock-key" className="mt-0.5 size-4" />
                    {t('Daftar.statements.privacy')}
                </p>
                <p className="flex items-start gap-2">
                    <Icon name="whatsapp" className="mt-0.5 size-4" />
                    {t('Daftar.statements.whatsapp')}
                </p>
            </div>
        </section>
    );
}
