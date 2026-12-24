import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import {
    EmptyState,
    InputField,
    PageLayout,
    SortableList,
    SpmbForm,
    StatusBadge,
    SwitchField,
    useSpmbForm,
} from '@/components/spmb';
import type { StatusTone } from '@/components/spmb/status';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import * as routes from '@/routes/situs-admin/berita-singkat';
import type { SharedProps } from '@/types';
import { TranslationFields } from '@modules/Pengaturan/components';
import { formatDay } from '@modules/Pengaturan/Pages/Pendaftaran/format';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';
import { RowActions, type RowAction } from '@modules/Pengaturan/Pages/Pendaftaran/RowActions';
import { translated } from '@modules/Pengaturan/Pages/Pendaftaran/types';

import { FormDialog } from './components/FormDialog';
import { OpenSiteButton } from './components/OpenSiteButton';
import { SiteSettingsCard } from './components/SiteSettingsCard';
import type { BeritaSingkatProps, NewsState, SiteNewsItemData } from './components/types';
import { useFormDialog } from './components/useFormDialog';

const NEWS_FORM = 'berita-form';

/** Rules live in SaveNewsItem on the server; its messages land on the same fields. */
const schema = z.looseObject({});

const TONES: Record<NewsState, StatusTone> = {
    showing: 'success',
    scheduled: 'info',
    past: 'neutral',
    hidden: 'warning',
};

type Editing = { row: SiteNewsItemData | null } | null;

/** "Berita singkat" (`situs.kelola`, D-103, D-264): the short messages at the top of every public page. */
export default function BeritaSingkat() {
    const { items, textMax, settings, publicUrl, locale } = usePage<SharedProps & BeritaSingkatProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<Editing>(null);
    const enabled = settings.values.enabled === true;

    const add = (
        <Button type="button" onClick={() => setEditing({ row: null })}>
            <Icon name="add-01" aria-hidden />
            {t('SitusAdmin.news.add')}
        </Button>
    );

    const period = (row: SiteNewsItemData): string | null => {
        const from = formatDay(row.startsOn, locale);
        const until = formatDay(row.endsOn, locale);

        if (from && until) {
            return t('SitusAdmin.news.period.both', [from, until]);
        }
        if (from) {
            return t('SitusAdmin.news.period.from', [from]);
        }

        return until ? t('SitusAdmin.news.period.until', [until]) : null;
    };

    const actions = (row: SiteNewsItemData): RowAction[] => [
        {
            key: 'edit',
            label: t('PengaturanPendaftaran.common.edit'),
            icon: 'edit-02',
            onSelect: () => setEditing({ row }),
        },
        {
            key: 'active',
            label: t(row.isActive ? 'SitusAdmin.hide' : 'SitusAdmin.show'),
            icon: row.isActive ? 'view-off' : 'view',
            visit: { method: 'put', url: routes.active.url(row.id), data: { active: !row.isActive } },
        },
        {
            key: 'delete',
            label: t('PengaturanPendaftaran.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('SitusAdmin.news.deleteTitle'),
                description: t('SitusAdmin.news.deleteBody', { name: row.text }),
                destructive: true,
            },
            visit: { method: 'delete', url: routes.destroy.url(row.id) },
        },
    ];

    return (
        <PageLayout>
            <div className="flex flex-col gap-6">
                <SiteSettingsCard
                    id="tampilan-berita"
                    title={t('SitusAdmin.news.settingsTitle')}
                    settings={settings}
                    action={routes.settings.url()}
                    texts={{
                        enabled: {
                            label: t('SitusAdmin.news.enabled'),
                            description: t('SitusAdmin.news.enabledHelp'),
                        },
                        interval_seconds: {
                            label: t('SitusAdmin.news.interval'),
                            description: t('SitusAdmin.news.intervalHelp'),
                        },
                    }}
                />

                <ListCard
                    id="daftar-berita"
                    title={t('SitusAdmin.news.listTitle')}
                    intro={items.length > 0 ? t('SitusAdmin.news.listIntro') : undefined}
                    icon="news"
                    action={
                        items.length > 0 && (
                            <>
                                {enabled && <OpenSiteButton href={publicUrl} label={t('SitusAdmin.openSite')} />}
                                {add}
                            </>
                        )
                    }
                >
                    {items.length === 0 ? (
                        <EmptyState
                            icon="news"
                            title={t('SitusAdmin.news.emptyTitle')}
                            description={t('SitusAdmin.news.emptyBody')}
                            action={add}
                            compact
                        />
                    ) : (
                        <div className="flex flex-col gap-4">
                            {!enabled && (
                                <p className="rounded-lg border bg-muted/50 p-3 text-sm">{t('SitusAdmin.news.off')}</p>
                            )}
                            <SortableList
                                items={items}
                                getId={(row) => row.id}
                                getLabel={(row) => row.text}
                                label={t('SitusAdmin.news.listTitle')}
                                onReorder={(ids) =>
                                    router.put(
                                        routes.reorder.url(),
                                        { ids: ids.map(Number) },
                                        { preserveScroll: true, preserveState: true },
                                    )
                                }
                                className="divide-y rounded-lg border"
                                itemClassName="bg-card first:rounded-t-lg last:rounded-b-lg"
                            >
                                {(row, { handle, moveButtons }) => (
                                    <div className="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:gap-3">
                                        <div className="hidden sm:block">{handle}</div>
                                        <div className="grid min-w-0 flex-1 gap-1 text-sm text-muted-foreground">
                                            <span className="text-base font-medium break-words text-foreground">
                                                {row.text}
                                            </span>
                                            {period(row) && <span>{period(row)}</span>}
                                            {row.url && (
                                                <span className="flex min-w-0 items-center gap-1.5">
                                                    <Icon name="link-01" className="size-4 shrink-0" aria-hidden />
                                                    <span className="min-w-0 break-all" dir="ltr">
                                                        {row.url}
                                                    </span>
                                                </span>
                                            )}
                                        </div>
                                        <div className="flex shrink-0 items-center gap-1">
                                            <StatusBadge
                                                group="news"
                                                status={row.state}
                                                label={t(`SitusAdmin.news.state.${row.state}`)}
                                                tone={TONES[row.state]}
                                                className="me-auto sm:me-2"
                                            />
                                            {moveButtons}
                                            <RowActions name={row.text} actions={actions(row)} />
                                        </div>
                                    </div>
                                )}
                            </SortableList>
                        </div>
                    )}
                </ListCard>
            </div>

            {editing && (
                <NewsForm
                    key={editing.row?.id ?? 'baru'}
                    row={editing.row}
                    textMax={textMax}
                    onClose={() => setEditing(null)}
                />
            )}
        </PageLayout>
    );
}

