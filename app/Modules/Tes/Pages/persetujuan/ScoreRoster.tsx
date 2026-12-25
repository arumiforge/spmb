import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useIsMobile } from '@/hooks/use-mobile';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { draftsOf, openable } from './scores';
import type { ScoreComponent, ScoreRow } from './types';

const UI = 'NilaiPersetujuan.ui';

export interface ScoreRosterProps {
    components: ScoreComponent[];
    rows: ScoreRow[];
    chosen: ReadonlySet<number>;
    busy: boolean;
    onToggle: (id: number, checked: boolean) => void;
    onToggleAll: (checked: boolean) => void;
    onReopen: (row: ScoreRow) => void;
    onNote: (row: ScoreRow) => void;
}

function Value({ row, component }: { row: ScoreRow; component: ScoreComponent }) {
    const t = useT();
    const value = row.values.find((entry) => entry.component === component.id);

    return value ? (
        <span className="flex flex-col items-start gap-1">
            <span className="text-base font-medium tabular-nums">{value.value}</span>
            <StatusBadge group="score" status={value.status} />
        </span>
    ) : (
        <span className="text-sm text-muted-foreground">{t(`${UI}.empty`)}</span>
    );
}

/** The note of the staff who entered the values, and the committee's own. */
function Notes({ row }: { row: ScoreRow }) {
    const t = useT();
    const notes = [
        [t(`${UI}.entryNote`), row.entryNote],
        [t(`${UI}.committeeNote`), row.recommendation],
    ].filter(([, text]) => text);

    return notes.length === 0 ? null : (
        <dl className="flex flex-col gap-2 text-sm">
            {notes.map(([label, text]) => (
                <div key={label}>
                    <dt className="text-xs text-muted-foreground">{label}</dt>
                    <dd className="wrap-anywhere whitespace-normal">{text}</dd>
                </div>
            ))}
        </dl>
    );
}

function RowActions({
    row,
    busy,
    onReopen,
    onNote,
}: Pick<ScoreRosterProps, 'busy' | 'onReopen' | 'onNote'> & { row: ScoreRow }) {
    const t = useT();
    const size = 'h-11 md:h-9';

    return (
        <div className="flex flex-wrap gap-2">
            <Button
                type="button"
                variant="outline"
                className={size}
                disabled={busy}
                aria-label={t(`${UI}.noteFor`, { name: row.name })}
                onClick={() => onNote(row)}
            >
                <Icon name="note-edit" />
                {t(row.recommendation ? `${UI}.noteEdit` : `${UI}.noteAdd`)}
            </Button>
            {openable(row).length > 0 && (
                <Button
                    type="button"
                    variant="outline"
                    className={size}
                    disabled={busy}
                    aria-label={t(`${UI}.reopenFor`, { name: row.name })}
                    onClick={() => onReopen(row)}
                >
                    <Icon name="square-unlock-02" />
                    {t(`${UI}.reopen`)}
                </Button>
            )}
        </div>
    );
}

