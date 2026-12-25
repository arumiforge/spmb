import { useState } from 'react';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge } from '@/components/spmb';
import { Checkbox } from '@/components/ui/checkbox';
import { useT } from '@/lib/i18n';

import { openable } from './scores';
import { TextDialog } from './TextDialog';
import type { ScoreComponent, ScoreRow } from './types';

const UI = 'NilaiPersetujuan.ui';

export interface ReopenDialogProps {
    row: ScoreRow;
    components: ScoreComponent[];
    limits: { reasonMin: number; textMax: number };
    error?: string;
    busy: boolean;
    onSubmit: (results: number[], reason: string) => void;
    onClose: () => void;
}

/** "Buka lagi": which approved or published values of one applicant, and why. A single value is ticked already. */
export function ReopenDialog({ row, components, limits, error, busy, onSubmit, onClose }: ReopenDialogProps) {
    const t = useT();
    const values = openable(row);
    const [chosen, setChosen] = useState<number[]>(values.length === 1 ? values.map((value) => value.id) : []);
    const [missing, setMissing] = useState(false);
    const length = { min: limits.reasonMin, max: limits.textMax };

    return (
        <TextDialog
            title={t(`${UI}.reopenTitle`, { name: row.name })}
            description={t(`${UI}.reopenText`)}
            label={t(`${UI}.reason`)}
            help={t(`${UI}.reasonHelp`, length)}
            min={limits.reasonMin}
            max={limits.textMax}
            lengthError={t(`${UI}.reasonError`, length)}
            submitLabel={t(`${UI}.reopen`)}
            submitIcon="square-unlock-02"
            error={error}
            busy={busy}
            onSubmit={(reason) => {
                setMissing(chosen.length === 0);
                if (chosen.length > 0) onSubmit(chosen, reason);
            }}
            onClose={onClose}
        >
            <fieldset className="flex min-w-0 flex-col gap-1">
                <legend className="mb-1 text-sm font-medium">{t(`${UI}.reopenChoose`)}</legend>
                {values.map((value) => (
                    <label key={value.id} className="flex min-h-11 items-center gap-3 text-sm sm:min-h-9">
                        <Checkbox
                            className="size-5"
                            checked={chosen.includes(value.id)}
                            onCheckedChange={(checked) =>
                                setChosen((ids) =>
                                    checked === true ? [...ids, value.id] : ids.filter((id) => id !== value.id),
                                )
                            }
                        />
                        <span className="min-w-0 wrap-anywhere">
                            {components.find((component) => component.id === value.component)?.name}
                            {': '}
                            <span className="font-medium tabular-nums">{value.value}</span>
                        </span>
                        <StatusBadge group="score" status={value.status} className="ms-auto" />
                    </label>
                ))}
                {missing && chosen.length === 0 && (
                    <p role="alert" className="text-sm text-destructive">
                        {t(`${UI}.reopenChooseFirst`)}
                    </p>
                )}
            </fieldset>
            {values.some((value) => value.status === 'published' && chosen.includes(value.id)) && (
                <Notice tone="warning">{t(`${UI}.reopenPublished`)}</Notice>
            )}
        </TextDialog>
    );
}
