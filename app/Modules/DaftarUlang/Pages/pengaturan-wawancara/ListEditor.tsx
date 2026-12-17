import { router } from '@inertiajs/react';
import { useId, useState, type FormEvent } from 'react';

import { Notice } from '@/components/admin/Notice';
import { SettingsSection } from '@/components/admin/SettingsSection';
import { SortableList } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { checkRows, editRows, newRow, rowsPayload, type EditRow, type InterviewList, type ListLimits } from './rows';

interface ListEditorProps {
    list: InterviewList;
    limits: ListLimits;
    action: string;
    /** Server errors, only when they belong to this list (flash `list`). */
    serverErrors: Record<string, string>;
}

/**
 * One interview list on Pengaturan → Wawancara: rename, add, put in order, switch on or off, remove a row no
 * interview uses yet (a row in use can only be switched off). Saved on its own with its own button.
 */
export function ListEditor({ list, limits, action, serverErrors }: ListEditorProps) {
    const t = useT();
    const id = useId();
    // Fresh rows from the server (after saving) replace what is being edited.
    const [state, setState] = useState(() => ({ source: list.rows, rows: editRows(list.rows) }));
    if (state.source !== list.rows) setState({ source: list.rows, rows: editRows(list.rows) });
    const rows = state.source === list.rows ? state.rows : editRows(list.rows);
    const setRows = (update: (current: EditRow[]) => EditRow[]) =>
        setState((current) => ({ source: current.source, rows: update(current.rows) }));

    const [local, setLocal] = useState<Record<string, string> | null>(null);
    const [busy, setBusy] = useState(false);
    const errors = local ?? serverErrors;
    const position = (key: string) => rows.findIndex((row) => row.key === key);
    const errorFor = (key: string, field: string) => errors[`rows.${position(key)}.${field}`];

    const change = (key: string, patch: Partial<EditRow>) =>
        setRows((current) => current.map((row) => (row.key === key ? { ...row, ...patch } : row)));

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const problems = checkRows(rows, list.hasAmounts, limits, t);
        if (Object.keys(problems).length > 0) {
            setLocal(problems);
            return;
        }
        setLocal(null);
        setBusy(true);
        router.post(action, { list: list.key, rows: rowsPayload(rows, list.hasAmounts) } as never, {
            preserveScroll: true,
            onFinish: () => setBusy(false),
        });
    };

    const field = (key: string, name: string) => `${id}-${key}-${name}`;

    return (
        <SettingsSection id={`daftar-${list.key}`} title={list.title} description={list.help}>
            <form onSubmit={submit} noValidate className="flex flex-col gap-4" data-list={list.key}>
                {errors.rows && <Notice tone="error">{errors.rows}</Notice>}
                {rows.length === 0 ? (
                    <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                        {t('Wawancara.settings.empty')}
                    </p>
                ) : (
                    <SortableList
                        items={rows}
                        getId={(row) => row.key}
                        getLabel={(row) => row.label || t('Wawancara.settings.label')}
                        onReorder={(_ids, ordered) => setRows(() => ordered)}
                        label={list.title}
                        className="flex flex-col gap-3"
                        disabled={busy}
                    >
                        {(row, { handle, moveButtons }) => (
                            <div
                                className={cn(
                                    'flex flex-col gap-3 rounded-md border p-3 sm:p-4',
                                    !row.active && 'bg-muted/40',
                                )}
                                data-row={row.id ?? 'baru'}
                            >
                                <div className="flex items-start gap-2">
                                    {handle && <div className="pt-7">{handle}</div>}
                                    <div
                                        className={cn(
                                            'grid min-w-0 flex-1 gap-3',
                                            list.hasAmounts &&
                                                'sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]',
                                        )}
                                    >
                                        <div className="flex min-w-0 flex-col gap-2">
                                            <Label htmlFor={field(row.key, 'label')}>
                                                {t('Wawancara.settings.label')}
                                            </Label>
                                            <Input
                                                id={field(row.key, 'label')}
                                                value={row.label}
                                                maxLength={limits.label + 10}
                                                className="h-11 sm:h-9"
                                                aria-invalid={errorFor(row.key, 'label') ? true : undefined}
                                                onChange={(event) => change(row.key, { label: event.target.value })}
                                            />
                                            {errorFor(row.key, 'label') && (
                                                <p role="alert" className="text-sm text-destructive">
                                                    {errorFor(row.key, 'label')}
                                                </p>
                                            )}
                                        </div>
                                        {list.hasAmounts &&
                                            (['min', 'max'] as const).map((bound) => (
                                                <div key={bound} className="flex min-w-0 flex-col gap-2">
                                                    <Label htmlFor={field(row.key, bound)}>
                                                        {t(`Wawancara.settings.${bound}`)}
                                                    </Label>
                                                    <Input
                                                        id={field(row.key, bound)}
                                                        value={row[bound]}
                                                        inputMode="numeric"
                                                        autoComplete="off"
                                                        className="h-11 sm:h-9"
                                                        aria-invalid={errorFor(row.key, bound) ? true : undefined}
                                                        onChange={(event) =>
                                                            change(row.key, { [bound]: event.target.value })
                                                        }
                                                    />
                                                    {errorFor(row.key, bound) && (
                                                        <p role="alert" className="text-sm text-destructive">
                                                            {errorFor(row.key, bound)}
                                                        </p>
                                                    )}
                                                </div>
                                            ))}
                                    </div>
                                </div>
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <Label
                                        htmlFor={field(row.key, 'active')}
                                        className="flex min-h-11 cursor-pointer items-center gap-3 font-normal sm:min-h-0"
                                    >
                                        <Switch
                                            id={field(row.key, 'active')}
                                            checked={row.active}
                                            onCheckedChange={(checked) => change(row.key, { active: checked })}
                                        />
                                        {row.active ? t('Wawancara.settings.active') : t('Wawancara.settings.inactive')}
                                    </Label>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="text-sm text-muted-foreground">
                                            {row.used > 0
                                                ? t('Wawancara.settings.usedCount', [row.used])
                                                : t('Wawancara.settings.unused')}
                                        </span>
                                        {moveButtons}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-11 text-destructive sm:h-8"
                                            disabled={row.used > 0}
                                            title={row.used > 0 ? t('Wawancara.settings.cannotRemove') : undefined}
                                            aria-label={t('Wawancara.settings.removeFor', [
                                                row.label || t('Wawancara.settings.label'),
                                            ])}
                                            onClick={() =>
                                                setRows((current) => current.filter((item) => item.key !== row.key))
                                            }
                                        >
                                            <Icon name="delete-02" />
                                            {t('Wawancara.settings.remove')}
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        )}
                    </SortableList>
                )}
                <div className="flex flex-col gap-2 sm:flex-row">
                    <Button
                        type="button"
                        variant="outline"
                        className="h-11 sm:h-9"
                        disabled={rows.length >= limits.rows || busy}
                        onClick={() => setRows((current) => [...current, newRow()])}
                        data-testid={`daftar-${list.key}-add`}
                    >
                        <Icon name="add-01" />
                        {t('Wawancara.settings.add')}
                    </Button>
                    <Button
                        type="submit"
                        className="h-11 sm:h-9"
                        disabled={busy}
                        data-testid={`daftar-${list.key}-save`}
                    >
                        <Icon name={busy ? 'loading' : 'floppy-disk'} className={busy ? 'animate-spin' : undefined} />
                        {t('Wawancara.settings.save', [list.title.toLowerCase()])}
                    </Button>
                </div>
            </form>
        </SettingsSection>
    );
}
