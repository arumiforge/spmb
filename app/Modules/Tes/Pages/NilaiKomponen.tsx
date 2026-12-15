import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { EmptyState, SortableList, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { ActiveBadge } from './jadwal/ActiveBadge';
import { FormDialog } from './jadwal/FormDialog';
import { ComponentForm } from './nilai/ComponentForm';
import type { ComponentRow, NilaiKomponenProps } from './nilai/types';

/** "0 sampai 100 · bobot 2" or "A / B / C". */
function ruleText(row: ComponentRow, t: ReturnType<typeof useT>): string {
    if (row.kind === 'grade') return row.options.join(' / ');
    const range = t('TesNilai.cellHint', [row.min, row.max]);
    return row.weight === '' ? range : `${range} · ${t('TesNilai.weightShort', [row.weight])}`;
}

function RowMenu({ row, yearId, onEdit }: { row: ComponentRow; yearId: number; onEdit: () => void }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const remove = async () => {
        if (!row.links.delete) return;
        const ok = await confirm({
            title: t('TesNilai.componentDeleteConfirm', [row.name]),
            description: t('TesNilai.componentDeleteText'),
            confirmLabel: t('TesNilai.delete'),
            cancelLabel: t('TesNilai.cancel'),
            tone: 'destructive',
        });
        if (ok) router.post(row.links.delete, { tahun: yearId }, { preserveScroll: true });
    };

    return (
        <>
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger asChild>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        aria-label={t('TesNilai.actionsFor', [row.name])}
                    >
                        <Icon name="more-horizontal" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="min-w-44">
                    <DropdownMenuItem onSelect={onEdit}>
                        <Icon name="edit-02" />
                        {t('TesNilai.edit')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        onSelect={() =>
                            router.post(row.links.toggle, { aktif: row.active ? '0' : '1' }, { preserveScroll: true })
                        }
                    >
                        <Icon name={row.active ? 'toggle-on' : 'checkmark-circle-02'} />
                        {row.active ? t('TesNilai.componentTurnOff') : t('TesNilai.componentTurnOn')}
                    </DropdownMenuItem>
                    {row.links.delete && (
                        <>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem variant="destructive" onSelect={() => void remove()}>
                                <Icon name="delete-02" />
                                {t('TesNilai.delete')}
                            </DropdownMenuItem>
                        </>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
            {dialog}
        </>
    );
}

/**
 * Pengaturan → Komponen Nilai (/admin/pengaturan/nilai): the parts of the test score for one academic year,
 * in the order of the columns on the score sheet. Drag (or the arrow buttons) to reorder; add and edit in a
 * dialog; a component with scores can only be switched off, not deleted.
 */
export default function NilaiKomponen() {
    const { year, years, components, limits, links } = usePage<NilaiKomponenProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<ComponentRow | 'new' | null>(null);
    const close = () => setEditing(null);

    const reorder = (ids: Array<string | number>) =>
        router.post(
            links.order,
            { tahun: year.id, ids: ids.map(String) },
            { preserveScroll: true, preserveState: true },
        );

    const changeYear = (value: string) => router.get(links.index, { tahun: value }, { preserveScroll: true });

    return (
        <div className="flex flex-col gap-4">
            <p className="max-w-3xl text-sm text-muted-foreground">{t('TesNilai.componentsIntro')}</p>

            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                {years.length > 1 ? (
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="tahun-ajaran">{t('TesNilai.yearLabel')}</Label>
                        <Select value={String(year.id)} onValueChange={changeYear}>
                            <SelectTrigger id="tahun-ajaran" className="h-11 w-full sm:h-9 sm:w-64">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {years.map((option) => (
                                    <SelectItem key={option.value} value={String(option.value)}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                ) : (
                    <p className="text-sm">
                        {t('TesNilai.yearLabel')}: <span className="font-medium">{year.code}</span>
                    </p>
                )}
                <Button type="button" className="h-11 sm:h-9" onClick={() => setEditing('new')}>
                    <Icon name="add-01" />
                    {t('TesNilai.componentAdd')}
                </Button>
            </div>

            <Card className="gap-0 py-0">
                {components.length === 0 ? (
                    <EmptyState
                        icon="task-done-02:rounded-bulk"
                        title={t('TesNilai.componentEmptyTitle')}
                        description={t('TesNilai.componentEmptyText')}
                        action={
                            <Button type="button" onClick={() => setEditing('new')}>
                                <Icon name="add-01" />
                                {t('TesNilai.componentAdd')}
                            </Button>
                        }
                    />
                ) : (
                    <>
                        <p className="border-b px-4 py-3 text-sm text-muted-foreground">{t('TesNilai.orderHint')}</p>
                        <SortableList
                            items={components}
                            getId={(row) => row.id}
                            getLabel={(row) => row.name}
                            onReorder={(ids) => reorder(ids)}
                            label={t('TesNilai.componentsTitle')}
                            className="divide-y"
                        >
                            {(row, controls) => (
                                <div className="flex items-start gap-2 px-3 py-3 sm:px-4" data-component={row.code}>
                                    <div className="pt-0.5">{controls.handle}</div>
                                    <div className="min-w-0 flex-1">
                                        <p className="font-medium break-words">{row.name}</p>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            <span className="font-mono">{row.code}</span> ·{' '}
                                            {t(`TesNilai.kind.${row.kind}`)} · {ruleText(row, t)}
                                        </p>
                                        <div className="mt-2 flex flex-wrap items-center gap-2">
                                            <ActiveBadge
                                                active={row.active}
                                                on={t('TesNilai.active')}
                                                off={t('TesNilai.inactive')}
                                            />
                                        </div>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-1">
                                        {controls.moveButtons}
                                        <RowMenu row={row} yearId={year.id} onEdit={() => setEditing(row)} />
                                    </div>
                                </div>
                            )}
                        </SortableList>
                    </>
                )}
            </Card>

            <FormDialog
                open={editing !== null}
                onOpenChange={(open) => !open && close()}
                title={
                    editing === null || editing === 'new'
                        ? t('TesNilai.componentAddTitle')
                        : t('TesNilai.componentEditTitle', [editing.name])
                }
            >
                {editing !== null && (
                    <ComponentForm
                        key={editing === 'new' ? 'new' : editing.id}
                        row={editing === 'new' ? null : editing}
                        rows={components}
                        limits={limits}
                        yearId={year.id}
                        action={editing === 'new' ? links.create : editing.links.update}
                        onDone={close}
                    />
                )}
            </FormDialog>
        </div>
    );
}

NilaiKomponen.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
