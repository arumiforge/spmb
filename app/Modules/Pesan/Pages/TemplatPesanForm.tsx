import { usePage } from '@inertiajs/react';
import { useMemo, useRef, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { InputField, RadioGroupField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { insertAt, renderTemplate } from './pengaturan/placeholders';
import { MANUAL, templateSchema, templateValues, type TemplateInput } from './pengaturan/template-schema';
import type { TemplatPesanFormProps } from './pengaturan/types';

/**
 * Add or edit a WhatsApp template (/admin/pengaturan/templat-pesan/tambah, …/<id>/ubah, pesan.atur): name, when
 * it is used (chosen when sending, or one automatic event), on/off, and the body with buttons that insert the
 * allowed placeholders at the cursor. The preview beside it fills the placeholders with made-up examples.
 * Placeholders outside the list are refused here and on the server (D-126 data never goes out by WhatsApp).
 */
export default function TemplatPesanForm() {
    const { code, values, events, activeByEvent, placeholders, limits, links } = usePage<TemplatPesanFormProps>().props;
    const t = useT();
    const allowed = useMemo(() => placeholders.map((item) => item.key), [placeholders]);
    const examples = useMemo(
        () => Object.fromEntries(placeholders.map((item) => [item.key, item.example])),
        [placeholders],
    );
    const form = useSpmbForm({ schema: templateSchema(t, limits, allowed), defaultValues: templateValues(values) });
    const textarea = useRef<HTMLTextAreaElement | null>(null);

    const body = form.watch('body') ?? '';
    const event = form.watch('event');
    const active = form.watch('is_active');
    const preview = renderTemplate(body.trim(), examples, allowed);
    const other = event !== MANUAL ? activeByEvent[event] : undefined;

    const insert = (key: string) => {
        const element = textarea.current;
        const current = form.getValues('body') ?? '';
        const start = element?.selectionStart ?? current.length;
        const end = element?.selectionEnd ?? current.length;
        const next = insertAt(current, start, end, `{${key}}`);

        form.setValue('body', next.value, { shouldDirty: true, shouldValidate: form.formState.isSubmitted });
        requestAnimationFrame(() => {
            if (element) {
                element.focus();
                element.setSelectionRange(next.cursor, next.cursor);
            }
        });
    };

    const eventOptions = [
        {
            value: MANUAL,
            label: t('PesanPengaturan.templates.eventNone'),
            description: t('PesanPengaturan.templates.eventNoneHelp'),
        },
        ...events.map((item) => ({
            value: item.value,
            label: item.label,
            description: t('PesanPengaturan.templates.eventHelp', [item.label.toLowerCase()]),
        })),
    ];

    return (
        <SpmbForm
            form={form}
            action={links.action}
            transform={(data: TemplateInput) => ({ ...data, event: data.event === MANUAL ? '' : data.event })}
            className="grid gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] xl:items-start"
            data-testid="templat-form"
        >
            <Card>
                <CardContent className="flex flex-col gap-5">
                    <InputField<TemplateInput>
                        name="name"
                        label={t('PesanPengaturan.templates.fieldName')}
                        description={
                            code
                                ? `${t('PesanPengaturan.templates.fieldNameHelp')} ${t('PesanPengaturan.templates.code', [code])}`
                                : t('PesanPengaturan.templates.fieldNameHelp')
                        }
                        autoComplete="off"
                        required
                    />

                    <RadioGroupField<TemplateInput>
                        name="event"
                        label={t('PesanPengaturan.templates.fieldEvent')}
                        options={eventOptions}
                    />

                    <SwitchField<TemplateInput>
                        name="is_active"
                        label={t('PesanPengaturan.templates.fieldActive')}
                        description={t('PesanPengaturan.templates.activeHelp')}
                    />
                    {other && (
                        <Notice tone={active ? 'warning' : 'info'}>
                            {t('PesanPengaturan.templates.oneActive', [other.name])}
                        </Notice>
                    )}

                    <FormField
                        control={form.control}
                        name="body"
                        render={({ field }) => (
                            <FormItem>
                                <FormLabel>
                                    <span>{t('PesanPengaturan.templates.fieldBody')}</span>
                                    <span aria-hidden="true" className="text-destructive">
                                        *
                                    </span>
                                </FormLabel>
                                <FormControl>
                                    <Textarea
                                        {...field}
                                        ref={(element) => {
                                            field.ref(element);
                                            textarea.current = element;
                                        }}
                                        value={field.value ?? ''}
                                        rows={10}
                                        aria-required
                                        className="min-h-56 font-normal"
                                    />
                                </FormControl>
                                <div className="flex flex-col gap-1 sm:flex-row sm:justify-between">
                                    <FormDescription>
                                        {t('PesanPengaturan.templates.fieldBodyHelp', [limits.body])}
                                    </FormDescription>
                                    <p
                                        className={
                                            body.trim().length > limits.body
                                                ? 'shrink-0 text-sm whitespace-nowrap text-destructive'
                                                : 'shrink-0 text-sm whitespace-nowrap text-muted-foreground'
                                        }
                                        data-testid="body-count"
                                    >
                                        {t('PesanPengaturan.templates.count', [body.trim().length, limits.body])}
                                    </p>
                                </div>
                                <FormMessage />
                            </FormItem>
                        )}
                    />

                    <fieldset className="flex flex-col gap-2">
                        <legend className="text-sm font-medium">{t('PesanPengaturan.templates.insert')}</legend>
                        <p className="text-sm text-muted-foreground">{t('PesanPengaturan.templates.insertHelp')}</p>
                        <div className="flex flex-wrap gap-2">
                            {placeholders.map((item) => (
                                <Button
                                    key={item.key}
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="h-auto min-h-11 justify-start py-1.5 text-start whitespace-normal sm:min-h-8"
                                    onClick={() => insert(item.key)}
                                    aria-label={t('PesanPengaturan.templates.insertOne', [item.label])}
                                >
                                    <Icon name="add-01" />
                                    <span className="flex flex-col">
                                        <span>{item.label}</span>
                                        <code className="text-xs text-muted-foreground">{`{${item.key}}`}</code>
                                    </span>
                                </Button>
                            ))}
                        </div>
                        <p className="flex items-start gap-2 text-sm text-muted-foreground">
                            <Icon name="security-check" className="mt-0.5 size-4" />
                            {t('PesanPengaturan.templates.privacy')}
                        </p>
                    </fieldset>

                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button asChild variant="outline" className="h-11 sm:h-9">
                            <a href={links.back}>{t('PesanPengaturan.templates.cancel')}</a>
                        </Button>
                        <SubmitButton className="h-11 sm:h-9">
                            <Icon name="floppy-disk" />
                            {t('PesanPengaturan.templates.save')}
                        </SubmitButton>
                    </div>
                </CardContent>
            </Card>

            <Card className="xl:sticky xl:top-20">
                <CardHeader>
                    <CardTitle>
                        <h2 className="flex items-center gap-2">
                            <Icon name="whatsapp" className="size-5 text-primary" />
                            {t('PesanPengaturan.templates.preview')}
                        </h2>
                    </CardTitle>
                    <p className="text-sm text-muted-foreground">{t('PesanPengaturan.templates.previewHelp')}</p>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md bg-muted/60 p-3 sm:p-4">
                        <div
                            className="max-w-full rounded-lg border bg-background px-3 py-2 text-sm leading-relaxed break-words whitespace-pre-wrap shadow-xs sm:max-w-[90%]"
                            aria-live="polite"
                            data-testid="template-preview"
                        >
                            {preview === '' ? (
                                <span className="text-muted-foreground">
                                    {t('PesanPengaturan.templates.previewEmpty')}
                                </span>
                            ) : (
                                preview
                            )}
                        </div>
                    </div>
                </CardContent>
            </Card>
        </SpmbForm>
    );
}

TemplatPesanForm.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
