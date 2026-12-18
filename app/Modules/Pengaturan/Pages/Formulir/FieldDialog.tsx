import { useState } from 'react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { cleanTranslations, type Locale } from './helpers';
import type { CatalogueField, Choice, FieldEntry, FieldMode, FieldType, Translations } from './types';

const LOCALES: Locale[] = ['id', 'en', 'ar'];

export interface FieldDialogProps {
    /** The field to edit; a new custom field when it has no key yet. */
    field: FieldEntry;
    /** Catalogue entry of a built-in field: its text is the placeholder and the fallback. */
    builtIn?: CatalogueField;
    customTypes: FieldType[];
    modes: FieldMode[];
    onApply: (field: FieldEntry) => void;
    onClose: () => void;
}

function TranslationInputs({
    id,
    value,
    placeholder,
    onChange,
}: {
    id: string;
    value: Translations;
    placeholder?: Translations;
    onChange: (value: Translations) => void;
}) {
    const t = useT();

    return (
        <div className="grid gap-2">
            {LOCALES.map((locale) => (
                <div key={locale} className="grid gap-1">
                    <Label htmlFor={`${id}-${locale}`} className="text-xs font-normal text-muted-foreground">
                        {t(`PengaturanFormulir.form.languages.${locale}`)}
                    </Label>
                    <Input
                        id={`${id}-${locale}`}
                        dir={locale === 'ar' ? 'rtl' : 'ltr'}
                        lang={locale}
                        value={value[locale] ?? ''}
                        placeholder={placeholder?.[locale] ?? ''}
                        maxLength={150}
                        onChange={(event) => onChange({ ...value, [locale]: event.target.value })}
                    />
                </div>
            ))}
        </div>
    );
}

/**
 * Add or edit a field: the question and its short hint in Indonesian, English and Arabic; for an own question also
 * the kind of answer and, for a choice, the answers to pick from.
 */
export function FieldDialog({ field, builtIn, customTypes, modes, onApply, onClose }: FieldDialogProps) {
    const t = useT();
    const isNew = field.key === '';
    const custom = field.custom === true;
    const [label, setLabel] = useState<Translations>(field.label ?? {});
    const [help, setHelp] = useState<Translations>(field.help ?? {});
    const [type, setType] = useState<FieldType>(field.type ?? 'text');
    const [mode, setMode] = useState<FieldMode>(field.mode);
    const [choices, setChoices] = useState<Choice[]>(
        field.choices ?? [
            { value: '1', label: { id: '' } },
            { value: '2', label: { id: '' } },
        ],
    );
    const missingLabel = custom && !label.id?.trim();
    const [checked, setChecked] = useState(false);
    const missingChoice = custom && type === 'choice' && choices.some((choice) => !choice.label.id?.trim());

    const apply = () => {
        setChecked(true);

        if (missingLabel || missingChoice) {
            return;
        }

        const next: FieldEntry = { ...field, mode, label: cleanTranslations(label), help: cleanTranslations(help) };

        if (custom) {
            next.type = type;
            next.choices =
                type === 'choice'
                    ? choices.map((choice) => ({ value: choice.value, label: cleanTranslations(choice.label) }))
                    : undefined;
        }

        onApply(next);
    };

    const setChoiceLabel = (index: number, text: string) =>
        setChoices(
            choices.map((choice, i) => (i === index ? { ...choice, label: { ...choice.label, id: text } } : choice)),
        );

    const addChoice = () => {
        const used = new Set(choices.map((choice) => choice.value));
        let value = choices.length + 1;

        while (used.has(String(value))) {
            value++;
        }

        setChoices([...choices, { value: String(value), label: { id: '' } }]);
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {t(isNew ? 'PengaturanFormulir.form.add_title' : 'PengaturanFormulir.form.edit_title')}
                    </DialogTitle>
                    {isNew && <DialogDescription>{t('PengaturanFormulir.form.add_intro')}</DialogDescription>}
                </DialogHeader>

                <form
                    id="formulir-field-dialog"
                    className="grid gap-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        apply();
                    }}
                >
                    <fieldset className="grid gap-2">
                        <legend className="mb-2 text-sm font-medium">{t('PengaturanFormulir.form.label')}</legend>
                        <TranslationInputs
                            id="field-label"
                            value={label}
                            placeholder={builtIn?.label}
                            onChange={setLabel}
                        />
                        {checked && missingLabel && (
                            <p role="alert" className="text-sm text-destructive">
                                {t('PengaturanFormulir.problems.label_required')}
                            </p>
                        )}
                    </fieldset>

                    <fieldset className="grid gap-2">
                        <legend className="mb-1 text-sm font-medium">{t('PengaturanFormulir.form.help')}</legend>
                        <p className="text-xs text-muted-foreground">{t('PengaturanFormulir.form.help_hint')}</p>
                        <TranslationInputs
                            id="field-help"
                            value={help}
                            placeholder={builtIn?.help}
                            onChange={setHelp}
                        />
                    </fieldset>

                    {custom && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="field-type">{t('PengaturanFormulir.form.type')}</Label>
                                <Select value={type} onValueChange={(value) => setType(value as FieldType)}>
                                    <SelectTrigger id="field-type" className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {customTypes.map((value) => (
                                            <SelectItem key={value} value={value}>
                                                {t(`PengaturanFormulir.types.${value}`)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="field-mode">{t('PengaturanFormulir.form.mode')}</Label>
                                <Select value={mode} onValueChange={(value) => setMode(value as FieldMode)}>
                                    <SelectTrigger id="field-mode" className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {modes.map((value) => (
                                            <SelectItem key={value} value={value}>
                                                {t(`PengaturanFormulir.modes.${value}`)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    )}

                    {custom && type === 'choice' && (
                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">{t('PengaturanFormulir.form.choices')}</legend>
                            {choices.map((choice, index) => (
                                <div key={choice.value} className="flex items-center gap-2">
                                    <Input
                                        aria-label={t('PengaturanFormulir.form.choice', { number: index + 1 })}
                                        placeholder={t('PengaturanFormulir.form.choice', { number: index + 1 })}
                                        value={choice.label.id ?? ''}
                                        maxLength={150}
                                        onChange={(event) => setChoiceLabel(index, event.target.value)}
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        disabled={choices.length <= 2}
                                        aria-label={`${t('PengaturanFormulir.form.remove_choice')} ${index + 1}`}
                                        onClick={() => setChoices(choices.filter((_, i) => i !== index))}
                                    >
                                        <Icon name="cancel-01" />
                                    </Button>
                                </div>
                            ))}
                            {checked && missingChoice && (
                                <p role="alert" className="text-sm text-destructive">
                                    {t('PengaturanFormulir.problems.choice_label').replace(':field', label.id ?? '')}
                                </p>
                            )}
                            <div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={choices.length >= 30}
                                    onClick={addChoice}
                                >
                                    <Icon name="add-01" />
                                    {t('PengaturanFormulir.form.add_choice')}
                                </Button>
                            </div>
                        </fieldset>
                    )}
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose}>
                        {t('PengaturanFormulir.form.cancel')}
                    </Button>
                    <Button type="submit" form="formulir-field-dialog">
                        {t('PengaturanFormulir.form.apply')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
