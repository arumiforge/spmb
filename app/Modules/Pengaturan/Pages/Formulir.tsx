import { router, usePage } from '@inertiajs/react';
import { useMemo, useState, type ReactNode } from 'react';

import { PageLayout, SettingsSection, SortableList, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { FieldDialog } from './Formulir/FieldDialog';
import { FieldRow } from './Formulir/FieldRow';
import { customKey, errorsUnder, fieldLabel, isFixed, sectionErrors, textIn, usedKeys } from './Formulir/helpers';
import { StepPreview } from './Formulir/StepPreview';
import type { FieldEntry, FieldMode, FormDefinition, FormulirProps } from './Formulir/types';

const ALL_MODES: FieldMode[] = ['required', 'optional', 'staff', 'hidden'];
const STEP_ICONS: Partial<Record<string, IconName>> = {
    student: 'user-circle',
    parents: 'user-group',
    school: 'book-open-01',
    choices: 'task-01',
    check: 'checkmark-circle-02',
};

/** Where a field sits: step, section and field index. */
type Place = { step: number; section: number; field: number };

/**
 * "Formulir pendaftaran" (D-228): the steps and sections of the applicant form with their fields. Staff order the
 * fields, choose how each is filled in, change the wording in three languages, add their own questions and preview a
 * step. Changes are kept as a draft (one at a time) until "Terbitkan"; the published version stays in use until then.
 */
export default function Formulir() {
    const props = usePage<SharedProps & FormulirProps>().props;
    const { published, draft, catalogue, customTypes, classes, errors, locale } = props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const byKey = useMemo(() => new Map(catalogue.map((field) => [field.key, field])), [catalogue]);
    const [definition, setDefinition] = useState<FormDefinition>(props.definition);
    const [dirty, setDirty] = useState(false);
    const [processing, setProcessing] = useState(false);
    const [editing, setEditing] = useState<{ place: Place; field: FieldEntry } | null>(null);
    const [preview, setPreview] = useState<number | null>(null);

    const change = (next: FormDefinition) => {
        setDefinition(next);
        setDirty(true);
    };

    const updateFields = (step: number, section: number, update: (fields: FieldEntry[]) => FieldEntry[]) =>
        change({
            steps: definition.steps.map((s, i) =>
                i !== step
                    ? s
                    : {
                          ...s,
                          sections: s.sections.map((c, j) =>
                              j !== section ? c : { ...c, fields: update(c.fields ?? []) },
                          ),
                      },
            ),
        });

    const visit = (method: 'put' | 'post' | 'delete', url: string, data: Record<string, unknown>) =>
        router.visit(url, {
            method,
            data: data as never,
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: (page) => {
                setDefinition((page.props as unknown as FormulirProps).definition);
                setDirty(false);
            },
        });

    const saveDraft = () => visit('put', '/pengaturan/formulir/draf', { definition });

    const publish = async () => {
        const ok = await confirm({
            title: t('PengaturanFormulir.form.publish_confirm'),
            description: t('PengaturanFormulir.form.publish_confirm_text'),
            confirmLabel: t('PengaturanFormulir.form.publish'),
        });

        if (ok) {
            visit('post', '/pengaturan/formulir/terbitkan', dirty ? { definition } : {});
        }
    };

    const discard = async () => {
        const ok = await confirm({
            title: t('PengaturanFormulir.form.discard_confirm'),
            description: t('PengaturanFormulir.form.discard_confirm_text'),
            confirmLabel: t('PengaturanFormulir.form.discard'),
            tone: 'destructive',
        });

        if (ok) {
            visit('delete', '/pengaturan/formulir/draf', {});
        }
    };

    const remove = async (place: Place, label: string) => {
        const ok = await confirm({
            title: t('PengaturanFormulir.form.remove_confirm', { field: label }),
            description: t('PengaturanFormulir.form.remove_confirm_text'),
            confirmLabel: t('PengaturanFormulir.form.remove'),
            tone: 'destructive',
        });

        if (ok) {
            updateFields(place.step, place.section, (fields) => fields.filter((_, i) => i !== place.field));
        }
    };

    const apply = (field: FieldEntry) => {
        if (!editing) {
            return;
        }

        const { place } = editing;
        const clean: FieldEntry = {
            ...field,
            label: field.label && Object.keys(field.label).length > 0 ? field.label : undefined,
            help: field.help && Object.keys(field.help).length > 0 ? field.help : undefined,
        };

        if (clean.key === '') {
            const taken = usedKeys(definition);
            catalogue.forEach((entry) => taken.add(entry.key));
            clean.key = customKey(clean.label?.id ?? '', taken);
            updateFields(place.step, place.section, (fields) => [...fields, clean]);
        } else {
            updateFields(place.step, place.section, (fields) => fields.map((f, i) => (i === place.field ? clean : f)));
        }

        setEditing(null);
    };

    const general = [errors.definition, errors['definition.steps']].flatMap((message) =>
        typeof message === 'string' && message !== '' ? [message] : [],
    );
    const status: ReactNode = draft
        ? t('PengaturanFormulir.form.draft_open', { version: draft.version, published: published.version })
        : published.publishedOn
          ? t('PengaturanFormulir.form.in_use', { version: published.version, date: published.publishedOn })
          : t('PengaturanFormulir.form.in_use_never');

    return (
        <div className="space-y-6">
            <Card>
                <CardContent className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div className="space-y-1 text-sm">
                        <p data-slot="formulir-status">{status}</p>
                        {dirty && (
                            <p className="flex items-center gap-1.5 font-medium">
                                <Icon name="alert-circle" className="size-4 text-muted-foreground" />
                                {t('PengaturanFormulir.form.unsaved')}
                            </p>
                        )}
                        {general.map((message) => (
                            <p key={message} role="alert" className="text-destructive">
                                {message}
                            </p>
                        ))}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="outline" disabled={processing || !dirty} onClick={saveDraft}>
                            {t('PengaturanFormulir.form.save_draft')}
                        </Button>
                        <Button
                            type="button"
                            disabled={processing || (!draft && !dirty)}
                            onClick={() => void publish()}
                        >
                            {t('PengaturanFormulir.form.publish')}
                        </Button>
                        {draft && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="text-destructive"
                                disabled={processing}
                                onClick={() => void discard()}
                            >
                                {t('PengaturanFormulir.form.discard')}
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>

            <form
                id="formulir-form"
                hidden
                onSubmit={(event) => {
                    event.preventDefault();
                    saveDraft();
                }}
            />

            <PageLayout
                contentsLabel={t('PengaturanFormulir.form.steps')}
                sections={definition.steps.map((step, s) => ({
                    id: `langkah-${step.key}`,
                    label: textIn(step.label, locale),
                    error: errorsUnder(errors, `definition.steps.${s}`).length > 0,
                }))}
                save={{
                    form: 'formulir-form',
                    label: t('PengaturanFormulir.form.save_draft'),
                    processing: processing || !dirty,
                }}
            >
                {definition.steps.map((step, s) => {
                    const count = step.sections.reduce(
                        (total, section) =>
                            total + (section.fields ?? []).filter((field) => field.mode !== 'hidden').length,
                        0,
                    );

                    return (
                        <SettingsSection
                            key={step.key}
                            id={`langkah-${step.key}`}
                            title={`${t('PengaturanFormulir.form.step', { number: s + 1 })}: ${textIn(step.label, locale)}`}
                            intro={t('PengaturanFormulir.form.fields', { count })}
                            icon={STEP_ICONS[step.key]}
                            error={errorsUnder(errors, `definition.steps.${s}`).length > 0}
                            defaultOpen={s === 0}
                        >
                            <div className="space-y-6">
                                <div className="flex justify-end">
                                    <Button type="button" variant="outline" size="sm" onClick={() => setPreview(s)}>
                                        <Icon name="eye" />
                                        {t('PengaturanFormulir.form.preview')}
                                    </Button>
                                </div>
                                {step.sections.map((section, c) => {
                                    const fields = section.fields ?? [];
                                    const path = `definition.steps.${s}.sections.${c}`;

                                    return (
                                        <section
                                            key={section.key}
                                            className="space-y-3"
                                            aria-labelledby={`bagian-${section.key}`}
                                        >
                                            <h3 id={`bagian-${section.key}`} className="text-base font-semibold">
                                                {textIn(section.label, locale)}
                                            </h3>
                                            {section.kind !== 'fields' ? (
                                                <p className="text-sm text-muted-foreground">
                                                    {t(`PengaturanFormulir.form.kinds.${section.kind}`)}
                                                </p>
                                            ) : (
                                                <>
                                                    {fields.length === 0 && (
                                                        <p className="text-sm text-muted-foreground">
                                                            {t('PengaturanFormulir.form.no_fields')}
                                                        </p>
                                                    )}
                                                    <SortableList
                                                        items={fields}
                                                        getId={(field) => field.key}
                                                        getLabel={(field) => fieldLabel(field, byKey, locale)}
                                                        label={textIn(section.label, locale)}
                                                        className="space-y-2"
                                                        disabled={processing}
                                                        onReorder={(_, items) => updateFields(s, c, () => items)}
                                                    >
                                                        {(field, { handle, moveButtons, index }) => {
                                                            const builtIn = byKey.get(field.key);
                                                            const label = fieldLabel(field, byKey, locale);
                                                            const place = { step: s, section: c, field: index };
                                                            const parent = field.visible_if
                                                                ? fields.find(
                                                                      (other) => other.key === field.visible_if?.field,
                                                                  )
                                                                : undefined;

                                                            return (
                                                                <FieldRow
                                                                    label={label}
                                                                    typeLabel={t(
                                                                        `PengaturanFormulir.types.${field.custom ? (field.type ?? 'text') : (builtIn?.type ?? 'text')}`,
                                                                    )}
                                                                    mode={field.mode}
                                                                    modes={
                                                                        field.custom
                                                                            ? ALL_MODES
                                                                            : (builtIn?.modes ?? ALL_MODES)
                                                                    }
                                                                    fixed={isFixed(field, byKey)}
                                                                    personal={
                                                                        builtIn?.personal === true && !field.custom
                                                                    }
                                                                    custom={field.custom === true}
                                                                    shownIf={
                                                                        parent
                                                                            ? fieldLabel(parent, byKey, locale)
                                                                            : undefined
                                                                    }
                                                                    errors={errorsUnder(
                                                                        errors,
                                                                        `${path}.fields.${index}`,
                                                                    )}
                                                                    handle={handle}
                                                                    moveButtons={moveButtons}
                                                                    onMode={(mode) =>
                                                                        updateFields(s, c, (all) =>
                                                                            all.map((f, i) =>
                                                                                i === index ? { ...f, mode } : f,
                                                                            ),
                                                                        )
                                                                    }
                                                                    onEdit={() => setEditing({ place, field })}
                                                                    onRemove={
                                                                        field.custom
                                                                            ? () => void remove(place, label)
                                                                            : undefined
                                                                    }
                                                                />
                                                            );
                                                        }}
                                                    </SortableList>
                                                    {sectionErrors(errors, path).map((message) => (
                                                        <p
                                                            key={message}
                                                            role="alert"
                                                            className="text-sm text-destructive"
                                                        >
                                                            {message}
                                                        </p>
                                                    ))}
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setEditing({
                                                                place: { step: s, section: c, field: fields.length },
                                                                field: {
                                                                    key: '',
                                                                    custom: true,
                                                                    type: 'text',
                                                                    mode: 'optional',
                                                                },
                                                            })
                                                        }
                                                    >
                                                        <Icon name="add-01" />
                                                        {t('PengaturanFormulir.form.add')}
                                                    </Button>
                                                </>
                                            )}
                                        </section>
                                    );
                                })}
                            </div>
                        </SettingsSection>
                    );
                })}
            </PageLayout>

            {editing && (
                <FieldDialog
                    field={editing.field}
                    builtIn={editing.field.custom ? undefined : byKey.get(editing.field.key)}
                    customTypes={customTypes}
                    modes={ALL_MODES}
                    onApply={apply}
                    onClose={() => setEditing(null)}
                />
            )}

            <Sheet open={preview !== null} onOpenChange={(open) => !open && setPreview(null)}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
                    <SheetHeader>
                        <SheetTitle>
                            {t('PengaturanFormulir.form.preview')}
                            {preview !== null && definition.steps[preview]
                                ? `: ${textIn(definition.steps[preview].label, locale)}`
                                : ''}
                        </SheetTitle>
                        <SheetDescription>{t('PengaturanFormulir.form.preview_intro')}</SheetDescription>
                    </SheetHeader>
                    {preview !== null && definition.steps[preview] && (
                        <div className="px-4 pb-6">
                            <StepPreview
                                step={definition.steps[preview]}
                                catalogue={byKey}
                                classes={classes}
                                locale={locale}
                            />
                        </div>
                    )}
                </SheetContent>
            </Sheet>

            {dialog}
        </div>
    );
}

Formulir.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
