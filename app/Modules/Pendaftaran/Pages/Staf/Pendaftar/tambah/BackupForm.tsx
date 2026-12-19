import { Link, useForm } from '@inertiajs/react';
import { useMemo, useState, type FormEvent } from 'react';

import { FieldError } from '@/components/admin/PasswordInput';
import { FileDrop } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { companionKeys, fieldValue, isVisible } from '../../../components/answers';
import { FieldInput } from '../../../components/Fields';
import { Confirm, Statements } from '../../../components/Review';
import type { FormFieldProps, StepAnswers } from '../../../components/types';
import type { BackupDocument, BackupSection, TambahProps } from './types';

const CLASS_FIELD = 'class_type_id';

const MIME_BY_EXTENSION: Record<string, string> = {
    jpg: 'image/jpeg',
    jpeg: 'image/jpeg',
    png: 'image/png',
    webp: 'image/webp',
    pdf: 'application/pdf',
};

type BackupFormProps = Pick<
    TambahProps,
    'steps' | 'documents' | 'classes' | 'method_question' | 'methods' | 'action' | 'list_url'
>;

/**
 * The public form's fields on one page for staff (D-254): every section of the form, the "how" question when the
 * school asks it, and the statements of the chosen class, ticked as the family agreed (or the "data benar" tick when
 * the class has none). Last, an optional upload step (D-255 R7-7) for the files the family brought, one per document
 * type asked for the chosen method; files go along as form data (`files[<type id>]`) only when one is attached.
 * Errors come back as `answers.<key>`, `files.<type id>`, `consent` and `form`.
 */
