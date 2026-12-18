import { Link, usePage } from '@inertiajs/react';
import { useMemo, type ReactNode } from 'react';
import { useWatch } from 'react-hook-form';

import {
    CheckboxGroupField,
    InputField,
    SelectField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { planDefaults, planPayload, planSchema, type PlanFormInput } from './plan-form';
import type { FormProps, LimitField } from './types';

/**
 * Add or change a plan: code, name, price, period, order and every usage limit (`plan.*`). A blank number means no
 * limit; "Semua" on a list means everything, including what is added later.
 */
export default function Form() {
    const { plan, limits, limitFields, periods } = usePage<SharedProps & FormProps>().props;
    const t = useT();
    const creating = plan === null;
    const schema = useMemo(() => planSchema(t, limitFields), [t, limitFields]);
    const form = useSpmbForm({ schema, defaultValues: planDefaults({ plan, limits, limitFields }) });

    return (
        <SpmbForm
            form={form}
            action={creating ? '/paket' : `/paket/${plan.id}`}
            method={creating ? 'post' : 'put'}
            transform={planPayload(limitFields)}
            className="flex flex-col gap-6"
        >
            <Card>
                <CardHeader>
                    <CardTitle>{t('BillingPaket.form.identity')}</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-5 md:grid-cols-2">
                    <InputField
                        name="code"
                        label={t('BillingPaket.fields.code')}
                        description={t('BillingPaket.hints.code')}
                        autoComplete="off"
                        required
                    />
                    <InputField name="name" label={t('BillingPaket.fields.name')} autoComplete="off" required />
                    <InputField
                        name="price"
                        inputMode="numeric"
                        label={t('BillingPaket.fields.price')}
                        description={t('BillingPaket.hints.price')}
                        required
                    />
                    <SelectField
                        name="period"
                        label={t('BillingPaket.fields.period')}
                        options={periods.map((period) => ({
                            value: period,
                            label: t(`BillingPaket.period.${period}`),
                        }))}
                        required
                    />
                    <InputField
                        name="sort_order"
                        inputMode="numeric"
                        label={t('BillingPaket.fields.sortOrder')}
                        description={t('BillingPaket.hints.sortOrder')}
                        required
                    />
                    <TextareaField
                        name="description"
                        label={t('BillingPaket.fields.description')}
                        description={t('BillingPaket.hints.description')}
                        rows={3}
                        className="md:col-span-2"
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('BillingPaket.form.limits')}</CardTitle>
                    <CardDescription>{t('BillingPaket.form.limitsDescription')}</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-6 md:grid-cols-2">
                    {limitFields.map((field) => (
                        <LimitInput key={field.key} field={field} />
                    ))}
                </CardContent>
            </Card>

            <div className="flex flex-wrap gap-2">
                <SubmitButton>{creating ? t('BillingPaket.form.create') : t('BillingPaket.form.save')}</SubmitButton>
                <Button variant="outline" asChild>
                    <Link href="/paket">{t('BillingPaket.form.cancel')}</Link>
                </Button>
            </div>
        </SpmbForm>
    );
}

function LimitInput({ field }: { field: LimitField }) {
    const t = useT();
    const label = t(`BillingPaket.limits.${field.key}`);
    const all = useWatch<PlanFormInput>({ name: `all.${field.key}` });

    if (field.kind === 'flag') {
        return <SwitchField<PlanFormInput> name={`limits.${field.key}`} label={label} />;
    }

    if (field.kind === 'count') {
        return (
            <InputField<PlanFormInput>
                name={`limits.${field.key}`}
                inputMode="numeric"
                label={label}
                description={
                    typeof field.default === 'number'
                        ? t('BillingPaket.form.unlimited', [String(field.default)])
                        : t('BillingPaket.form.unlimitedDefault')
                }
            />
        );
    }

    return (
        <fieldset className="flex flex-col gap-3 md:col-span-2">
            <legend className="mb-2 text-sm font-medium">{label}</legend>
            <SwitchField<PlanFormInput> name={`all.${field.key}`} label={t('BillingPaket.limits.all')} />
            {all !== true && (
                <CheckboxGroupField<PlanFormInput>
                    name={`limits.${field.key}`}
                    label={label}
                    options={field.options}
                    className="[&>label]:sr-only"
                />
            )}
        </fieldset>
    );
}

Form.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
