import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState, type KeyboardEvent, type ReactNode } from 'react';
import { toast } from 'sonner';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { scoreTone } from './nilai/format';
import { HistoryButton, type HistoryButtonHandle } from './nilai/HistoryButton';
import {
    cellKey,
    changes,
    initialState,
    isEditable,
    nextDown,
    noteKey,
    payloadErrors,
    type SheetState,
} from './nilai/sheet';
import type { NilaiSesiProps, SheetComponent, SheetRow } from './nilai/types';

const selectClass =
    'h-9 w-full min-w-16 rounded-md border border-input bg-transparent px-2 text-base shadow-xs outline-none md:text-sm dark:bg-input/30 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20';

/** Text in place of the boxes for a participant who cannot get scores yet. */
function attendanceText(row: SheetRow, t: ReturnType<typeof useT>): string {
    return row.attendance === 'absent' ? t('TesNilai.absent') : t('TesNilai.notPresent');
}

/**
 * Isi nilai per sesi (/admin/tes/nilai/sesi/<id>): one row per seated participant, one column per active
 * component. Tab moves along the row, Enter goes down the column; "Simpan draf" (or Ctrl/Cmd+S) posts only
 * the changed boxes. Rows of participants who did not come are shut, approved or published scores are
 * read-only, and leaving with unsaved changes asks first.
 */
