import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { scoreTones, type ScoreCell, type ScoreComponent, type ScoreRow } from './types';

export interface ScoreTableProps {
    components: ScoreComponent[];
    rows: ScoreRow[];
    selected: ReadonlySet<number>;
    busy: boolean;
    onToggle: (id: number, checked: boolean) => void;
    onToggleAll: (checked: boolean) => void;
    onReopen: (row: ScoreRow, cell: ScoreCell, component: ScoreComponent) => void;
    onNote: (row: ScoreRow) => void;
}

/** One component's value with its status, the staff note and "Buka lagi" once approved or published. */
function Cell({
    row,
    cell,
    component,
    busy,
    onReopen,
}: {
    row: ScoreRow;
    cell: ScoreCell | undefined;
    component: ScoreComponent;
    busy: boolean;
    onReopen: ScoreTableProps['onReopen'];
}) {
    const t = useT();

    if (!cell || cell.value === null) {
        return (
            <div className="flex flex-col items-start gap-1">
                <span className="text-sm text-muted-foreground">{t('TesNilaiPersetujuan.empty')}</span>
                {cell?.status && <StatusBadge group="score" status={cell.status} tone={scoreTones[cell.status]} />}
            </div>
        );
    }

    return (
        <div className="flex flex-col items-start gap-1" data-component={component.id} data-status={cell.status}>
            <span className="font-medium tabular-nums">{cell.value}</span>
            {cell.status && <StatusBadge group="score" status={cell.status} tone={scoreTones[cell.status]} />}
            {cell.note && (
                <span className="max-w-48 text-xs break-words text-muted-foreground">
                    {t('TesNilaiPersetujuan.staffNote', [cell.note])}
                </span>
            )}
            {cell.resultId !== null && (cell.status === 'approved' || cell.status === 'published') && (
                <Button
                    type="button"
                    variant="link"
                    size="sm"
                    className="h-7 px-0"
                    disabled={busy}
                    data-testid={`nilai-buka-${cell.resultId}`}
                    aria-label={t('TesNilaiPersetujuan.reopenFor', [component.name, row.name])}
                    onClick={() => onReopen(row, cell, component)}
                >
                    <Icon name="square-unlock-02" />
                    {t('TesNilaiPersetujuan.reopen')}
                </Button>
            )}
        </div>
    );
}

function RowStatus({ row }: { row: ScoreRow }) {
    const t = useT();

    return (
        <div className="flex flex-wrap gap-1.5">
            <StatusBadge group="score" status={row.status} tone={scoreTones[row.status]} />
            {!row.complete && (
                <StatusBadge
                    group="scoreRow"
                    status="incomplete"
                    tone="neutral"
                    label={t('TesNilaiPersetujuan.incomplete')}
                />
            )}
        </div>
    );
}

function NoteButton({ row, busy, onNote }: { row: ScoreRow; busy: boolean; onNote: (row: ScoreRow) => void }) {
    const t = useT();

    return (
        <div className="flex min-w-40 flex-col items-start gap-1">
            {row.recommendation && <p className="text-sm break-words">{row.recommendation}</p>}
            <Button
                type="button"
                size="sm"
                variant="outline"
                disabled={busy}
                aria-label={t('TesNilaiPersetujuan.noteFor', [row.name])}
                onClick={() => onNote(row)}
            >
                <Icon name="note-edit" />
                {t('TesNilaiPersetujuan.note')}
            </Button>
        </div>
    );
}

/**
 * The read-only score roster: a table with a tick box per row from `md`, cards on phones. Values are changed on
 * the entry page; here staff choose rows, reopen one value or write the committee note.
 */
