import { useId, useState } from 'react';

import { Notice } from '@/components/admin/Notice';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/lib/i18n';

import { FieldError, ResultDialog } from './ResultDialog';
import type { ResultCounts, ResultOptions, ResultRow } from './types';

const UI = 'HasilSeleksi.ui';
/** "Each applicant's own class": the server then takes the class of the registration. */
const OWN = 'own';

export interface Decision {
    outcome_id: number | null;
    class_type_id: number | null;
    note: string;
}

export interface DecideDialogProps {
    /** One applicant, with what is decided already; null for several. */
    row: ResultRow | null;
    counts: ResultCounts;
    options: ResultOptions;
    noteMax: number;
    errors: Record<string, string>;
    busy: boolean;
    onSubmit: (decision: Decision) => void;
    onClose: () => void;
}

/** Outcome, class (only for outcomes that place somebody in a class) and a note parents read; saved as a draft. */
export function DecideDialog({ row, counts, options, noteMax, errors, busy, onSubmit, onClose }: DecideDialogProps) {
    const t = useT();
    const id = useId();
    const result = row?.result ?? null;
    const outcomes = options.outcomes.filter((outcome) => outcome.active || outcome.id === result?.outcomeId);
    const classes = options.classes.filter((choice) => choice.active || choice.value === String(result?.classId));
    const [outcome, setOutcome] = useState(result ? String(result.outcomeId) : '');
    const [placedClass, setPlacedClass] = useState(result?.classId ? String(result.classId) : OWN);
    const [note, setNote] = useState(result?.note ?? '');
    const placed = outcomes.find((choice) => String(choice.id) === outcome)?.placed ?? false;
    const locked = counts.approved + counts.published;
    const none = locked === counts.total;

    const submit = () =>
        onSubmit({
            outcome_id: outcome === '' ? null : Number(outcome),
            class_type_id: placed && placedClass !== OWN ? Number(placedClass) : null,
            note: note.trim(),
        });

    return (
        <ResultDialog
            title={
                row
                    ? t(`${UI}.decideTitle`, { name: row.name })
                    : t(`${UI}.decideTitleBulk`, { count: counts.total - locked })
            }
            description={t(`${UI}.decideText`)}
            submitLabel={t(`${UI}.saveDraft`)}
            submitIcon="floppy-disk"
            disabled={none}
            busy={busy}
            onSubmit={submit}
            onClose={onClose}
        >
            {none ? <Notice tone="warning">{t(`${UI}.decideNothing`)}</Notice> : null}
            {!none && locked > 0 ? <Notice>{t(`${UI}.previewLocked`, { count: locked })}</Notice> : null}
            {row?.suggestion ? (
                <Notice>
                    {t(`${UI}.suggestion`, { outcome: row.suggestion.label })}
                    {row.suggestion.reason ? ` (${row.suggestion.reason})` : ''}
                </Notice>
            ) : null}

            <div className="flex flex-col gap-2">
                <Label htmlFor={`${id}-outcome`}>{t(`${UI}.outcome`)}</Label>
                <Select value={outcome} onValueChange={setOutcome}>
                    <SelectTrigger
                        id={`${id}-outcome`}
                        className="w-full"
                        aria-invalid={errors.outcome_id ? true : undefined}
                        aria-describedby={errors.outcome_id ? `${id}-outcome-error` : undefined}
                    >
                        <SelectValue placeholder={t(`${UI}.chooseOutcome`)} />
                    </SelectTrigger>
                    <SelectContent>
                        {outcomes.map((choice) => (
                            <SelectItem key={choice.id} value={String(choice.id)}>
                                {choice.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <FieldError id={`${id}-outcome-error`}>{errors.outcome_id}</FieldError>
            </div>

            {placed ? (
                <div className="flex flex-col gap-2">
                    <Label htmlFor={`${id}-class`}>{t(`${UI}.placedClass`)}</Label>
                    <Select value={placedClass} onValueChange={setPlacedClass}>
                        <SelectTrigger
                            id={`${id}-class`}
                            className="w-full"
                            aria-invalid={errors.class_type_id ? true : undefined}
                            aria-describedby={errors.class_type_id ? `${id}-class-error` : undefined}
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={OWN}>
                                {row ? `${t(`${UI}.colClass`)}: ${row.className}` : t(`${UI}.classOwn`)}
                            </SelectItem>
                            {classes.map((choice) => (
                                <SelectItem key={choice.value} value={choice.value}>
                                    {choice.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <FieldError id={`${id}-class-error`}>{errors.class_type_id}</FieldError>
                </div>
            ) : null}

            <div className="flex flex-col gap-2">
                <Label htmlFor={`${id}-note`}>{t(`${UI}.note`)}</Label>
                <Textarea
                    id={`${id}-note`}
                    rows={3}
                    maxLength={noteMax}
                    value={note}
                    onChange={(event) => setNote(event.target.value)}
                    aria-invalid={errors.note ? true : undefined}
                    aria-describedby={`${id}-note-help${errors.note ? ` ${id}-note-error` : ''}`}
                />
                <p id={`${id}-note-help`} className="text-sm text-muted-foreground">
                    {t(`${UI}.noteHelp`, { max: noteMax })}
                </p>
                <FieldError id={`${id}-note-error`}>{errors.note}</FieldError>
            </div>
        </ResultDialog>
    );
}
