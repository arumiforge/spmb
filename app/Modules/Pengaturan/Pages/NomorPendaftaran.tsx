import { usePage } from '@inertiajs/react';
import { useRef, type ReactNode } from 'react';
import { useFormContext, useWatch } from 'react-hook-form';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { fieldOf, hasErrors, SaveBar, SettingField, SettingsSection } from '../components';
import { insertAt } from './NomorDokumen/pattern';
import { PatternPreview } from './NomorDokumen/PatternPreview';
import type { NomorPendaftaranProps, PatternToken } from './NomorDokumen/types';

const FORM_ID = 'pengaturan-nomor-pendaftaran';

/** Rules live on the server (settings catalogue and NumberPattern); the client only shapes the values. */
const schema = z.looseObject({});

const SECTIONS = {
    pattern: ['strategy', 'format'],
    counter: ['scope'],
} as const;

/**
 * "Nomor pendaftaran" (`pengaturan.nomor-pendaftaran`, D-226): how numbers are made, the pattern with code buttons
 * and a live example (worked out in the browser, confirmed by the server), and when the running number restarts.
 */
export default function NomorPendaftaran() {
    const { fields, values, tokens, example, action, previewUrl } = usePage<SharedProps & NomorPendaftaranProps>()
        .props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;
    const field = (name: string) => fieldOf(fields, name);
    const sectionIds = Object.keys(SECTIONS) as (keyof typeof SECTIONS)[];

    return (
        <PageLayout
            sections={sectionIds.map((id) => ({
                id: `bagian-${id}`,
                label: t(`PengaturanNomorDokumen.number.sections.${id}`),
                error: hasErrors(errors, [...SECTIONS[id]]),
            }))}
            save={{ form: FORM_ID, label: t('Pengaturan.save'), processing: form.formState.isSubmitting }}
        >
            <SpmbForm id={FORM_ID} form={form} action={action} method="put" className="flex flex-col gap-6">
                <SettingsSection
                    id="bagian-pattern"
                    title={t('PengaturanNomorDokumen.number.sections.pattern')}
                    intro={t('PengaturanNomorDokumen.number.sections.patternHelp')}
                    icon="id"
                    fields={[...SECTIONS.pattern]}
                    defaultOpen
                >
                    <SettingField
                        field={field('strategy')}
                        description={t('PengaturanNomorDokumen.number.strategyHelp')}
                    />
                    <PatternField
                        label={field('format').label}
                        readOnly={field('format').readOnly}
                        maxLength={example.maxLength}
                        tokens={tokens}
                    />
                    <PatternPreview example={example} previewUrl={previewUrl} />
                </SettingsSection>

                <SettingsSection
                    id="bagian-counter"
                    title={t('PengaturanNomorDokumen.number.sections.counter')}
                    intro={t('PengaturanNomorDokumen.number.sections.counterHelp')}
                    icon="text-number-sign"
                    fields={[...SECTIONS.counter]}
                    defaultOpen
                >
                    <SettingField field={field('scope')} description={t('PengaturanNomorDokumen.number.scopeHelp')} />
                </SettingsSection>

                <SaveBar />
            </SpmbForm>
        </PageLayout>
    );
}

/** The pattern input with buttons that put a code where the cursor is. */
function PatternField({
    label,
    readOnly,
    maxLength,
    tokens,
}: {
    label: string;
    readOnly: boolean;
    maxLength: number;
    tokens: PatternToken[];
}) {
    const t = useT();
    const { control, setValue, getValues } = useFormContext();
    const input = useRef<HTMLInputElement | null>(null);
    const value = useWatch({ control, name: 'format' });
    const length = typeof value === 'string' ? value.length : 0;

    const insert = (token: string) => {
        const current = String(getValues('format') ?? '');
        const element = input.current;
        const start = element?.selectionStart ?? current.length;
        const end = element?.selectionEnd ?? current.length;
        const next = insertAt(current, token, start, end);

        setValue('format', next.value, { shouldDirty: true });
        requestAnimationFrame(() => {
            element?.focus();
            element?.setSelectionRange(next.caret, next.caret);
        });
    };

    return (
        <div className="flex flex-col gap-4">
            <FormField
                control={control}
                name="format"
                render={({ field }) => (
                    <FormItem>
                        <FormLabel>
                            <span>{label}</span>
                            <span aria-hidden="true" className="text-destructive">
                                *
                            </span>
                        </FormLabel>
                        <FormControl>
                            <Input
                                {...field}
                                ref={(element) => {
                                    field.ref(element);
                                    input.current = element;
                                }}
                                value={field.value ?? ''}
                                disabled={readOnly}
                                aria-required
                                dir="ltr"
                                autoComplete="off"
                                spellCheck={false}
                                className="font-mono"
                                placeholder="PMB-{YEAR}-{0000}"
                            />
                        </FormControl>
                        <FormDescription className="flex flex-wrap justify-between gap-x-4">
                            <span>{t('PengaturanNomorDokumen.number.formatHelp', { max: maxLength })}</span>
                            <span aria-hidden="true" className={length > maxLength ? 'text-destructive' : undefined}>
                                {length}/{maxLength}
                            </span>
                        </FormDescription>
                        <FormMessage />
                    </FormItem>
                )}
            />

            <fieldset className="flex flex-col gap-2" disabled={readOnly}>
                <legend className="text-sm font-medium">{t('PengaturanNomorDokumen.number.tokensLabel')}</legend>
                <p className="text-sm text-muted-foreground">{t('PengaturanNomorDokumen.number.tokensHelp')}</p>
                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    {tokens.map((token) => (
                        <button
                            key={token.token}
                            type="button"
                            onClick={() => insert(token.token)}
                            aria-label={t('PengaturanNomorDokumen.number.insert', {
                                token: token.token,
                                label: token.label,
                            })}
                            className="flex min-h-11 items-start gap-3 rounded-md border bg-background px-3 py-2 text-start transition-colors outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50"
                        >
                            <Icon name="add-01" className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                            <span className="flex min-w-0 flex-col">
                                <span className="flex flex-wrap items-baseline gap-x-2">
                                    <code dir="ltr" className="font-mono text-sm font-semibold">
                                        {token.token}
                                    </code>
                                    <span className="text-sm font-medium">{token.short}</span>
                                </span>
                                <span className="text-xs text-muted-foreground">{token.label}</span>
                            </span>
                        </button>
                    ))}
                </div>
            </fieldset>
        </div>
    );
}

NomorPendaftaran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