export function BackupForm({ steps, documents, classes, method_question, methods, action, list_url }: BackupFormProps) {
    const t = useT();
    const [answers, setAnswers] = useState<StepAnswers>({});
    const [files, setFiles] = useState<Record<number, File>>({});
    const form = useForm({ method: method_question ? 'dibantu' : '', statements: [] as string[], confirm: false });
    const errors = form.errors as Record<string, string | undefined>;

    const fields = useMemo(
        () => steps.flatMap((step) => step.sections.flatMap((section) => section.fields ?? [])),
        [steps],
    );
    const controllers = useMemo(
        () => new Set(fields.flatMap((field) => (field.visible_if ? [field.visible_if.field] : []))),
        [fields],
    );

    const chosenClass = typeof answers[CLASS_FIELD] === 'number' ? (answers[CLASS_FIELD] as number) : null;
    const statementsSection = steps.flatMap((step) => step.sections).find((section) => section.kind === 'statements');
    const statements = (statementsSection?.statements ?? []).filter(
        (statement) => statement.class_type_id === null || statement.class_type_id === chosenClass,
    );

    const change = (patch: StepAnswers) => setAnswers((current) => ({ ...current, ...patch }));

    const chosenMethod = method_question ? form.data.method : 'mandiri';
    const asked = (documents ?? []).filter((document) => document.methods.includes(chosenMethod));

    const attach = (id: number, file: File | undefined) =>
        setFiles((current) => {
            const next = { ...current };

            if (file) {
                next[id] = file;
            } else {
                delete next[id];
            }

            return next;
        });

    const payload = (): StepAnswers => {
        const out: StepAnswers = {};

        for (const field of fields) {
            if (!isVisible(field, answers)) {
                continue;
            }

            out[field.key] = fieldValue(field, answers, controllers) ?? null;

            for (const key of companionKeys(field)) {
                out[key] = answers[key] ?? null;
            }
        }

        return out;
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const attached = Object.fromEntries(
            asked.flatMap((document) => (files[document.id] ? [[String(document.id), files[document.id]]] : [])),
        );
        form.transform((data) => ({
            answers: payload(),
            method: method_question ? data.method : null,
            statements: data.statements.filter((code) => statements.some((statement) => statement.code === code)),
            confirm: statements.length === 0 && data.confirm,
            ...(Object.keys(attached).length > 0 ? { files: attached } : {}),
        }));
        form.post(action, { preserveScroll: true, forceFormData: Object.keys(attached).length > 0 });
    };

    const hasErrors = Object.keys(errors).length > 0;

    const renderFields = (stepKey: string, section: BackupSection, stepFields: FormFieldProps[]) => {
        const shown = (section.fields ?? []).filter((field) => isVisible(field, answers));

        if (shown.length === 0) {
            return null;
        }

        return (
            <Card key={`${stepKey}-${section.key}`}>
                <CardHeader>
                    <CardTitle>
                        <h2 className="text-base font-semibold">{section.label}</h2>
                    </CardTitle>
                </CardHeader>
                <CardContent className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {shown.map((field) => (
                        <div key={field.key} className={field.type === 'class' ? 'min-w-0 md:col-span-2' : 'min-w-0'}>
                            <FieldInput
                                field={field}
                                answers={answers}
                                value={fieldValue(field, answers, controllers)}
                                stepFields={stepFields}
                                classes={classes}
                                error={errors[`answers.${field.key}`]}
                                onChange={change}
                            />
                        </div>
                    ))}
                </CardContent>
            </Card>
        );
    };

    const renderStatements = (stepKey: string, section: BackupSection) => (
        <Card key={`${stepKey}-${section.key}`} data-testid="tambah-statements">
            <CardHeader>
                <CardTitle>
                    <h2 className="text-base font-semibold">{section.label}</h2>
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                {chosenClass === null ? (
                    <p className="text-sm text-muted-foreground">
                        {t('PendaftaranStafCadangan.ui.statements.chooseClass')}
                    </p>
                ) : (
                    <>
                        <p className="text-sm text-muted-foreground">
                            {t('PendaftaranStafCadangan.ui.statements.hint')}
                        </p>
                        {statements.length > 0 ? (
                            <Statements
                                statements={statements}
                                ticked={form.data.statements}
                                cleared={false}
                                error={errors.consent}
                                onChange={(codes) => form.setData('statements', codes)}
                            />
                        ) : (
                            <Confirm
                                checked={form.data.confirm}
                                error={errors.consent}
                                onChange={(checked) => form.setData('confirm', checked)}
                            />
                        )}
                    </>
                )}
            </CardContent>
        </Card>
    );

    const renderDocument = (document: BackupDocument) => {
        const id = `tambah-file-${document.id}`;
        const error = errors[`files.${document.id}`];
        const file = files[document.id];

        return (
            <div key={document.id} className="flex flex-col gap-2" data-testid={`tambah-document-${document.id}`}>
                <div className="flex flex-wrap items-center gap-2">
                    <Label htmlFor={id}>{document.name}</Label>
                    <Badge variant={document.required ? 'secondary' : 'outline'}>
                        {t(
                            document.required
                                ? 'PendaftaranStafCadangan.ui.documents.required'
                                : 'PendaftaranStafCadangan.ui.documents.optional',
                        )}
                    </Badge>
                </div>
                {document.description ? <p className="text-sm text-muted-foreground">{document.description}</p> : null}
                <FileDrop
                    id={id}
                    value={file ? [file] : []}
                    onChange={(chosen) => attach(document.id, chosen[0])}
                    accept={document.extensions.map((extension) => MIME_BY_EXTENSION[extension] ?? `.${extension}`)}
                    progress={file ? (form.progress?.percentage ?? null) : null}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? `${id}-error` : undefined}
                />
                <FieldError id={`${id}-error`} message={error} />
            </div>
        );
    };

    return (
        <form onSubmit={submit} noValidate className="flex flex-col gap-4" data-testid="tambah-form">
            <p className="text-sm text-muted-foreground">{t('PendaftaranStafCadangan.ui.intro')}</p>
            {hasErrors ? (
                <p role="alert" className="rounded-md border border-destructive/40 p-3 text-sm text-destructive">
                    {errors.form ?? t('PendaftaranStafCadangan.ui.fixErrors')}
                </p>
            ) : null}
            {method_question ? (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2 className="text-base font-semibold">{t('PendaftaranStafCadangan.ui.method.title')}</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <RadioGroup
                            value={form.data.method}
                            onValueChange={(value) => form.setData('method', value)}
                            className="grid gap-2 md:grid-cols-2"
                            aria-label={t('PendaftaranStafCadangan.ui.method.title')}
                            aria-invalid={errors.method ? true : undefined}
                        >
                            {methods.map((option) => (
                                <label
                                    key={option.value}
                                    htmlFor={`tambah-method-${option.value}`}
                                    className="flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border p-3 has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                                >
                                    <RadioGroupItem
                                        id={`tambah-method-${option.value}`}
                                        value={option.value}
                                        className="mt-1"
                                    />
                                    <span className="font-medium">{option.label}</span>
                                </label>
                            ))}
                        </RadioGroup>
                    </CardContent>
                </Card>
            ) : null}
            {steps.map((step) => {
                const stepFields = step.sections.flatMap((section) => section.fields ?? []);

                return step.sections.map((section) =>
                    section.kind === 'statements'
                        ? renderStatements(step.key, section)
                        : renderFields(step.key, section, stepFields),
                );
            })}
            {asked.length > 0 ? (
                <Card data-testid="tambah-documents">
                    <CardHeader>
                        <CardTitle>
                            <h2 className="text-base font-semibold">
                                {t('PendaftaranStafCadangan.ui.documents.title')}
                            </h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-5">
                        <p className="text-sm text-muted-foreground">
                            {t('PendaftaranStafCadangan.ui.documents.hint')}
                        </p>
                        {asked.map(renderDocument)}
                    </CardContent>
                </Card>
            ) : null}
            <div className="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" asChild>
                    <Link href={list_url}>{t('PendaftaranStafCadangan.ui.cancel')}</Link>
                </Button>
                <Button type="submit" disabled={form.processing} data-testid="tambah-save">
                    <Icon name="floppy-disk" aria-hidden="true" />
                    {form.processing ? t('PendaftaranStafCadangan.ui.saving') : t('PendaftaranStafCadangan.ui.save')}
                </Button>
            </div>
        </form>
    );
}
