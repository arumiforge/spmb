import { useRef, type KeyboardEvent } from 'react';

import { StatusBadge } from '@/components/spmb';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { HistoryButton, type HistoryButtonHandle } from './HistoryButton';
import type { SheetCell, SheetComponent, SheetRow } from './types';

export interface ScoreCellProps {
    /** Key of the box in the sheet; Enter and a failed save find it through this. */
    box: string;
    row: SheetRow;
    component: SheetComponent;
    cell: SheetCell;
    editable: boolean;
    value: string;
    error?: string;
    onType: (value: string) => void;
    onEnter: () => void;
}

/** One value: a box or a list of choices while it may be typed, else the value with its state. Alt+R opens the history. */
export function ScoreCell({ box, row, component, cell, editable, value, error, onType, onEnter }: ScoreCellProps) {
    const t = useT();
    const history = useRef<HistoryButtonHandle>(null);
    const label = t('NilaiIsi.ui.cellFor', { component: component.name, name: row.name });
    const errorId = `salah-${box}`;

    const keys = (event: KeyboardEvent) => {
        if (event.altKey && event.key.toLowerCase() === 'r') {
            event.preventDefault();
            history.current?.open();
        } else if (event.key === 'Enter' && !event.nativeEvent.isComposing) {
            event.preventDefault();
            onEnter();
        }
    };

    const field = {
        'data-box': box,
        'aria-label': label,
        'aria-invalid': error ? true : undefined,
        'aria-describedby': error ? errorId : undefined,
        value,
        onKeyDown: keys,
    };

    return (
        <div className="flex min-w-0 flex-col gap-1">
            <div className="flex items-center gap-1">
                {editable && component.kind === 'grade' ? (
                    <select
                        {...field}
                        onChange={(event) => onType(event.target.value)}
                        className={cn(
                            'h-11 w-full min-w-20 scroll-mt-20 scroll-mb-36 rounded-md border border-input bg-background px-3 text-base shadow-xs outline-none md:h-10',
                            'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            'aria-invalid:border-destructive aria-invalid:ring-destructive/20',
                        )}
                    >
                        <option value="">{t('NilaiIsi.ui.choose')}</option>
                        {(value === '' || component.options.includes(value)
                            ? component.options
                            : [value, ...component.options]
                        ).map((option) => (
                            <option key={option} value={option}>
                                {option}
                            </option>
                        ))}
                    </select>
                ) : editable ? (
                    <Input
                        {...field}
                        onChange={(event) => onType(event.target.value)}
                        inputMode="decimal"
                        autoComplete="off"
                        enterKeyHint="next"
                        maxLength={20}
                        className="h-11 min-w-20 scroll-mt-20 scroll-mb-36 text-base tabular-nums md:h-10"
                    />
                ) : (
                    <div className="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                        <span className="sr-only">{label}: </span>
                        <span className="text-base font-medium tabular-nums">
                            {cell.value || t('NilaiIsi.ui.emptyValue')}
                        </span>
                        {cell.status !== null && cell.status !== 'draft' ? (
                            <StatusBadge group="score" status={cell.status} />
                        ) : null}
                    </div>
                )}
                {cell.history ? (
                    <HistoryButton
                        ref={history}
                        url={cell.history}
                        label={t('NilaiIsi.ui.history.for', { component: component.name, name: row.name })}
                    />
                ) : null}
            </div>
            {error ? (
                <p id={errorId} className="text-sm text-destructive">
                    {error}
                </p>
            ) : null}
        </div>
    );
}