function NewsForm({ row, textMax, onClose }: { row: SiteNewsItemData | null; textMax: number; onClose: () => void }) {
    const t = useT();
    const dialog = useFormDialog(onClose);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            text: translated(row?.text, row?.textEn, row?.textAr),
            url: row?.url ?? '',
            starts_on: row?.startsOn ?? '',
            ends_on: row?.endsOn ?? '',
            is_active: row?.isActive ?? true,
        },
    });

    return (
        <FormDialog
            {...dialog}
            title={t(row ? 'SitusAdmin.news.editTitle' : 'SitusAdmin.news.addTitle')}
            description={t('SitusAdmin.news.formIntro')}
            formId={NEWS_FORM}
            saveLabel={t('SitusAdmin.news.save')}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={NEWS_FORM}
                form={form}
                action={row ? routes.update.url(row.id) : routes.store.url()}
                method={row ? 'put' : 'post'}
                visitOptions={{ preserveScroll: true, preserveState: true }}
                onSuccess={() => dialog.onOpenChange(false)}
                className="flex flex-col gap-5"
            >
                <TranslationFields
                    name="text"
                    label={t('SitusAdmin.news.text')}
                    description={t('SitusAdmin.news.textHelp', { max: textMax })}
                    required
                    multiline
                />
                <InputField
                    name="url"
                    label={t('SitusAdmin.news.link')}
                    description={t('SitusAdmin.linkHelp')}
                    inputMode="url"
                    autoComplete="off"
                />
                <div className="grid gap-2">
                    <div className="grid items-start gap-5 sm:grid-cols-2">
                        <InputField name="starts_on" type="date" label={t('SitusAdmin.news.startsOn')} />
                        <InputField name="ends_on" type="date" label={t('SitusAdmin.news.endsOn')} />
                    </div>
                    <p className="text-sm text-muted-foreground">{t('SitusAdmin.news.datesHelp')}</p>
                </div>
                <SwitchField name="is_active" label={t('SitusAdmin.news.active')} />
            </SpmbForm>
        </FormDialog>
    );
}

BeritaSingkat.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