/** The read-only values of one session: a table from `md`, cards on phones. Only one of the two is rendered. */
export function ScoreRoster(props: ScoreRosterProps) {
    const { components, rows, chosen, busy, onToggle, onToggleAll } = props;
    const t = useT();
    const phone = useIsMobile();
    const waiting = rows.filter((row) => draftsOf(row).length > 0);
    const picked = waiting.filter((row) => chosen.has(row.id)).length;
    const allState = picked > 0 && picked === waiting.length ? true : picked > 0 ? 'indeterminate' : false;

    const selectAll = (
        <Checkbox
            className="size-5"
            checked={allState}
            onCheckedChange={(value) => onToggleAll(value === true)}
            aria-label={t(`${UI}.selectAll`)}
            disabled={busy || waiting.length === 0}
        />
    );
    const select = (row: ScoreRow) => (
        <Checkbox
            className="size-5"
            checked={chosen.has(row.id)}
            onCheckedChange={(value) => onToggle(row.id, value === true)}
            aria-label={t(`${UI}.select`, { name: row.name })}
            disabled={busy || draftsOf(row).length === 0}
        />
    );
    const facts = (row: ScoreRow) => [row.number, row.className].filter(Boolean).join(' · ');

    if (phone) {
        return (
            <div className="flex flex-col gap-3">
                <label className="flex min-h-11 items-center gap-3 text-sm">
                    {selectAll}
                    <span aria-hidden="true">{t(`${UI}.selectAll`)}</span>
                </label>
                <ul className="flex flex-col gap-3" aria-label={t(`${UI}.roster`)}>
                    {rows.map((row) => (
                        <li
                            key={row.id}
                            data-registration={row.id}
                            className={cn(
                                'flex min-w-0 flex-col gap-4 rounded-lg border p-4',
                                chosen.has(row.id) && 'border-primary/60 bg-primary/5',
                            )}
                        >
                            <div className="flex items-start gap-3">
                                <label className="-m-3 grid size-11 shrink-0 place-content-center">{select(row)}</label>
                                <div className="flex min-w-0 flex-1 flex-col items-start gap-1">
                                    <h3 className="font-medium wrap-anywhere">{row.name}</h3>
                                    <p className="text-sm text-muted-foreground">
                                        {row.seat !== null && `${t(`${UI}.seat`)} ${row.seat} · `}
                                        {facts(row)}
                                    </p>
                                    <StatusBadge group="test" status={row.attendance} />
                                </div>
                            </div>
                            <dl className="grid grid-cols-2 gap-x-3 gap-y-4 border-t pt-4 text-sm">
                                {components.map((component) => (
                                    <div key={component.id} className="min-w-0">
                                        <dt className="wrap-anywhere text-muted-foreground">{component.name}</dt>
                                        <dd>
                                            <Value row={row} component={component} />
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            <dl className="grid grid-cols-2 gap-3 rounded-md bg-muted/50 p-3 text-sm">
                                <div>
                                    <dt className="text-muted-foreground">{t(`${UI}.total`)}</dt>
                                    <dd className="text-base font-semibold tabular-nums">{row.total ?? '–'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">{t(`${UI}.weighted`)}</dt>
                                    <dd className="text-base font-semibold tabular-nums">{row.weighted ?? '–'}</dd>
                                </div>
                            </dl>
                            <Notes row={row} />
                            <RowActions row={row} {...props} />
                        </li>
                    ))}
                </ul>
            </div>
        );
    }

    return (
        <div className="overflow-x-auto rounded-md border">
            <Table aria-label={t(`${UI}.roster`)}>
                <TableHeader>
                    <TableRow>
                        <TableHead className="w-10 ps-4">{selectAll}</TableHead>
                        <TableHead className="w-12">{t(`${UI}.seat`)}</TableHead>
                        <TableHead>{t(`${UI}.person`)}</TableHead>
                        {components.map((component) => (
                            <TableHead key={component.id} className="h-auto min-w-20 py-2 whitespace-normal">
                                {component.name}
                                {component.weight !== null && (
                                    <span className="block text-xs font-normal whitespace-nowrap text-muted-foreground">
                                        {t(`${UI}.weight`, { weight: component.weight })}
                                    </span>
                                )}
                            </TableHead>
                        ))}
                        {(['total', 'weighted'] as const).map((key) => (
                            <TableHead key={key} className="h-auto min-w-24 py-2 whitespace-normal">
                                {t(`${UI}.${key}`)}
                                <span className="block text-xs font-normal text-muted-foreground">
                                    {t(`${UI}.${key}Help`)}
                                </span>
                            </TableHead>
                        ))}
                        <TableHead className="pe-4">{t(`${UI}.note`)}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => (
                        <TableRow
                            key={row.id}
                            data-registration={row.id}
                            data-state={chosen.has(row.id) ? 'selected' : undefined}
                            className="align-top [&>td]:py-3"
                        >
                            <TableCell className="ps-4 align-top">{select(row)}</TableCell>
                            <TableCell className="align-top tabular-nums">{row.seat ?? '–'}</TableCell>
                            <TableCell className="min-w-36 align-top whitespace-normal">
                                <div className="flex flex-col items-start gap-1">
                                    <span className="font-medium wrap-anywhere">{row.name}</span>
                                    <span className="text-xs text-muted-foreground">{facts(row)}</span>
                                    <StatusBadge group="test" status={row.attendance} />
                                </div>
                            </TableCell>
                            {components.map((component) => (
                                <TableCell key={component.id} className="align-top">
                                    <Value row={row} component={component} />
                                </TableCell>
                            ))}
                            <TableCell className="align-top text-base tabular-nums">{row.total ?? '–'}</TableCell>
                            <TableCell className="align-top text-base font-medium tabular-nums">
                                {row.weighted ?? '–'}
                            </TableCell>
                            <TableCell className="min-w-48 pe-4 align-top whitespace-normal">
                                <div className="flex flex-col gap-3">
                                    <Notes row={row} />
                                    <RowActions row={row} {...props} />
                                </div>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