export default function NilaiSesi() {
    const { session, components, rows, counts, limits, links, errors } = usePage<NilaiSesiProps>().props;
    const t = useT();
    const [state, setState] = useState<SheetState>(() => initialState(rows, components));
    const [saving, setSaving] = useState(false);
    const inputs = useRef(new Map<string, HTMLInputElement | HTMLSelectElement>());
    const histories = useRef(new Map<string, HistoryButtonHandle | null>());
    const savingRef = useRef(false);

    const { payload, count } = useMemo(
        () => changes(rows, components, state, session.editable),
        [rows, components, state, session.editable],
    );
    const clientErrors = useMemo(
        () => payloadErrors(payload, components, t, limits.noteMax),
        [payload, components, t, limits.noteMax],
    );
    const dirty = count > 0;

    const serverErrors = (errors ?? {}) as Record<string, string>;
    const errorFor = (key: string): string | undefined => clientErrors[`rows.${key}`] ?? serverErrors[`rows.${key}`];

    const save = useCallback(() => {
        if (savingRef.current) return;
        if (!dirty) {
            toast.info(t('TesNilai.nothingToSave'));
            return;
        }
        if (Object.keys(clientErrors).length > 0) {
            toast.error(t('TesNilai.fixFirst', [Object.keys(clientErrors).length]));
            const first = Object.keys(clientErrors)[0]!.slice('rows.'.length);
            inputs.current.get(first)?.focus();
            return;
        }
        savingRef.current = true;
        setSaving(true);
        router.post(
            links.save,
            { rows: payload },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => {
                    const next = page.props as unknown as NilaiSesiProps;
                    setState(initialState(next.rows ?? rows, next.components ?? components));
                },
                onFinish: () => {
                    savingRef.current = false;
                    setSaving(false);
                },
            },
        );
    }, [dirty, clientErrors, payload, links.save, rows, components, t]);

    // Ctrl/Cmd+S saves the draft from anywhere on the page.
    useEffect(() => {
        const onKey = (event: globalThis.KeyboardEvent) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                save();
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [save]);

    // Unsaved changes: the browser asks on reload or close, and Inertia links ask before leaving.
    useEffect(() => {
        if (!dirty) return;
        const onUnload = (event: BeforeUnloadEvent) => {
            event.preventDefault();
            event.returnValue = '';
        };
        window.addEventListener('beforeunload', onUnload);
        const off = router.on('before', (event) => {
            if (savingRef.current || event.detail.visit.method !== 'get') return;
            if (!window.confirm(t('TesNilai.leaveConfirm'))) event.preventDefault();
        });
        return () => {
            window.removeEventListener('beforeunload', onUnload);
            off();
        };
    }, [dirty, t]);

    const setValue = (key: string, value: string) =>
        setState((current) => ({ ...current, values: { ...current.values, [key]: value } }));
    const setNote = (id: number, value: string) =>
        setState((current) => ({ ...current, notes: { ...current.notes, [String(id)]: value } }));

    const onCellKey = (event: KeyboardEvent<HTMLElement>, rowIndex: number, column: number, key: string) => {
        if (event.key === 'Enter' && !event.nativeEvent.isComposing) {
            event.preventDefault();
            const next = nextDown(rows, components, { row: rowIndex, column }, session.editable);
            if (next) inputs.current.get(next)?.focus();
        } else if (event.altKey && event.key.toLowerCase() === 'r') {
            const history = histories.current.get(key);
            if (history) {
                event.preventDefault();
                history.open();
            }
        }
    };

    const register = (key: string) => (element: HTMLInputElement | HTMLSelectElement | null) => {
        if (element) inputs.current.set(key, element);
        else inputs.current.delete(key);
    };

    const renderCell = (row: SheetRow, rowIndex: number, component: SheetComponent, column: number) => {
        const key = cellKey(row.id, component.id);
        const cell = row.cells[String(component.id)];
        const label = t('TesNilai.cellLabel', [component.name, row.name]);
        const value = state.values[key] ?? '';
        const locked = cell?.status === 'approved' || cell?.status === 'published';
        const error = isEditable(row, cell, session.editable) ? errorFor(key) : undefined;
        const errorId = `galat-${row.id}-${component.id}`;
        const history =
            cell?.resultId != null ? (
                <HistoryButton
                    ref={(handle) => {
                        histories.current.set(key, handle);
                    }}
                    url={`${links.history}/${cell.resultId}`}
                    label={t('TesNilai.historyFor', [component.name, row.name])}
                />
            ) : null;

        if (locked) {
            return (
                <div className="flex items-center gap-2">
                    <span
                        className="min-w-10 font-semibold tabular-nums"
                        aria-label={label}
                        title={t('TesNilai.lockedHint')}
                    >
                        {cell.value || '–'}
                    </span>
                    <StatusBadge group="score" status={cell.status!} tone={scoreTone(cell.status!)} />
                    {history}
                </div>
            );
        }

        const common = {
            id: `nilai-${key.replace('.', '-')}`,
            'aria-label': label,
            'aria-invalid': error ? true : undefined,
            'aria-describedby': error ? errorId : undefined,
            disabled: !session.editable,
            'data-cell': key,
            onKeyDown: (event: KeyboardEvent<HTMLElement>) => onCellKey(event, rowIndex, column, key),
        };

        return (
            <div className="flex flex-col gap-1">
                <div className="flex items-center gap-1">
                    {component.kind === 'score' ? (
                        <Input
                            {...common}
                            ref={register(key)}
                            type="text"
                            inputMode="decimal"
                            enterKeyHint="next"
                            autoComplete="off"
                            value={value}
                            placeholder={`${component.min}–${component.max}`}
                            onChange={(event) => setValue(key, event.target.value)}
                            className="w-20 text-end tabular-nums"
                        />
                    ) : (
                        <select
                            {...common}
                            ref={register(key)}
                            value={value}
                            onChange={(event) => setValue(key, event.target.value)}
                            className={selectClass}
                        >
                            <option value="">{t('TesNilai.noGrade')}</option>
                            {component.options.map((option) => (
                                <option key={option} value={option}>
                                    {option}
                                </option>
                            ))}
                            {value !== '' && !component.options.includes(value) && (
                                <option value={value}>{value}</option>
                            )}
                        </select>
                    )}
                    {history}
                </div>
                {error && (
                    <p id={errorId} className="max-w-48 text-xs text-destructive">
                        {error}
                    </p>
                )}
            </div>
        );
    };

    const back = (
        <Button variant="ghost" asChild className="w-fit">
            <a href={links.back}>
                <Icon name="arrow-left-01-round" />
                {t('TesNilai.backToList')}
            </a>
        </Button>
    );

    if (rows.length === 0) {
        return (
            <div className="flex flex-col gap-4">
                {back}
                <EmptyState
                    icon="inbox:rounded-bulk"
                    title={t('TesNilai.rosterEmptyTitle')}
                    description={t('TesNilai.rosterEmptyText')}
                />
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-4 pb-20">
            {back}

            <Card className="gap-3 py-4">
                <CardContent className="flex flex-col gap-3 px-4">
                    <p className="text-sm text-muted-foreground">
                        {[session.day, session.time, session.room].filter(Boolean).join(' · ')}
                    </p>
                    <dl className="grid grid-cols-3 gap-2 sm:max-w-md">
                        {(
                            [
                                ['seated', 'TesNilai.countSeated'],
                                ['eligible', 'TesNilai.countEligible'],
                                ['complete', 'TesNilai.countComplete'],
                            ] as const
                        ).map(([key, label]) => (
                            <div key={key} className="rounded-md border bg-muted/30 p-2 text-center">
                                <dt className="text-xs text-muted-foreground">{t(label)}</dt>
                                <dd className="text-2xl font-semibold tabular-nums">{counts[key]}</dd>
                            </div>
                        ))}
                    </dl>
                    <p className="text-sm">{t('TesNilai.sheetIntro')}</p>
                </CardContent>
            </Card>

            {!session.editable && <Notice tone="info">{t('TesNilai.sessionOtherYear')}</Notice>}
            {serverErrors.rows && <Notice tone="error">{serverErrors.rows}</Notice>}

            <div className="overflow-x-auto rounded-md border">
                <table className="w-full border-collapse text-sm">
                    <caption className="sr-only">{t('TesNilai.sheetTitle', [session.label || session.room])}</caption>
                    <thead className="bg-muted/50">
                        <tr>
                            <th scope="col" className="w-12 px-3 py-2 text-start font-medium">
                                {t('TesNilai.colSeat')}
                            </th>
                            <th
                                scope="col"
                                className="sticky start-0 z-10 min-w-40 bg-muted px-3 py-2 text-start font-medium"
                            >
                                {t('TesNilai.colParticipant')}
                            </th>
                            {components.map((component) => (
                                <th key={component.id} scope="col" className="px-3 py-2 text-start font-medium">
                                    <span className="block whitespace-nowrap">{component.name}</span>
                                    <span className="block text-xs font-normal whitespace-nowrap text-muted-foreground">
                                        {component.kind === 'score'
                                            ? t('TesNilai.cellHint', [component.min, component.max])
                                            : component.options.join(' / ')}
                                    </span>
                                </th>
                            ))}
                            <th scope="col" className="min-w-48 px-3 py-2 text-start font-medium">
                                {t('TesNilai.colNote')}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row, rowIndex) => {
                            const note = noteKey(row.id);
                            const noteError = row.canEnter ? errorFor(note) : undefined;
                            const problem = serverErrors[`rows.${row.id}`];

                            return (
                                <tr
                                    key={row.id}
                                    data-row={row.id}
                                    className={cn('border-t align-top', !row.canEnter && 'bg-muted/30')}
                                >
                                    <td className="px-3 py-2 tabular-nums">{row.seat ?? '–'}</td>
                                    <th
                                        scope="row"
                                        className={cn(
                                            'sticky start-0 z-10 px-3 py-2 text-start font-normal',
                                            row.canEnter ? 'bg-background' : 'bg-muted',
                                        )}
                                    >
                                        <span className="block font-medium">{row.name}</span>
                                        <span className="block text-xs text-muted-foreground">{row.number}</span>
                                        {problem && <span className="block text-xs text-destructive">{problem}</span>}
                                    </th>
                                    {row.canEnter ? (
                                        <>
                                            {components.map((component, column) => (
                                                <td key={component.id} className="px-3 py-2">
                                                    {renderCell(row, rowIndex, component, column)}
                                                </td>
                                            ))}
                                            <td className="px-3 py-2">
                                                <Input
                                                    id={`catatan-${row.id}`}
                                                    ref={register(note)}
                                                    value={state.notes[String(row.id)] ?? ''}
                                                    onChange={(event) => setNote(row.id, event.target.value)}
                                                    aria-label={t('TesNilai.noteLabel', [row.name])}
                                                    aria-invalid={noteError ? true : undefined}
                                                    placeholder={t('TesNilai.notePlaceholder')}
                                                    maxLength={limits.noteMax}
                                                    readOnly={row.noteLocked}
                                                    disabled={!session.editable}
                                                    title={row.noteLocked ? t('TesNilai.lockedHint') : undefined}
                                                    className="min-w-44"
                                                />
                                                {noteError && <p className="text-xs text-destructive">{noteError}</p>}
                                            </td>
                                        </>
                                    ) : (
                                        <td colSpan={components.length + 1} className="px-3 py-3">
                                            <span className="inline-flex items-center gap-2 text-muted-foreground">
                                                <Icon name="lock-key" />
                                                {attendanceText(row, t)}
                                            </span>
                                        </td>
                                    )}
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            {session.editable && (
                <div className="sticky bottom-0 z-20 -mx-4 flex flex-wrap items-center justify-between gap-3 border-t bg-background/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-md sm:border">
                    <p className="text-sm" role="status" aria-live="polite">
                        {dirty ? t('TesNilai.unsaved', [count]) : t('TesNilai.allSaved')}
                    </p>
                    <Button type="button" onClick={save} disabled={saving} className="h-11 sm:h-9">
                        <Icon name="floppy-disk" />
                        {saving ? t('TesNilai.saving') : t('TesNilai.saveDraft')}
                        <kbd className="hidden text-xs opacity-70 sm:inline">{t('TesNilai.saveShortcut')}</kbd>
                    </Button>
                </div>
            )}
        </div>
    );
}

NilaiSesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
