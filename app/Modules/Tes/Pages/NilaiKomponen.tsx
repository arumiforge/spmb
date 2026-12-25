import { router, usePage } from '@inertiajs/react';
import { useId, useState, type ReactNode } from 'react';

import { EmptyState, PageLayout, SortableList, StatusBadge, useConfirm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { ComponentDialog } from './nilai/ComponentDialog';
import type { ComponentRow, NilaiKomponenProps } from './nilai/types';

/**
 * "Komponen Nilai" (`pengaturan.tes.nilai`, D-123, D-155): what is scored on the placement test of one academic year,
 * in the order of the columns of the score sheet.
 */
export default function NilaiKomponen() {
    const { year, years, components, limits, actions } = usePage<SharedProps & NilaiKomponenProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<ComponentRow | null>(null);
    const [open, setOpen] = useState(false);
    const [saving, setSaving] = useState(false);

    if (year === null) {
        return (
            <PageLayout>
                <EmptyState
                    icon="calendar-03"
                    title={t('NilaiKomponen.ui.noYearTitle')}
                    description={t('NilaiKomponen.ui.noYearText')}
                />
            </PageLayout>
        );
    }

    const openDialog = (component: ComponentRow | null) => {
        setEditing(component);
        setOpen(true);
    };

    const reorder = (ids: (string | number)[]) => {
        router.post(
            actions.reorder,
            { ids },
            { preserveScroll: true, onStart: () => setSaving(true), onFinish: () => setSaving(false) },
        );
    };

    const addButton = (
        <Button type="button" onClick={() => openDialog(null)}>
            <Icon name="add-01" />
            {t('NilaiKomponen.ui.add')}
        </Button>
    );

    return (
        <PageLayout>
            <div className="flex flex-col gap-4">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <YearSelect years={years} selected={year.id} />
                    {components.length > 0 ? addButton : null}
                </div>
                {components.length > 1 ? (
                    <p className="max-w-prose text-sm text-muted-foreground">{t('NilaiKomponen.ui.orderHelp')}</p>
                ) : null}

                {components.length === 0 ? (
                    <EmptyState
                        icon="note-edit"
                        title={t('NilaiKomponen.ui.emptyTitle')}
                        description={t('NilaiKomponen.ui.emptyText')}
                        action={addButton}
                    />
                ) : (
                    <SortableList
                        items={components}
                        getId={(component) => component.id}
                        getLabel={(component) => component.name}
                        onReorder={(ids) => reorder(ids)}
                        label={t('NilaiKomponen.ui.listLabel')}
                        disabled={saving}
                        className="flex flex-col gap-3"
                        itemClassName="rounded-lg border"
                    >
                        {(component, controls) => (
                            <ComponentItem
                                component={component}
                                handle={controls.handle}
                                moveButtons={controls.moveButtons}
                                onEdit={() => openDialog(component)}
                            />
                        )}
                    </SortableList>
                )}
            </div>

            <ComponentDialog
                open={open}
                onOpenChange={setOpen}
                component={editing}
                limits={limits}
                storeUrl={actions.store}
            />
        </PageLayout>
    );
}

function YearSelect({ years, selected }: { years: NilaiKomponenProps['years']; selected: number }) {
    const t = useT();
    const id = useId();
    const name = (option: NilaiKomponenProps['years'][number]) =>
        option.current ? t('NilaiKomponen.ui.yearCurrent', { name: option.name }) : option.name;

    return (
        <div className="flex w-full flex-col gap-2 sm:w-72">
            <Label htmlFor={id}>{t('NilaiKomponen.ui.year')}</Label>
            <Select
                value={String(selected)}
                onValueChange={(value) => {
                    const year = years.find((option) => String(option.id) === value);

                    if (year) router.get(year.url, {}, { preserveScroll: true });
                }}
            >
                <SelectTrigger id={id} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {years.map((option) => (
                        <SelectItem key={option.id} value={String(option.id)}>
                            {name(option)}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

function ComponentItem({
    component,
    handle,
    moveButtons,
    onEdit,
}: {
    component: ComponentRow;
    handle: ReactNode;
    moveButtons: ReactNode;
    onEdit: () => void;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const name = <span className="sr-only">{component.name}</span>;

    const toggle = () => {
        router.post(component.actions.toggle, { active: !component.active }, { preserveScroll: true });
    };

    const remove = async () => {
        const sure = await confirm({
            title: t('NilaiKomponen.ui.deleteTitle', { name: component.name }),
            description: t('NilaiKomponen.ui.deleteText'),
            confirmLabel: t('NilaiKomponen.ui.delete'),
            tone: 'destructive',
        });

        if (sure) router.delete(component.actions.destroy, { preserveScroll: true });
    };

    return (
        <article className="flex flex-col gap-4 p-4" aria-labelledby={`komponen-${component.id}`}>
            <div className="flex items-start gap-2">
                {handle}
                <div className="flex min-w-0 flex-1 flex-col gap-2">
                    <h2 id={`komponen-${component.id}`} className="text-base leading-8 font-semibold break-words">
                        {component.name}
                    </h2>
                    <div className="flex flex-wrap gap-1.5">
                        <StatusBadge
                            group="pengaturan"
                            status={component.active ? 'active' : 'inactive'}
                            tone={component.active ? 'success' : 'neutral'}
                            label={t(component.active ? 'NilaiKomponen.ui.active' : 'NilaiKomponen.ui.inactive')}
                        />
                        {component.used ? <Badge variant="outline">{t('NilaiKomponen.ui.used')}</Badge> : null}
                    </div>
                </div>
                <div className="hidden md:block">{moveButtons}</div>
            </div>

            <dl className="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:gap-x-6 lg:grid-cols-4">
                <Detail label={t('NilaiKomponen.ui.kind')}>{t(`NilaiKomponen.ui.kinds.${component.kind}`)}</Detail>
                <Detail label={t('NilaiKomponen.ui.values')}>
                    {component.kind === 'grade'
                        ? component.options.join(', ')
                        : t('NilaiKomponen.ui.range', { min: component.min, max: component.max })}
                </Detail>
                <Detail label={t('NilaiKomponen.ui.weight')}>
                    {component.weight || t('NilaiKomponen.ui.noWeight')}
                </Detail>
                <Detail label={t('NilaiKomponen.ui.code')}>{component.code}</Detail>
            </dl>

            <div className="flex flex-wrap items-center gap-2">
                <Button type="button" variant="outline" size="sm" onClick={onEdit}>
                    <Icon name="edit-02" />
                    {t('NilaiKomponen.ui.edit')} {name}
                </Button>
                <Button type="button" variant="outline" size="sm" onClick={toggle}>
                    <Icon name="toggle-on" />
                    {t(component.active ? 'NilaiKomponen.ui.deactivate' : 'NilaiKomponen.ui.activate')} {name}
                </Button>
                {component.used ? (
                    <p className="text-xs text-muted-foreground">{t('NilaiKomponen.ui.usedHelp')}</p>
                ) : (
                    <Button type="button" variant="ghost" size="sm" className="text-destructive" onClick={remove}>
                        <Icon name="delete-02" />
                        {t('NilaiKomponen.ui.delete')} {name}
                    </Button>
                )}
                <div className="ms-auto md:hidden">{moveButtons}</div>
            </div>
            {dialog}
        </article>
    );
}

function Detail({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex min-w-0 flex-col gap-0.5">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium break-words">{children}</dd>
        </div>
    );
}

NilaiKomponen.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
