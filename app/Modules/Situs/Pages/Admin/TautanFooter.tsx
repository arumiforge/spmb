import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, SortableList, StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { FormDialog } from './components/FormDialog';
import { saveOrder } from './components/reorder';
import { RowMenu } from './components/RowMenu';
import { LinkForm } from './tautan/LinkForm';
import type { FooterLinkRow, TautanFooterProps } from './types';

/**
 * Website → Tautan bawah website (situs.kelola): the "Tautan" column at the bottom of every public page. Links
 * are put in order by dragging, added and edited in a dialog, shown, hidden or deleted from each link's menu;
 * "Kembalikan ke bawaan" brings back the default list.
 */
export default function TautanFooter() {
    const { items, custom, full, max, editing, locales, limits, links } = usePage<TautanFooterProps>().props;
    const t = useT();
    const { confirm, dialog: confirmDialog } = useConfirm();
    const [dialog, setDialog] = useState<FooterLinkRow | 'new' | null>(() =>
        editing === 'new' ? (full ? null : 'new') : (items.find((item) => item.id === editing) ?? null),
    );
    const close = () => setDialog(null);

    const reset = async () => {
        const ok = await confirm({
            title: t('Situs.linksResetConfirm'),
            confirmLabel: t('Situs.linksResetButton'),
            cancelLabel: t('App.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(links.reset, {}, { preserveScroll: true });
        }
    };

    const addButton = (
        <Button type="button" onClick={() => setDialog('new')} disabled={full}>
            <Icon name="add-01" />
            {t('Situs.linksAdd')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center justify-end gap-2">
                {custom && (
                    <Button type="button" variant="outline" onClick={() => void reset()}>
                        <Icon name="refresh" />
                        {t('Situs.linksResetButton')}
                    </Button>
                )}
                {addButton}
            </div>

            {!custom && <Notice tone="info">{t('Situs.linksDefaultNote')}</Notice>}
            {full && <Notice tone="info">{t('Situs.linksFull', [max])}</Notice>}

            <Card className="gap-0 py-0">
                <div className="border-b px-4 py-3">
                    <h2 className="font-semibold">{t('Situs.linksAdminTitle')}</h2>
                    {items.length > 1 && <p className="text-sm text-muted-foreground">{t('Situs.orderHint')}</p>}
                </div>
                {items.length === 0 ? (
                    <EmptyState
                        icon="link-01"
                        title={t('Situs.linksEmptyTitle')}
                        description={t('Situs.linksEmptyText')}
                        action={addButton}
                    />
                ) : (
                    <SortableList
                        items={items}
                        getId={(item) => item.id}
                        getLabel={(item) => item.label}
                        onReorder={(ids) => saveOrder(links.order, ids)}
                        label={t('Situs.linksAdminTitle')}
                        className="divide-y"
                    >
                        {(item, controls) => (
                            <div className="flex items-start gap-2 px-3 py-3 sm:px-4">
                                <div className="pt-0.5">{controls.handle}</div>
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium break-words">{item.label}</p>
                                    <p className="mt-1 text-sm break-all text-muted-foreground" dir="ltr">
                                        {item.url}
                                    </p>
                                    <div className="mt-2 flex flex-wrap items-center gap-2">
                                        {item.active ? (
                                            item.available ? (
                                                <StatusBadge
                                                    group="link"
                                                    status="shown"
                                                    label={t('Situs.badgeShown')}
                                                    tone="success"
                                                />
                                            ) : (
                                                <>
                                                    <StatusBadge
                                                        group="link"
                                                        status="unavailable"
                                                        label={t('Situs.linkBadgeUnavailable')}
                                                        tone="warning"
                                                    />
                                                    <span className="text-sm text-muted-foreground">
                                                        {t('Situs.linkUnavailableHelp')}
                                                    </span>
                                                </>
                                            )
                                        ) : (
                                            <StatusBadge
                                                group="link"
                                                status="hidden"
                                                label={t('Situs.badgeHidden')}
                                                tone="neutral"
                                            />
                                        )}
                                    </div>
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    {controls.moveButtons}
                                    <RowMenu
                                        name={item.label}
                                        onEdit={() => setDialog(item)}
                                        toggle={{
                                            label: item.active ? t('Situs.hide') : t('Situs.show'),
                                            icon: item.active ? 'view-off' : 'eye',
                                            url: item.links.publish,
                                            data: { tampil: item.active ? '0' : '1' },
                                        }}
                                        deleteUrl={item.links.delete}
                                        deleteTitle={t('Situs.linkDeleteConfirm', [item.label])}
                                    />
                                </div>
                            </div>
                        )}
                    </SortableList>
                )}
            </Card>

            <FormDialog
                open={dialog !== null}
                onOpenChange={(open) => !open && close()}
                title={dialog === 'new' || dialog === null ? t('Situs.linkAddTitle') : t('Situs.linkEditTitle')}
            >
                {dialog !== null && (
                    <LinkForm
                        key={dialog === 'new' ? 'new' : dialog.id}
                        values={dialog === 'new' ? null : dialog.values}
                        locales={locales}
                        limits={limits}
                        action={dialog === 'new' ? links.create : dialog.links.update}
                        onDone={close}
                    />
                )}
            </FormDialog>
            {confirmDialog}
        </div>
    );
}

TautanFooter.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
