import { usePage } from '@inertiajs/react';
import { useRef, type ReactNode } from 'react';
import { useFormContext, useWatch } from 'react-hook-form';
import { z } from 'zod';

import { Notice } from '@/components/admin/Notice';
import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import { RadioGroupField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Progress } from '@/components/ui/progress';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { FIELD_MODES, groupFields, initialModes, parentNameMissing, type FormFieldInfo } from './field-modes';
import { formatNumber, formatProblem, insertToken, maxSequence, TOKENS, type NumberUsage } from './number-format';

type PendaftaranProps = PageProps<{
    values: {
        onlineOpen: boolean;
        numberFormat: string;
        numberScope: 'year' | 'never';
        fields: Record<string, string>;
    };
    fields: FormFieldInfo[];
    sections: string[];
    parentNames: string[];
    sample: { year: string; wave: number; class: number };
    usage: NumberUsage | null;
    action: string;
}>;

const number = (value: number) => value.toLocaleString('id-ID');

/** Registration settings: online switch, number format with a live preview, and the form fields (D-117, D-120). */
export default function Pendaftaran() {
    const { values, fields, sections, parentNames, action } = usePage<PendaftaranProps>().props;
    const t = useT();
    const groups = groupFields(fields, sections);

    const schema = z
        .object({
            onlineOpen: z.boolean(),
            numberFormat: z.string().superRefine((format, ctx) => {
                const problem = formatProblem(format.trim());
                if (problem) {
                    ctx.addIssue({
                        code: 'custom',
                        message: t(`Pendaftaran.registrationSettings.problems.${problem}`),
                    });
                }
            }),
            numberScope: z.enum(['year', 'never'], t('Pendaftaran.registrationSettings.numberScopeInvalid')),
            fields: z.record(z.string(), z.string()),
        })
        .superRefine((data, ctx) => {
            if (parentNameMissing(data.fields, parentNames)) {
                ctx.addIssue({
                    code: 'custom',
                    path: ['fields', parentNames[0] ?? 'father_name'],
                    message: t('Pendaftaran.registrationSettings.parentNameNeeded'),
                });
            }
        });

    const form = useSpmbForm({
        schema,
        defaultValues: {
            onlineOpen: values.onlineOpen,
            numberFormat: values.numberFormat,
            numberScope: values.numberScope,
            fields: initialModes(fields, values.fields),
        },
    });

    const rail = [
        { id: 'online', label: t('Pendaftaran.registrationSettings.onlineSection') },
        { id: 'nomor', label: t('Pendaftaran.registrationSettings.numberSection') },
        { id: 'isian', label: t('Pendaftaran.registrationSettings.fieldsSection') },
    ];

    return (
        <SpmbForm form={form} action={action} visitOptions={{ forceFormData: true }} className="flex flex-col gap-6">
            <SettingsSections rail={rail}>
                <SettingsSection
                    id="online"
                    title={t('Pendaftaran.registrationSettings.onlineSection')}
                    description={t('Pendaftaran.registrationSettings.onlineSectionHelp')}
                >
                    <SwitchField
                        name="onlineOpen"
                        label={t('Pendaftaran.registrationSettings.onlineOpen')}
                        description={t('Pendaftaran.registrationSettings.onlineOpenHelp')}
                    />
                </SettingsSection>
                <SettingsSection
                    id="nomor"
                    title={t('Pendaftaran.registrationSettings.numberSection')}
                    description={t('Pendaftaran.registrationSettings.numberSectionHelp')}
                >
                    <NumberFormatField />
                    <NumberPreview />
                    <RadioGroupField
                        name="numberScope"
                        label={t('Pendaftaran.registrationSettings.numberScope')}
                        options={(['year', 'never'] as const).map((scope) => ({
                            value: scope,
                            label: t(`Pendaftaran.registrationSettings.numberScopes.${scope}`),
                        }))}
                    />
                    <NumberUsageBar />
                    <p className="text-sm text-muted-foreground">{t('Pendaftaran.registrationSettings.numberNote')}</p>
                </SettingsSection>
                <SettingsSection
                    id="isian"
                    title={t('Pendaftaran.registrationSettings.fieldsSection')}
                    description={t('Pendaftaran.registrationSettings.fieldsSectionHelp')}
                >
                    <p className="text-sm text-muted-foreground">
                        {t('Pendaftaran.registrationSettings.fieldsCoreNote')}
                    </p>
                    {groups.map((group) => (
                        <fieldset key={group.key} className="flex flex-col gap-2">
                            <legend className="mb-2 font-medium">
                                {t(`Pendaftaran.registrationSettings.sections.${group.key}`)}
                            </legend>
                            {group.key === 'parents' && (
                                <p className="text-sm text-muted-foreground">
                                    {t('Pendaftaran.registrationSettings.fieldsParentNote')}
                                </p>
                            )}
                            <div className="divide-y rounded-md border">
                                {group.fields.map((field) => (
                                    <FieldModeRow key={field.key} field={field} />
                                ))}
                            </div>
                        </fieldset>
                    ))}
                </SettingsSection>
            </SettingsSections>
            <div className="flex justify-end border-t pt-6">
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Pendaftaran.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

/** The format input with token buttons that insert at the cursor. */
function NumberFormatField() {
    const t = useT();
    const { control, getValues, setValue } = useFormContext<{ numberFormat: string }>();
    const input = useRef<HTMLInputElement | null>(null);

    const add = (token: string) => {
        const element = input.current;
        const value = getValues('numberFormat') ?? '';
        const start = element?.selectionStart ?? value.length;
        const end = element?.selectionEnd ?? start;
        const next = insertToken(value, `{${token}}`, start, end);
        setValue('numberFormat', next.value, { shouldDirty: true, shouldValidate: true });
        requestAnimationFrame(() => {
            element?.focus();
            element?.setSelectionRange(next.cursor, next.cursor);
        });
    };

    return (
        <FormField
            control={control}
            name="numberFormat"
            render={({ field }) => (
                <FormItem>
                    <FormLabel>{t('Pendaftaran.registrationSettings.numberFormat')}</FormLabel>
                    <FormControl>
                        <Input
                            {...field}
                            ref={(element) => {
                                field.ref(element);
                                input.current = element;
                            }}
                            value={field.value ?? ''}
                            className="font-mono"
                            autoComplete="off"
                            spellCheck={false}
                            maxLength={40}
                            aria-required
                        />
                    </FormControl>
                    <FormDescription>{t('Pendaftaran.registrationSettings.numberFormatHelp')}</FormDescription>
                    <FormMessage />
                    <div
                        role="group"
                        aria-label={t('Pendaftaran.registrationSettings.tokensLabel')}
                        className="mt-1 flex flex-wrap gap-2"
                    >
                        {TOKENS.map((token) => (
                            <Button key={token} type="button" variant="outline" size="sm" onClick={() => add(token)}>
                                <Icon name="add-01" />
                                {t(`Pendaftaran.registrationSettings.tokens.${token}.label`)}
                                <span className="font-mono text-muted-foreground">{`{${token}}`}</span>
                            </Button>
                        ))}
                    </div>
                    <dl className="mt-2 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
                        {TOKENS.map((token) => (
                            <div key={token} className="contents">
                                <dt className="font-mono">{`{${token}}`}</dt>
                                <dd className="text-muted-foreground">
                                    {t(`Pendaftaran.registrationSettings.tokens.${token}.help`)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </FormItem>
            )}
        />
    );
}

/** First and last number of the typed format, updated on every key press. */
export function NumberPreview() {
    const { sample, usage } = usePage<PendaftaranProps>().props;
    const t = useT();
    const [format = '', scope = 'year'] = useWatch<{ numberFormat: string; numberScope: string }>({
        name: ['numberFormat', 'numberScope'],
    });
    const problem = formatProblem(format.trim());
    const max = maxSequence(format);

    return (
        <div className="flex flex-col gap-3 rounded-md border p-4" aria-live="polite">
            <p className="text-sm font-medium">{t('Pendaftaran.registrationSettings.preview')}</p>
            {problem ? (
                <p className="text-sm text-destructive">{t(`Pendaftaran.registrationSettings.problems.${problem}`)}</p>
            ) : (
                <>
                    <dl className="grid gap-x-6 gap-y-1 sm:grid-cols-[auto_1fr]">
                        <dt className="text-sm text-muted-foreground">
                            {t('Pendaftaran.registrationSettings.previewFirst')}
                        </dt>
                        <dd className="font-mono text-lg font-semibold" data-testid="preview-first">
                            {formatNumber(format.trim(), sample.year, 1, sample.wave, sample.class)}
                        </dd>
                        <dt className="text-sm text-muted-foreground">
                            {t('Pendaftaran.registrationSettings.previewLast')}
                        </dt>
                        <dd className="font-mono" data-testid="preview-last">
                            {formatNumber(format.trim(), sample.year, max, sample.wave, sample.class)}
                        </dd>
                    </dl>
                    <p className="text-sm text-muted-foreground">
                        {t('Pendaftaran.registrationSettings.previewCapacity', [
                            number(max),
                            t(
                                scope === 'never'
                                    ? 'Pendaftaran.registrationSettings.previewForever'
                                    : 'Pendaftaran.registrationSettings.previewPerYear',
                            ),
                        ])}{' '}
                        {t('Pendaftaran.registrationSettings.previewSample', [sample.year, sample.wave, sample.class])}
                    </p>
                    {usage && max <= usage.used && (
                        <Notice tone="warning">
                            {t('Pendaftaran.registrationSettings.previewTooSmall', [number(max), number(usage.used)])}
                        </Notice>
                    )}
                </>
            )}
        </div>
    );
}

/** How much of the current year's sequence is used (saved format), with the 90% warning (D-117). */
function NumberUsageBar() {
    const { usage, sample } = usePage<PendaftaranProps>().props;
    const t = useT();

    if (!usage) {
        return <p className="text-sm text-muted-foreground">{t('Pendaftaran.registrationSettings.noYear')}</p>;
    }

    const percent = Math.min(100, Math.round(usage.share * 1000) / 10);

    return (
        <div className="flex flex-col gap-2">
            <div className="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                <span className="font-medium">{t('Pendaftaran.registrationSettings.usage', [sample.year])}</span>
                <span className="text-muted-foreground">
                    {t('Pendaftaran.registrationSettings.usageText', [number(usage.used), number(usage.max)])}
                </span>
            </div>
            <Progress
                value={percent}
                aria-label={t('Pendaftaran.registrationSettings.usage', [sample.year])}
                className={usage.warning ? '[&>[data-slot=progress-indicator]]:bg-amber-500' : undefined}
            />
            {usage.full ? (
                <Notice tone="error">{t('Pendaftaran.registrationSettings.usageFull')}</Notice>
            ) : (
                usage.warning && <Notice tone="warning">{t('Pendaftaran.registrationSettings.usageWarning')}</Notice>
            )}
        </div>
    );
}

/** One form field with its mode as a row of radios (core fields: "Selalu wajib"). */
function FieldModeRow({ field }: { field: FormFieldInfo }) {
    const t = useT();
    const { control } = useFormContext<{ fields: Record<string, string> }>();

    if (field.core) {
        return (
            <div className="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <span className="text-sm font-medium">{field.label}</span>
                <span className="text-sm text-muted-foreground">
                    {t('Pendaftaran.registrationSettings.fieldsCore')}
                </span>
            </div>
        );
    }

    return (
        <FormField
            control={control}
            name={`fields.${field.key}`}
            render={({ field: input }) => (
                <FormItem className="gap-2 px-4 py-3">
                    <div className="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <FormLabel className="text-sm font-medium">{field.label}</FormLabel>
                        <FormControl>
                            <RadioGroup
                                ref={input.ref}
                                name={input.name}
                                value={input.value ?? ''}
                                onValueChange={input.onChange}
                                className="flex flex-wrap gap-x-4 gap-y-2"
                            >
                                {FIELD_MODES.filter((mode) => field.modes.includes(mode)).map((mode) => {
                                    const id = `mode-${field.key}-${mode}`;

                                    return (
                                        <div key={mode} className="flex items-center gap-1.5">
                                            <RadioGroupItem id={id} value={mode} />
                                            <label htmlFor={id} className="text-sm">
                                                {t(`Pendaftaran.registrationSettings.modes.${mode}`)}
                                            </label>
                                        </div>
                                    );
                                })}
                            </RadioGroup>
                        </FormControl>
                    </div>
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

Pendaftaran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
