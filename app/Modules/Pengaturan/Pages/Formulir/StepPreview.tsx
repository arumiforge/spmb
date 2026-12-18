import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { fieldHelp, fieldLabel, textIn } from './helpers';
import type { CatalogueField, Choice, FormStep, Option } from './types';

export interface StepPreviewProps {
    step: FormStep;
    catalogue: Map<string, CatalogueField>;
    classes: Option[];
    locale: string;
}

const INPUT_TYPES: Partial<Record<string, string>> = {
    number: 'number',
    digits: 'text',
    phone: 'tel',
    email: 'email',
    date: 'date',
    year: 'number',
};

function PreviewInput({ type, choices, id }: { type: string; choices: string[]; id: string }) {
    const t = useT();

    if (type === 'long_text') {
        return <Textarea id={id} rows={3} />;
    }

    if (type === 'yes_no' || (type === 'choice' && choices.length <= 3)) {
        const options =
            type === 'yes_no' ? [t('PengaturanFormulir.form.yes'), t('PengaturanFormulir.form.no')] : choices;

        return (
            <div className="flex flex-wrap gap-x-6 gap-y-2">
                {options.map((option) => (
                    <span key={option} className="inline-flex items-center gap-2 text-sm">
                        <span className="size-4 rounded-full border border-input" aria-hidden="true" />
                        {option}
                    </span>
                ))}
            </div>
        );
    }

    if (['choice', 'class', 'region', 'school'].includes(type)) {
        return (
            <div className="flex h-9 w-full items-center justify-between rounded-md border border-input px-3 text-sm text-muted-foreground">
                {t('PengaturanFormulir.form.preview_choose')}
                <Icon name="arrow-down-01-round" className="size-4" />
            </div>
        );
    }

    return <Input id={id} type={INPUT_TYPES[type] ?? 'text'} />;
}

/**
 * One step as the applicant sees it: required and optional questions in order, the optional ones marked, the
 * staff-only ones counted, hidden ones left out. Nothing can be typed (the whole preview is inert).
 */
export function StepPreview({ step, catalogue, classes, locale }: StepPreviewProps) {
    const t = useT();

    return (
        <div inert className="space-y-6" data-slot="formulir-preview">
            {step.sections.map((section) => {
                const fields = section.fields ?? [];
                const shown = fields.filter((field) => field.mode === 'required' || field.mode === 'optional');
                const staff = fields.filter((field) => field.mode === 'staff').length;

                return (
                    <section key={section.key} className="space-y-4">
                        <h3 className="border-b pb-2 text-base font-semibold">{textIn(section.label, locale)}</h3>
                        {section.kind !== 'fields' && (
                            <p className="text-sm text-muted-foreground">
                                {t(`PengaturanFormulir.form.kinds.${section.kind}`)}
                            </p>
                        )}
                        {shown.map((field) => {
                            const builtIn = catalogue.get(field.key);
                            const type = field.custom ? (field.type ?? 'text') : (builtIn?.type ?? 'text');
                            const choices: string[] =
                                type === 'class'
                                    ? classes.map((option) => option.label)
                                    : (field.custom ? (field.choices ?? []) : (builtIn?.choices ?? [])).map(
                                          (choice: Choice) => textIn(choice.label, locale),
                                      );
                            const help = fieldHelp(field, catalogue, locale);
                            const id = `preview-${step.key}-${field.key}`;
                            const dependsOn = field.visible_if
                                ? fields.find((other) => other.key === field.visible_if?.field)
                                : undefined;

                            return (
                                <div key={field.key} className="grid gap-1.5">
                                    <label htmlFor={id} className="text-sm font-medium">
                                        {fieldLabel(field, catalogue, locale)}
                                        {field.mode === 'optional' && (
                                            <span className="ms-1 font-normal text-muted-foreground">
                                                {t('PengaturanFormulir.form.preview_optional')}
                                            </span>
                                        )}
                                    </label>
                                    <PreviewInput type={type} choices={choices} id={id} />
                                    {help !== '' && <p className="text-xs text-muted-foreground">{help}</p>}
                                    {dependsOn && (
                                        <p className="text-xs text-muted-foreground">
                                            {t('PengaturanFormulir.form.shown_if', {
                                                field: fieldLabel(dependsOn, catalogue, locale),
                                            })}
                                        </p>
                                    )}
                                </div>
                            );
                        })}
                        {staff > 0 && (
                            <p className="text-xs text-muted-foreground">
                                {t('PengaturanFormulir.form.preview_staff', { count: staff })}
                            </p>
                        )}
                    </section>
                );
            })}
        </div>
    );
}
