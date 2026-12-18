import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';

import {
    InputField,
    SelectField,
    SpmbForm,
    Stepper,
    SubmitButton,
    TextareaField,
    useSpmbForm,
    type SelectOption,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { NONE, WIZARD_STEPS, schoolDefaults, schoolPayload, schoolSchema, slugify, stepWithError } from './school-form';
import type { CreateProps } from './types';

/**
 * Add a school (D-203, D-219): four steps (identity, domains, Super Admin, plan) in one form. Every step stays
 * mounted (only the current one is shown), so the server's errors land on their fields and the wizard jumps to the
 * first step with an error. The code (slug) follows the name until it is edited by hand.
 */
export default function Create() {
    const page = usePage<SharedProps & CreateProps>();
    const { presets, plans, errors } = page.props;
    const t = useT();
    const [current, setCurrent] = useState(0);
    const form = useSpmbForm({ schema: schoolSchema(t), defaultValues: schoolDefaults });
    const { submitCount } = form.formState;
    const last = WIZARD_STEPS.length - 1;

    // The slug follows the name until the person edits it.
    useEffect(() => {
        const subscription = form.watch((values, { name }) => {
            if (name === 'name' && !form.getFieldState('slug').isDirty) {
                form.setValue('slug', slugify(values.name ?? ''), {
                    shouldValidate: form.getFieldState('slug').isTouched,
                });
            }
        });

        return () => subscription.unsubscribe();
    }, [form]);

    // After a failed save (client or server), show the first step with an error (adjusted while rendering).
    const [seen, setSeen] = useState({ errors, submitCount });
    if (seen.errors !== errors || seen.submitCount !== submitCount) {
        setSeen({ errors, submitCount });
        const index = stepWithError({ ...errors, ...form.formState.errors });
        if (index !== null) {
            setCurrent(index);
        }
    }

    const next = async () => {
        if (await form.trigger([...(WIZARD_STEPS[current]?.fields ?? [])])) {
            setCurrent((index) => Math.min(index + 1, last));
        }
    };

    const presetOptions: SelectOption[] = [
        { value: NONE, label: t('PlatformSekolah.noPreset') },
        ...presets.map((preset) => ({ value: preset, label: preset })),
    ];
    const planOptions: SelectOption[] = [
        { value: NONE, label: t('PlatformSekolah.noPlan') },
        ...plans.map((plan) => ({ value: plan.id, label: plan.name })),
    ];
    const fieldErrors = form.formState.errors;
    const steps = WIZARD_STEPS.map((step) => ({
        id: step.id,
        title: t(`PlatformSekolah.wizard.${step.id}`),
        error: step.fields.some((field) => fieldErrors[field] !== undefined),
    }));
    const section = (index: number, children: ReactNode) => (
        <Card hidden={index !== current} data-step={steps[index]?.id}>
            <CardHeader>
                <CardTitle>{steps[index]?.title}</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-5">{children}</CardContent>
        </Card>
    );

    return (
        <div className="flex flex-col gap-6">
            <Stepper steps={steps} current={current} label={t('PlatformSekolah.wizard.label')} onSelect={setCurrent} />

            <SpmbForm form={form} action="/sekolah" transform={schoolPayload} className="flex flex-col gap-6">
                {section(
                    0,
                    <>
                        <InputField
                            name="name"
                            label={t('PlatformSekolah.fields.name')}
                            description={t('PlatformSekolah.hints.name')}
                            autoComplete="off"
                            required
                        />
                        <InputField
                            name="slug"
                            label={t('PlatformSekolah.fields.slug')}
                            description={t('PlatformSekolah.hints.slug')}
                            autoComplete="off"
                            required
                        />
                        <SelectField
                            name="preset"
                            label={t('PlatformSekolah.fields.preset')}
                            description={t('PlatformSekolah.hints.preset')}
                            options={presetOptions}
                        />
                    </>,
                )}
                {section(
                    1,
                    <>
                        <InputField
                            name="domain"
                            label={t('PlatformSekolah.fields.domain')}
                            description={t('PlatformSekolah.hints.domain')}
                            autoComplete="off"
                            inputMode="url"
                            required
                        />
                        <TextareaField
                            name="extra_domains"
                            label={t('PlatformSekolah.fields.extraDomains')}
                            description={t('PlatformSekolah.hints.extraDomains')}
                            rows={3}
                        />
                    </>,
                )}
                {section(
                    2,
                    <>
                        <InputField
                            name="admin_name"
                            label={t('PlatformSekolah.fields.adminName')}
                            description={t('PlatformSekolah.hints.adminName')}
                            autoComplete="off"
                            required
                        />
                        <InputField
                            name="admin_email"
                            type="email"
                            label={t('PlatformSekolah.fields.adminEmail')}
                            description={t('PlatformSekolah.hints.adminEmail')}
                            autoComplete="off"
                            required
                        />
                    </>,
                )}
                {section(
                    3,
                    <SelectField
                        name="plan_id"
                        label={t('PlatformSekolah.fields.plan')}
                        description={t('PlatformSekolah.hints.plan')}
                        options={planOptions}
                    />,
                )}

                <div className="flex flex-wrap gap-2">
                    {current > 0 && (
                        <Button type="button" variant="outline" onClick={() => setCurrent((index) => index - 1)}>
                            <Icon name="arrow-left-01-round" aria-hidden />
                            {t('PlatformSekolah.wizard.back')}
                        </Button>
                    )}
                    {current < last ? (
                        <Button type="button" onClick={() => void next()}>
                            {t('PlatformSekolah.wizard.next')}
                            <Icon name="arrow-right-01-round" aria-hidden />
                        </Button>
                    ) : (
                        <SubmitButton>{t('PlatformSekolah.wizard.submit')}</SubmitButton>
                    )}
                    <Button variant="ghost" asChild>
                        <Link href="/sekolah">{t('PlatformSekolah.wizard.cancel')}</Link>
                    </Button>
                </div>
            </SpmbForm>
        </div>
    );
}

Create.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
