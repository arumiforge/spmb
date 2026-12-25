import { useEffect, useRef, useState, type ReactNode } from 'react';
import { useFieldArray, useFormContext, useWatch, type FieldValues } from 'react-hook-form';

import { SortableList } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { useT } from '@/lib/i18n';
import { RowActions, type RowAction } from '@modules/Pengaturan/Pages/Pendaftaran/RowActions';

import { movedRow, type FormRow } from './rows';

export interface RowsFieldProps<T extends FormRow> {
    /** Form field holding the rows. */
    name: string;
    /** Yes/no field of a row: shown on the website or hidden. */
    shownField: keyof T & string;
    /** Accessible name of the list. */
    label: string;
    rowLabel: (row: T) => string;
    /** Second line of a row. */
    rowNote?: (row: T) => ReactNode;
    canDelete: (row: T) => boolean;
    /** Rows whose fields are open from the start (rows just added). */
    openRows: ReadonlySet<string>;
    /** The fields of a row; `path` is its place in the form, e.g. `links.2`. */
    children: (row: T, path: string) => ReactNode;
}

/**
 * Ordered rows inside a form (home page sections, footer links): move with the arrow buttons or by dragging, show or
 * hide, change in place, delete. Nothing is saved before the form is. A row with an error opens itself.
 */
export function RowsField<T extends FormRow>({
    name,
    shownField,
    label,
    rowLabel,
    rowNote,
    canDelete,
    openRows,
    children,
}: RowsFieldProps<T>) {
    const t = useT();
    const list = useRef<HTMLDivElement>(null);
    const { control, formState, setValue } = useFormContext<FieldValues>();
    const { fields, move, remove } = useFieldArray({ control, name, keyName: 'fieldKey' });
    const rows = fields as unknown as (T & { fieldKey: string })[];
    const watched = useWatch({ control, name }) as T[] | undefined;
    const [openState, setOpenState] = useState<Record<string, boolean>>({});
    const isOpen = (uid: string) => openState[uid] ?? openRows.has(uid);

    const errors = formState.errors[name] as unknown as Record<number, object | undefined> | undefined;
    const wrong = rows.filter((_, index) => errors?.[index] !== undefined).map((row) => row.uid);
    const hasError = wrong.length > 0;

    // Opened for good, so that the row does not close under the reader's hands once the error is gone.
    if (wrong.some((uid) => !isOpen(uid))) {
        setOpenState({ ...openState, ...Object.fromEntries(wrong.map((uid) => [uid, true])) });
    }

    // The field with the error stood in a closed row while the form kit looked for it: go there now.
    useEffect(() => {
        if (hasError) {
            list.current?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
        }
    }, [hasError]);

    return (
        <div ref={list}>
            <SortableList
                items={rows}
                getId={(row) => row.uid}
                getLabel={(row) => rowLabel(watched?.find((live) => live.uid === row.uid) ?? row)}
                label={label}
                onReorder={(uids) => {
                    const moved = movedRow(
                        rows.map((row) => row.uid),
                        uids.map(String),
                    );
                    if (moved) {
                        move(moved.from, moved.to);
                    }
                }}
                className="divide-y rounded-lg border"
                itemClassName="bg-card first:rounded-t-lg last:rounded-b-lg"
            >
                {(row, { handle, moveButtons }) => {
                    const index = rows.findIndex((other) => other.uid === row.uid);
                    const live = watched?.find((other) => other.uid === row.uid) ?? row;
                    const shown = live[shownField] === true;
                    const open = isOpen(row.uid);
                    const shownPath: string = `${name}.${index}.${shownField}`;
                    const title = rowLabel(live);
                    const note = rowNote?.(live);
                    const actions: RowAction[] = [
                        {
                            key: 'edit',
                            label: t(open ? 'SitusTampilan.row.close' : 'PengaturanPendaftaran.common.edit'),
                            icon: open ? 'arrow-up-01-round' : 'edit-02',
                            onSelect: () => setOpenState((before) => ({ ...before, [row.uid]: !open })),
                        },
                        {
                            key: 'shown',
                            label: t(shown ? 'SitusAdmin.hide' : 'SitusAdmin.show'),
                            icon: shown ? 'view-off' : 'view',
                            onSelect: () => setValue(shownPath, !shown, { shouldDirty: true }),
                        },
                    ];
                    if (canDelete(live)) {
                        actions.push({
                            key: 'delete',
                            label: t('PengaturanPendaftaran.common.delete'),
                            icon: 'delete-02',
                            destructive: true,
                            onSelect: () => remove(index),
                        });
                    }

                    return (
                        <div>
                            <div className="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:gap-3">
                                <div className="hidden sm:block">{handle}</div>
                                <div className="grid min-w-0 flex-1 gap-1">
                                    <span className="font-medium break-words">{title}</span>
                                    {note && <span className="text-sm break-words text-muted-foreground">{note}</span>}
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    <Badge variant={shown ? 'secondary' : 'outline'} className="me-auto sm:me-2">
                                        {t(shown ? 'SitusAdmin.qna.badgeShown' : 'SitusAdmin.qna.badgeHidden')}
                                    </Badge>
                                    {moveButtons}
                                    <RowActions name={title} actions={actions} />
                                </div>
                            </div>
                            {open && index !== -1 && (
                                <div className="grid gap-6 border-t bg-muted/30 p-3 sm:p-4">
                                    {children(live, `${name}.${index}`)}
                                </div>
                            )}
                        </div>
                    );
                }}
            </SortableList>
        </div>
    );
}
