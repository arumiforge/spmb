import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, SortableList, StatusBadge, type StatusTone } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { NewsForm } from './berita/NewsForm';
import { SettingsForm } from './berita/SettingsForm';
import { FormDialog } from './components/FormDialog';
import { saveOrder } from './components/reorder';
import { RowMenu } from './components/RowMenu';
import type { BeritaSingkatProps, NewsRow, NewsState } from './types';

const stateBadge: Record<NewsState, { key: string; tone: StatusTone }> = {
    shown: { key: 'Situs.badgeShown', tone: 'success' },
    hidden: { key: 'Situs.badgeHidden', tone: 'neutral' },
    scheduled: { key: 'Situs.newsBadgeScheduled', tone: 'warning' },
    expired: { key: 'Situs.newsBadgeExpired', tone: 'neutral' },
};

/**
 * Website → Berita singkat (situs.kelola): the ticker under the website menu. "Tampilan" switches it on and sets
 * how long each item shows; the items are put in order by dragging, added and edited in a dialog, switched on
 * or off and deleted from each item's menu.
 */
export default function BeritaSingkat() {
    const { settings, items, showing, editing, locales, limits, links } = usePage<BeritaSingkatProps>().props;
    const t = useT();
    const [dialog, setDialog] = useState<NewsRow | 'new' | null>(() =>
        editing === 'new' ? 'new' : (items.find((item) => item.id === editing) ?? null),
    );
    const close = () => setDialog(null);

    const addButton = (
        <Button type="button" onClick={() => setDialog('new')}>
            <Icon name="add-01" />
            {t('Situs.newsAdd')}
        </Button>
    );

    const row = (item: NewsRow, handle: ReactNode, moveButtons: ReactNode) => (
        <div id={`berita-${item.id}`} className="flex scroll-mt-24 items-start gap-2 px-3 py-3 sm:px-4">
            <div className="pt-0.5">{handle}</div>
            <div className="min-w-0 flex-1">
                <p className="font-medium break-words">{item.text}</p>
                {item.url !== '' && (
                    <p className="mt-1 flex items-center gap-1.5 text-sm break-all text-muted-foreground">
                        <Icon name="link-01" className="size-4 shrink-0" />
                        <span dir="ltr">{item.url}</span>
                    </p>
                )}
                <div className="mt-2 flex flex-wrap items-center gap-2">
                    <StatusBadge
                        group="news"
                        status={item.state}
                        label={t(stateBadge[item.state].key)}
                        tone={stateBadge[item.state].tone}
                    />
                    {item.dates && (
                        <span className="inline-flex items-center gap-1 text-sm text-muted-foreground">
                            <Icon name="calendar-03" className="size-4" />
                            {item.dates}
                        </span>
                    )}
                </div>
            </div>
            <div className="flex shrink-0 items-center gap-1">
                {moveButtons}
                <RowMenu
                    name={item.text}
                    onEdit={() => setDialog(item)}
                    toggle={{
                        label: item.active ? t('Situs.hide') : t('Situs.show'),
                        icon: item.active ? 'view-off' : 'eye',
                        url: item.links.toggle,
                        data: { aktif: item.active ? '0' : '1' },
                    }}
                    deleteUrl={item.links.delete}
                    deleteTitle={t('Situs.newsDeleteConfirm', [item.text])}
                />
            </div>
        </div>
    );

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    {items.length > 0 && t('Situs.newsCount', [items.length, showing])}
                </p>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <a href={links.site} target="_blank" rel="noopener">
                            <Icon name="eye" />
                            {t('Situs.viewSite')}
                            <span className="sr-only">{t('Situs.opensNewTab')}</span>
                        </a>
                    </Button>
                    {addButton}
                </div>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>
                        <h2>{t('Situs.newsSettingsTitle')}</h2>
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <SettingsForm settings={settings} limits={limits} action={links.settings} />
                </CardContent>
            </Card>

            {!settings.enabled && items.length > 0 && <Notice tone="info">{t('Situs.newsOffNotice')}</Notice>}

            <Card className="gap-0 py-0">
                <div className="border-b px-4 py-3">
                    <h2 className="font-semibold">{t('Situs.newsListTitle')}</h2>
                    {items.length > 1 && <p className="text-sm text-muted-foreground">{t('Situs.orderHint')}</p>}
                </div>
                {items.length === 0 ? (
                    <EmptyState
                        icon="news:rounded-bulk"
                        title={t('Situs.newsEmptyTitle')}
                        description={t('Situs.newsEmptyText')}
                        action={addButton}
                    />
                ) : (
                    <SortableList
                        items={items}
                        getId={(item) => item.id}
                        getLabel={(item) => item.text}
                        onReorder={(ids) => saveOrder(links.order, ids)}
                        label={t('Situs.newsListTitle')}
                        className="divide-y"
                    >
                        {(item, controls) => row(item, controls.handle, controls.moveButtons)}
                    </SortableList>
                )}
            </Card>

            <FormDialog
                open={dialog !== null}
                onOpenChange={(open) => !open && close()}
                title={dialog === 'new' || dialog === null ? t('Situs.newsAddTitle') : t('Situs.newsEditTitle')}
            >
                {dialog !== null && (
                    <NewsForm
                        key={dialog === 'new' ? 'new' : dialog.id}
                        values={dialog === 'new' ? null : dialog.values}
                        locales={locales}
                        limits={limits}
                        action={dialog === 'new' ? links.create : dialog.links.update}
                        onDone={close}
                    />
                )}
            </FormDialog>
        </div>
    );
}

BeritaSingkat.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
