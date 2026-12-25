import { useId, useState } from 'react';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useT } from '@/lib/i18n';

import { FieldError, ResultDialog } from './ResultDialog';
import type { OutcomeRow, PengaturanHasilProps } from './types';

const UI = 'HasilSeleksi.settings.ui';

export interface OutcomeForm {
    label: Record<string, string>;
    code: string;
    is_placed: boolean;
}

export interface OutcomeDialogProps {
    /** The outcome being changed; null adds a new one. */
    outcome: OutcomeRow | null;
    locales: string[];
    limits: PengaturanHasilProps['limits'];
    errors: Record<string, string>;
    busy: boolean;
    onSubmit: (form: OutcomeForm) => void;
    onClose: () => void;
}

/** Name per language, code, and whether the outcome places somebody in a class (both fixed once used). */
export function OutcomeDialog({ outcome, locales, limits, errors, busy, onSubmit, onClose }: OutcomeDialogProps) {
    const t = useT();
    const id = useId();
    const used = (outcome?.used ?? 0) > 0;
    const [label, setLabel] = useState<Record<string, string>>(outcome?.label ?? {});
    const [code, setCode] = useState(outcome?.code ?? '');
    const [placed, setPlaced] = useState(outcome?.placed ?? false);

    return (
        <ResultDialog
            title={t(`${UI}.${outcome ? 'editTitle' : 'addTitle'}`)}
            description={t(`${UI}.dialogText`)}
            submitLabel={t(`${UI}.save`)}
            submitIcon="floppy-disk"
            busy={busy}
            onSubmit={() => onSubmit({ label, code: code.trim(), is_placed: placed })}
            onClose={onClose}
        >
            {locales.map((locale) => {
                const error = errors[`label.${locale}`];

                return (
                    <div key={locale} className="flex flex-col gap-2">
                        <Label htmlFor={`${id}-${locale}`}>
                            {t(`${UI}.label`, { language: t(`${UI}.languages.${locale}`) })}
                        </Label>
                        <Input
                            id={`${id}-${locale}`}
                            dir={locale === 'ar' ? 'rtl' : undefined}
                            lang={locale}
                            maxLength={limits.label}
                            value={label[locale] ?? ''}
                            onChange={(event) => setLabel({ ...label, [locale]: event.target.value })}
                            aria-invalid={error ? true : undefined}
                            aria-describedby={error ? `${id}-${locale}-error` : undefined}
                        />
                        <FieldError id={`${id}-${locale}-error`}>{error}</FieldError>
                    </div>
                );
            })}

            <div className="flex flex-col gap-2">
                <Label htmlFor={`${id}-code`}>{t(`${UI}.code`)}</Label>
                <Input
                    id={`${id}-code`}
                    maxLength={limits.code}
                    value={code}
                    disabled={used}
                    autoCapitalize="none"
                    spellCheck={false}
                    onChange={(event) => setCode(event.target.value)}
                    aria-invalid={errors.code ? true : undefined}
                    aria-describedby={`${id}-code-help${errors.code ? ` ${id}-code-error` : ''}`}
                />
                <p id={`${id}-code-help`} className="text-sm text-muted-foreground">
                    {t(`${UI}.${used ? 'codeFixed' : 'codeHelp'}`)}
                </p>
                <FieldError id={`${id}-code-error`}>{errors.code}</FieldError>
            </div>

            <div className="flex items-start gap-3">
                <Switch
                    id={`${id}-placed`}
                    checked={placed}
                    disabled={used}
                    onCheckedChange={setPlaced}
                    aria-invalid={errors.is_placed ? true : undefined}
                    aria-describedby={`${id}-placed-help${errors.is_placed ? ` ${id}-placed-error` : ''}`}
                />
                <div className="flex min-w-0 flex-col gap-1">
                    <Label htmlFor={`${id}-placed`}>{t(`${UI}.placed`)}</Label>
                    <p id={`${id}-placed-help`} className="text-sm text-muted-foreground">
                        {t(`${UI}.${used ? 'placedFixed' : 'placedHelp'}`)}
                    </p>
                    <FieldError id={`${id}-placed-error`}>{errors.is_placed}</FieldError>
                </div>
            </div>
        </ResultDialog>
    );
}