export function ScoreTable({
    components,
    rows,
    selected,
    busy,
    onToggle,
    onToggleAll,
    onReopen,
    onNote,
}: ScoreTableProps) {
    const t = useT();
    const chosen = rows.filter((row) => selected.has(row.id)).length;
    const all = rows.length > 0 && chosen === rows.length;
    const cellOf = (row: ScoreRow, component: ScoreComponent) =>
        row.cells.find((cell) => cell.componentId === component.id);

    return (
        <>
            <div className="hidden overflow-x-auto rounded-md border md:block">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="w-10 ps-4">
                                <Checkbox
                                    checked={all ? true : chosen > 0 ? 'indeterminate' : false}
                                    onCheckedChange={(value) => onToggleAll(value === true)}
                                    aria-label={t('TesNilaiPersetujuan.selectAll')}
                                    disabled={busy || rows.length === 0}
                                />
                            </TableHead>
                            <TableHead className="w-12">{t('TesNilaiPersetujuan.colSeat')}</TableHead>
                            <TableHead>{t('TesNilaiPersetujuan.colName')}</TableHead>
                            {components.map((component) => (
                                <TableHead key={component.id}>
                                    {component.name}
                                    {component.weight && (
                                        <span className="ms-1 text-xs font-normal text-muted-foreground">
                                            ×{component.weight}
                                        </span>
                                    )}
                                </TableHead>
                            ))}
                            <TableHead className="text-end">{t('TesNilaiPersetujuan.colTotal')}</TableHead>
                            <TableHead className="text-end">{t('TesNilaiPersetujuan.colWeighted')}</TableHead>
                            <TableHead>{t('TesNilaiPersetujuan.summaryStatus')}</TableHead>
                            <TableHead className="pe-4">{t('TesNilaiPersetujuan.colNote')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {rows.map((row) => (
                            <TableRow
                                key={row.id}
                                data-registration={row.id}
                                data-state={selected.has(row.id) ? 'selected' : undefined}
                                className="align-top"
                            >
                                <TableCell className="ps-4">
                                    <Checkbox
                                        checked={selected.has(row.id)}
                                        onCheckedChange={(value) => onToggle(row.id, value === true)}
                                        aria-label={t('TesNilaiPersetujuan.selectRow', [row.name])}
                                        disabled={busy}
                                    />
                                </TableCell>
                                <TableCell className="tabular-nums">{row.seat ?? '–'}</TableCell>
                                <TableCell>
                                    <div className="flex min-w-44 flex-col gap-1">
                                        <span className="font-medium">{row.name}</span>
                                        <span className="text-xs text-muted-foreground">
                                            {[row.number, row.className].filter(Boolean).join(' · ')}
                                        </span>
                                        <StatusBadge group="test" status={row.attendance} className="self-start" />
                                    </div>
                                </TableCell>
                                {components.map((component) => (
                                    <TableCell key={component.id}>
                                        <Cell
                                            row={row}
                                            cell={cellOf(row, component)}
                                            component={component}
                                            busy={busy}
                                            onReopen={onReopen}
                                        />
                                    </TableCell>
                                ))}
                                <TableCell className="text-end tabular-nums">{row.total ?? '–'}</TableCell>
                                <TableCell className="text-end font-medium tabular-nums">
                                    {row.weightedTotal ?? '–'}
                                </TableCell>
                                <TableCell>
                                    <RowStatus row={row} />
                                </TableCell>
                                <TableCell className="pe-4 whitespace-normal">
                                    <NoteButton row={row} busy={busy} onNote={onNote} />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>

            <ul className="flex flex-col gap-3 md:hidden" aria-label={t('TesNilaiPersetujuan.rosterTitle')}>
                {rows.map((row) => (
                    <li
                        key={row.id}
                        data-registration={row.id}
                        className={cn(
                            'flex flex-col gap-3 rounded-lg border p-4',
                            selected.has(row.id) && 'border-primary/60 bg-primary/5',
                        )}
                    >
                        <div className="flex items-start gap-3">
                            <Checkbox
                                className="mt-1 size-5"
                                checked={selected.has(row.id)}
                                onCheckedChange={(value) => onToggle(row.id, value === true)}
                                aria-label={t('TesNilaiPersetujuan.selectRow', [row.name])}
                                disabled={busy}
                            />
                            <div className="flex min-w-0 flex-1 flex-col gap-1">
                                <span className="font-medium break-words">{row.name}</span>
                                <span className="text-xs text-muted-foreground">
                                    {[
                                        row.seat !== null ? `${t('TesNilaiPersetujuan.colSeat')} ${row.seat}` : null,
                                        row.number,
                                        row.className,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                                <div className="flex flex-wrap gap-1.5">
                                    <StatusBadge group="test" status={row.attendance} />
                                    <RowStatus row={row} />
                                </div>
                            </div>
                        </div>
                        <dl className="grid grid-cols-2 gap-3 border-t pt-3 text-sm">
                            {components.map((component) => (
                                <div key={component.id} className="min-w-0">
                                    <dt className="text-xs text-muted-foreground">{component.name}</dt>
                                    <dd>
                                        <Cell
                                            row={row}
                                            cell={cellOf(row, component)}
                                            component={component}
                                            busy={busy}
                                            onReopen={onReopen}
                                        />
                                    </dd>
                                </div>
                            ))}
                            <div>
                                <dt className="text-xs text-muted-foreground">{t('TesNilaiPersetujuan.colTotal')}</dt>
                                <dd className="tabular-nums">{row.total ?? '–'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    {t('TesNilaiPersetujuan.colWeighted')}
                                </dt>
                                <dd className="font-medium tabular-nums">{row.weightedTotal ?? '–'}</dd>
                            </div>
                        </dl>
                        <NoteButton row={row} busy={busy} onNote={onNote} />
                    </li>
                ))}
            </ul>
        </>
    );
}
