import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { FormDialog } from './FormDialog';
import type { Option } from './types';

export interface Decision {
    hasil: string;
    kelas: string;
    catatan: string;
}

export interface DecideDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    /** Shown above the form: how many rows are written and skipped. */
    preview?: ReactNode;
    outcomes: Array<Option & { placed: boolean }>;
    classes: Array<Option & { active: boolean }>;
    /** Offer "each child's chosen class" (several children). */
    allowOwnClass: boolean;
    initial: Decision;
    noteMax: number;
    /** Errors from the server (hasil, kelas, catatan). */
    errors: Record<string, string>;
    busy: boolean;
    disabled?: boolean;
    onSubmit: (decision: Decision) => void;
}

/**
 * Decide one result or several (overhaul stage 13): the outcome from the school's settings, the class placed in
 * (only for outcomes that need one; for one child it starts at the chosen class) and a note for the parents.
 * Checked in the browser first; the server checks again and its errors show under the fields.
 */
export function DecideDialog({
    open,
    onOpenChange,
    title,
    preview,
    outcomes,
    classes,
    allowOwnClass,
    initial,
    noteMax,
    errors,
    busy,
    disabled = false,
    onSubmit,
}: DecideDialogProps) {
    const t = useT();
    const id = useId();
    const [values, setValues] = useState<Decision>(initial);
    const [local, setLocal] = useState<Record<string, string>>({});
    const shown = { ...errors, ...local };
    const placed = outcomes.find((option) => option.value === values.hasil)?.placed === true;
    const choosable = classes.filter((option) => option.active || option.value === values.kelas);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const problems: Record<string, string> = {};
        if (!outcomes.some((option) => option.value === values.hasil)) {
            problems.hasil = t('HasilSeleksi.outcomeRequired');
        }
        if (placed && values.kelas === '') {
            problems.kelas = t('HasilSeleksi.classRequired');
        }
        if (values.catatan.trim().length > noteMax) {
            problems.catatan = t('HasilSeleksi.noteTooLong', [noteMax]);
        }
        setLocal(problems);
        if (Object.keys(problems).length === 0) {
            onSubmit({ ...values, kelas: placed ? values.kelas : '', catatan: values.catatan.trim() });
        }
    };

    return (
        <FormDialog open={open} onOpenChange={onOpenChange} title={title} description={t('HasilSeleksi.decideText')}>
            <form className="flex flex-col gap-5" onSubmit={submit} noValidate data-testid="hasil-decide-form">
                {preview}
                <fieldset className="flex flex-col gap-2">
                    <legend className="mb-2 text-sm font-medium">{t('HasilSeleksi.outcome')}</legend>
                    <RadioGroup
                        value={values.hasil}
                        onValueChange={(value) => setValues((current) => ({ ...current, hasil: value }))}
                        aria-invalid={shown.hasil ? true : undefined}
                        className="grid gap-2 sm:grid-cols-2"
                    >
                        {outcomes.map((option) => (
                            <Label
                                key={option.value}
                                htmlFor={`${id}-${option.value}`}
                                className="flex min-h-11 cursor-pointer items-center gap-3 rounded-md border px-3 py-2 font-normal has-[[data-state=checked]]:border-primary"
                            >
                                <RadioGroupItem id={`${id}-${option.value}`} value={option.value} />
                                {option.label}
                            </Label>
                        ))}
                    </RadioGroup>
                    {shown.hasil && (
                        <p role="alert" className="text-sm text-destructive">
                            {shown.hasil}
                        </p>
                    )}
                </fieldset>
                {placed && (
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={`${id}-kelas`}>{t('HasilSeleksi.placedClass')}</Label>
                        <Select
                            value={values.kelas}
                            onValueChange={(value) => setValues((current) => ({ ...current, kelas: value }))}
                        >
                            <SelectTrigger
                                id={`${id}-kelas`}
                                className="h-11 w-full sm:h-9"
                                aria-invalid={shown.kelas ? true : undefined}
                            >
                                <SelectValue placeholder={t('HasilSeleksi.classRequired')} />
                            </SelectTrigger>
                            <SelectContent>
                                {allowOwnClass && <SelectItem value="pilihan">{t('HasilSeleksi.classOwn')}</SelectItem>}
                                {choosable.map((option) => (
                                    <SelectItem key={option.value} value={option.value}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <p className="text-sm text-muted-foreground">{t('HasilSeleksi.classHelp')}</p>
                        {shown.kelas && (
                            <p role="alert" className="text-sm text-destructive">
                                {shown.kelas}
                            </p>
                        )}
                    </div>
                )}
                <div className="flex flex-col gap-2">
                    <Label htmlFor={`${id}-catatan`}>{t('HasilSeleksi.note')}</Label>
                    <Textarea
                        id={`${id}-catatan`}
                        value={values.catatan}
                        rows={3}
                        maxLength={noteMax + 50}
                        aria-invalid={shown.catatan ? true : undefined}
                        onChange={(event) => setValues((current) => ({ ...current, catatan: event.target.value }))}
                    />
                    <p className="text-sm text-muted-foreground">{t('HasilSeleksi.noteHelp', [noteMax])}</p>
                    {shown.catatan && (
                        <p role="alert" className="text-sm text-destructive">
                            {shown.catatan}
                        </p>
                    )}
                </div>
                {disabled && <Notice tone="warning">{t('HasilSeleksi.decideNothing')}</Notice>}
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={busy}>
                        {t('HasilSeleksi.cancel')}
                    </Button>
                    <Button type="submit" disabled={busy || disabled} data-testid="hasil-decide-save">
                        <Icon name={busy ? 'loading' : 'floppy-disk'} className={busy ? 'animate-spin' : undefined} />
                        {t('HasilSeleksi.save')}
                    </Button>
                </div>
            </form>
        </FormDialog>
    );
}
