import { useEffect } from 'react';

import { Notice } from '@/components/admin/Notice';
import { InputField, RadioGroupField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { codeFromName, componentSchema, componentValues, type ComponentInput } from './component-schema';
import type { ComponentLimits, ComponentRow } from './types';

/**
 * Add or edit one score component inside the dialog of Tes/NilaiKomponen. A new component gets its code from
 * the name until the code is typed by hand. Once a component has scores, its kind, range and options are
 * fixed (the server refuses a change too).
 */
export function ComponentForm({
    row,
    rows,
    limits,
    yearId,
    action,
    onDone,
}: {
    row: ComponentRow | null;
    rows: ComponentRow[];
    limits: ComponentLimits;
    yearId: number;
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const others = rows.filter((other) => other.id !== row?.id).map((other) => other.code);
    const form = useSpmbForm({ schema: componentSchema(t, limits, others), defaultValues: componentValues(row) });
    const kind = form.watch('kind');
    const name = form.watch('name');
    const used = row !== null && row.results > 0;
    const { setValue, getFieldState } = form;

    useEffect(() => {
        if (row === null && !getFieldState('code').isDirty) {
            setValue('code', codeFromName(name ?? '', limits.codeMax));
        }
    }, [name, row, limits.codeMax, setValue, getFieldState]);

    return (
        <SpmbForm
            form={form}
            action={action}
            transform={(values) => ({ ...values, is_active: values.is_active ? '1' : '0', tahun: yearId })}
            onSuccess={onDone}
            className="grid gap-5"
        >
            {used && <Notice tone="info">{t('TesNilai.componentUsedNote')}</Notice>}
            <InputField<ComponentInput>
                name="name"
                label={t('TesNilai.componentName')}
                description={t('TesNilai.componentNameHelp')}
                required
                autoComplete="off"
            />
            <InputField<ComponentInput>
                name="code"
                label={t('TesNilai.componentCode')}
                description={t('TesNilai.componentCodeHelp')}
                required
                autoComplete="off"
            />
            <RadioGroupField<ComponentInput>
                name="kind"
                label={t('TesNilai.componentKind')}
                required
                disabled={used}
                options={[
                    { value: 'score', label: t('TesNilai.componentKindScore') },
                    { value: 'grade', label: t('TesNilai.componentKindGrade') },
                ]}
            />
            {kind === 'score' ? (
                <>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <InputField<ComponentInput>
                            name="min_score"
                            label={t('TesNilai.componentMin')}
                            required
                            disabled={used}
                            inputMode="decimal"
                        />
                        <InputField<ComponentInput>
                            name="max_score"
                            label={t('TesNilai.componentMax')}
                            required
                            disabled={used}
                            inputMode="decimal"
                        />
                    </div>
                    <InputField<ComponentInput>
                        name="weight"
                        label={t('TesNilai.componentWeight')}
                        description={t('TesNilai.componentWeightHelp')}
                        inputMode="decimal"
                    />
                </>
            ) : (
                <InputField<ComponentInput>
                    name="grade_options"
                    label={t('TesNilai.componentOptions')}
                    description={t('TesNilai.componentOptionsHelp')}
                    required
                    disabled={used}
                    autoComplete="off"
                />
            )}
            <SwitchField<ComponentInput>
                name="is_active"
                label={t('TesNilai.componentActive')}
                description={t('TesNilai.componentActiveHelp')}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('TesNilai.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('TesNilai.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
