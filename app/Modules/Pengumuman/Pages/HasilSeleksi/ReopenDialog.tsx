import { useId, useState } from 'react';

import { Notice } from '@/components/admin/Notice';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/lib/i18n';

import { FieldError, ResultDialog } from './ResultDialog';
import type { ResultRow } from './types';

const UI = 'HasilSeleksi.ui';

export interface ReopenDialogProps {
    row: ResultRow;
    limits: { reasonMin: number; reasonMax: number };
    error?: string | undefined;
    busy: boolean;
    onSubmit: (reason: string) => void;
    onClose: () => void;
}

/** "Buka lagi": back to draft with a reason; families stop seeing a result that was already shown. */
export function ReopenDialog({ row, limits, error, busy, onSubmit, onClose }: ReopenDialogProps) {
    const t = useT();
    const id = useId();
    const [reason, setReason] = useState('');
    const announcement = row.result?.announcement;

    return (
        <ResultDialog
            title={t(`${UI}.reopenTitle`, { name: row.name })}
            description={t(`${UI}.reopenText`)}
            submitLabel={t(`${UI}.reopen`)}
            submitIcon="square-unlock-02"
            disabled={[...reason.trim()].length < limits.reasonMin}
            busy={busy}
            onSubmit={() => onSubmit(reason.trim())}
            onClose={onClose}
        >
            {announcement ? (
                <Notice tone={announcement.visible ? 'warning' : 'info'}>
                    {t(`${UI}.${announcement.visible ? 'reopenVisible' : 'reopenDetach'}`, {
                        title: announcement.title,
                    })}
                </Notice>
            ) : null}
            <div className="flex flex-col gap-2">
                <Label htmlFor={id}>{t(`${UI}.reason`)}</Label>
                <Textarea
                    id={id}
                    rows={3}
                    maxLength={limits.reasonMax}
                    value={reason}
                    onChange={(event) => setReason(event.target.value)}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={`${id}-help${error ? ` ${id}-error` : ''}`}
                />
                <p id={`${id}-help`} className="text-sm text-muted-foreground">
                    {t(`${UI}.reasonHelp`, { min: limits.reasonMin })}
                </p>
                <FieldError id={`${id}-error`}>{error}</FieldError>
            </div>
        </ResultDialog>
    );
}
