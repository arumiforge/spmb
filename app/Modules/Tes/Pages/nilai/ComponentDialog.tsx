import { useEffect, useRef } from 'react';
import { useWatch } from 'react-hook-form';
import { z } from 'zod';

import { InputField, RadioGroupField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Notice } from '@/components/admin/Notice';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';

import { codeFrom } from './code';
import type { ComponentLimits, ComponentRow } from './types';

/** Rules live on the server (ScoreComponents); the client only shapes the values. */
const schema = z.looseObject({});

type ComponentForm = {
    name: string;
    code: string;
    kind: string;
    min_score: string;
    max_score: string;
    weight: string;
    grade_options: string;
};

function formDefaults(component: ComponentRow | null): ComponentForm {
    return {
        name: component?.name ?? '',
        code: component?.code ?? '',
        kind: component?.kind ?? 'score',
        min_score: component ? component.min : '0',
        max_score: component ? component.max : '100',
        weight: component?.weight ?? '',
        grade_options: (component?.options ?? []).join(', '),
    };
}

export interface ComponentDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** The component being changed; null adds a new one. */
    component: ComponentRow | null;
    limits: ComponentLimits;
    storeUrl: string;
}

/**
 * Add or change one score component. Once it has values, its kind, range and choices are fixed: they are named in a
 * notice instead of shown as fields.
 */
export function ComponentDialog({ open, onOpenChange, component, limits, storeUrl }: ComponentDialogProps) {
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: formDefaults(component) });
    const { reset, control, setValue, getValues } = form;
    const kind = useWatch({ control, name: 'kind' });
    const name = useWatch({ control, name: 'name' });
    const filledCode = useRef('');
    const used = component?.used ?? false;
    const grade = kind === 'grade';

    useEffect(() => {
        if (open) {
            filledCode.current = '';
            reset(formDefaults(component));
        }
    }, [open, component, reset]);

    // A new component gets its code from the name, until someone types a code.
    useEffect(() => {
        if (open && component === null && getValues('code') === filledCode.current) {
            filledCode.current = codeFrom(String(name), limits.code);
            setValue('code', filledCode.current);
        }
    }, [name, open, component, limits.code, getValues, setValue]);

    const rule = component
        ? component.kind === 'grade'
            ? component.options.join(', ')
            : t('NilaiKomponen.ui.range', { min: component.min, max: component.max })
        : '';

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>
                        {component
                            ? t('NilaiKomponen.ui.form.editTitle', { name: component.name })
                            : t('NilaiKomponen.ui.form.addTitle')}
                    </DialogTitle>
                    <DialogDescription>{t('NilaiKomponen.ui.form.intro')}</DialogDescription>
                </DialogHeader>
                <SpmbForm
                    form={form}
                    action={component ? component.actions.update : storeUrl}
                    method={component ? 'put' : 'post'}
                    visitOptions={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col gap-6"
                >
                    {used ? <Notice>{t('NilaiKomponen.ui.form.usedNote', { rule })}</Notice> : null}
                    <InputField
                        name="name"
                        label={t('NilaiKomponen.ui.form.name')}
                        description={t('NilaiKomponen.ui.form.nameHelp')}
                        autoComplete="off"
                        required
                    />
                    <InputField
                        name="code"
                        label={t('NilaiKomponen.ui.form.code')}
                        description={t('NilaiKomponen.ui.form.codeHelp')}
                        autoComplete="off"
                        required
                    />
                    {used ? null : (
                        <RadioGroupField
                            name="kind"
                            label={t('NilaiKomponen.ui.kind')}
                            options={[
                                {
                                    value: 'score',
                                    label: t('NilaiKomponen.ui.form.kindScore'),
                                    description: t('NilaiKomponen.ui.form.kindScoreHelp'),
                                },
                                {
                                    value: 'grade',
                                    label: t('NilaiKomponen.ui.form.kindGrade'),
                                    description: t('NilaiKomponen.ui.form.kindGradeHelp'),
                                },
                            ]}
                            required
                        />
                    )}
                    {used || grade ? null : (
                        <div className="grid items-start gap-4 sm:grid-cols-2">
                            <InputField
                                name="min_score"
                                label={t('NilaiKomponen.ui.form.min')}
                                inputMode="decimal"
                                autoComplete="off"
                                required
                            />
                            <InputField
                                name="max_score"
                                label={t('NilaiKomponen.ui.form.max')}
                                inputMode="decimal"
                                autoComplete="off"
                                required
                            />
                        </div>
                    )}
                    {!used && grade ? (
                        <InputField
                            name="grade_options"
                            label={t('NilaiKomponen.ui.form.options')}
                            description={t('NilaiKomponen.ui.form.optionsHelp', {
                                min: limits.optionsMin,
                                max: limits.optionsMax,
                                length: limits.option,
                            })}
                            autoComplete="off"
                            required
                        />
                    ) : null}
                    {grade ? null : (
                        <InputField
                            name="weight"
                            label={t('NilaiKomponen.ui.form.weight')}
                            description={t('NilaiKomponen.ui.form.weightHelp')}
                            inputMode="decimal"
                            autoComplete="off"
                        />
                    )}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('NilaiKomponen.ui.cancel')}
                        </Button>
                        <SubmitButton>{t('NilaiKomponen.ui.save')}</SubmitButton>
                    </DialogFooter>
                </SpmbForm>
            </DialogContent>
        </Dialog>
    );
}
