import type { ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useT } from '@/lib/i18n';

import { ScoreCell } from './ScoreCell';
import { cellKey, isEditable, nextCell, nextNote, noteKey, type Edits } from './sheet';
import type { SheetComponent, SheetRow } from './types';

export interface ScoreRowsProps {
    rows: SheetRow[];
    components: SheetComponent[];
    edits: Edits;
    /** By box key, without the leading "rows.". */
    errors: Record<string, string>;
    noteMax: number;
    onType: (box: string, value: string) => void;
    onGoTo: (box: string | null) => void;
}

/** The boxes of one row, the same for the table and the phone cards. */
function useBoxes({ rows, components, edits, errors, noteMax, onType, onGoTo }: ScoreRowsProps) {
    const t = useT();

    const value = (index: number, column: number): ReactNode => {
        const row = rows[index]!;
        const component = components[column]!;
        const cell = row.cells[component.id] ?? { value: '', status: null, history: null };
        const box = cellKey(row.id, component.id);
        const editable = isEditable(row, cell);

        return (
            <ScoreCell
                box={box}
                row={row}
                component={component}
                cell={cell}
                editable={editable}
                value={editable ? (edits[box] ?? cell.value) : cell.value}
                error={errors[box]}
                onType={(typed) => onType(box, typed)}
                onEnter={() => onGoTo(nextCell(rows, components, { row: index, column }))}
            />
        );
    };

    const note = (index: number): ReactNode => {
        const row = rows[index]!;
        const box = noteKey(row.id);
        const error = errors[box];

        return (
            <div className="flex min-w-0 flex-col gap-1">
                {row.canEnter && !row.noteLocked ? (
                    <Input
                        data-box={box}
                        aria-label={t('NilaiIsi.ui.noteFor', { name: row.name })}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={error ? `salah-${box}` : undefined}
                        value={edits[box] ?? row.note}
                        placeholder={t('NilaiIsi.ui.notePlaceholder')}
                        maxLength={noteMax}
                        autoComplete="off"
                        className="h-11 scroll-mt-20 scroll-mb-36 text-base md:h-10"
                        onChange={(event) => onType(box, event.target.value)}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter' && !event.nativeEvent.isComposing) {
                                event.preventDefault();
                                onGoTo(nextNote(rows, index));
                            }
                        }}
                    />
                ) : (
                    <p className="text-sm break-words">
                        <span className="sr-only">{t('NilaiIsi.ui.noteFor', { name: row.name })}: </span>
                        {row.note || t('NilaiIsi.ui.emptyValue')}
                    </p>
                )}
                {error ? (
                    <p id={`salah-${box}`} className="text-sm text-destructive">
                        {error}
                    </p>
                ) : null}
            </div>
        );
    };

    return { value, note };
}

/** Name, number, why the row is shut, and a message about the whole row. */
function Person({ row, error }: { row: SheetRow; error?: string }) {
    const t = useT();

    return (
        <div className="flex min-w-0 flex-col items-start gap-1">
            <span className="font-medium break-words">{row.name}</span>
            <span className="text-xs text-muted-foreground tabular-nums">{row.number}</span>
            {row.canEnter ? null : (
                <Badge variant="outline" className="text-muted-foreground">
                    {t(row.attendance === 'absent' ? 'NilaiIsi.ui.absent' : 'NilaiIsi.ui.notPresent')}
                </Badge>
            )}
            {row.canEnter && row.noteLocked ? (
                <span className="text-xs font-normal text-muted-foreground">{t('NilaiIsi.ui.locked')}</span>
            ) : null}
            {error ? <span className="text-sm font-normal text-destructive">{error}</span> : null}
        </div>
    );
}

/** What may be filled in, under the name of a component. */
function rangeOf(component: SheetComponent, t: ReturnType<typeof useT>): string {
    return component.kind === 'grade'
        ? component.options.join(', ')
        : t('NilaiIsi.ui.range', { min: component.min, max: component.max });
}

export function ScoreTable(props: ScoreRowsProps) {
    const { rows, components, errors } = props;
    const t = useT();
    const boxes = useBoxes(props);

    return (
        <div className="overflow-hidden rounded-lg border [&>[data-slot=table-container]]:scroll-ps-56">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead scope="col" className="w-12">
                            {t('NilaiIsi.ui.seat')}
                        </TableHead>
                        <TableHead scope="col" className="sticky start-0 z-[1] w-56 min-w-56 bg-background">
                            {t('NilaiIsi.ui.participant')}
                        </TableHead>
                        {components.map((component) => (
                            <TableHead key={component.id} scope="col" className="min-w-36 py-2 whitespace-normal">
                                <span className="block break-words">{component.name}</span>
                                <span className="block text-xs font-normal break-words text-muted-foreground">
                                    {rangeOf(component, t)}
                                </span>
                            </TableHead>
                        ))}
                        <TableHead scope="col" className="min-w-52">
                            {t('NilaiIsi.ui.note')}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row, index) => (
                        <TableRow key={row.id} className="align-top">
                            <TableCell className="py-3 align-top tabular-nums">{row.seat}</TableCell>
                            <TableHead
                                scope="row"
                                className="sticky start-0 z-[1] h-auto bg-background py-3 align-top whitespace-normal"
                            >
                                <Person row={row} error={errors[row.id]} />
                            </TableHead>
                            {components.map((component, column) => (
                                <TableCell key={component.id} className="py-3 align-top whitespace-normal">
                                    {boxes.value(index, column)}
                                </TableCell>
                            ))}
                            <TableCell className="py-3 align-top whitespace-normal">{boxes.note(index)}</TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}

export function ScoreCards(props: ScoreRowsProps) {
    const { rows, components, errors } = props;
    const t = useT();
    const boxes = useBoxes(props);

    return (
        <ul className="flex flex-col gap-4">
            {rows.map((row, index) => (
                <li key={row.id} className="flex flex-col gap-4 rounded-lg border p-4">
                    <div className="flex items-start gap-3">
                        {row.seat === null ? null : (
                            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-sm font-medium tabular-nums">
                                {row.seat}
                            </span>
                        )}
                        <Person row={row} error={errors[row.id]} />
                    </div>
                    {components.map((component, column) => (
                        <div key={component.id} className="flex flex-col gap-1.5">
                            <p aria-hidden className="text-sm">
                                <span className="font-medium">{component.name}</span>{' '}
                                <span className="text-muted-foreground">({rangeOf(component, t)})</span>
                            </p>
                            {boxes.value(index, column)}
                        </div>
                    ))}
                    <div className="flex flex-col gap-1.5">
                        <p aria-hidden className="text-sm font-medium">
                            {t('NilaiIsi.ui.note')}
                        </p>
                        {boxes.note(index)}
                    </div>
                </li>
            ))}
        </ul>
    );
}
