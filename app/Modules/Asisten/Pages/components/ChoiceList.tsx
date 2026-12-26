import { router } from '@inertiajs/react';
import { useState } from 'react';

import { SortableList, useConfirm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT, type TFunction } from '@/lib/i18n';
import * as routes from '@/routes/asisten/pilihan';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';
import { RowActions, type RowAction } from '@modules/Pengaturan/Pages/Pendaftaran/RowActions';

import type { AsistenSettingsProps, QuickChoice } from './admin-types';
import { ChoiceForm } from './ChoiceForm';

/** What the button does, in one line. */
function summary(t: TFunction, row: QuickChoice): string {
    if (row.kind === 'page') {
        return `${t('AsistenAdmin.choices.kinds.page')}: ${t(`AsistenAdmin.choices.pages.${row.page ?? ''}`)}`;
    }

    return row.kind === 'answer' ? row.answer.id : t('AsistenAdmin.choices.kinds.whatsapp');
}

/** The quick choices: add, change, delete, sort (dragging, or the up and down buttons) and back to the built-in list. */
export function ChoiceList({
    choices,
    builtIn,
    maxChoices,
    pages,
}: Pick<AsistenSettingsProps, 'choices' | 'builtIn' | 'maxChoices' | 'pages'>) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [editing, setEditing] = useState<{ row: QuickChoice | null } | null>(null);
    const full = choices.length >= maxChoices;

    const reset = async () => {
        const agreed = await confirm({
            title: t('AsistenAdmin.choices.resetTitle'),
            description: t('AsistenAdmin.choices.resetBody'),
            confirmLabel: t('AsistenAdmin.choices.reset'),
            tone: 'destructive',
        });

        if (agreed) {
            router.delete(routes.bawaan.url(), { preserveScroll: true, preserveState: true });
        }
    };

    const actions = (row: QuickChoice): RowAction[] => [
        {
            key: 'edit',
            label: t('PengaturanPendaftaran.common.edit'),
            icon: 'edit-02',
            onSelect: () => setEditing({ row }),
        },
        {
            key: 'delete',
            label: t('PengaturanPendaftaran.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('AsistenAdmin.choices.deleteTitle', { name: row.label.id }),
                description: t('AsistenAdmin.choices.deleteBody'),
                destructive: true,
            },
            visit: { method: 'delete', url: routes.hapus.url(row.id) },
        },
    ];

    return (
        <>
            <ListCard
                id="pilihan-cepat"
                icon="message-multiple-01"
                title={<h2>{t('AsistenAdmin.choices.title')}</h2>}
                intro={t('AsistenAdmin.choices.intro', [maxChoices])}
                action={
                    <>
                        {!builtIn && (
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 md:h-9"
                                onClick={() => void reset()}
                            >
                                <Icon name="refresh" aria-hidden />
                                {t('AsistenAdmin.choices.reset')}
                            </Button>
                        )}
                        <Button
                            type="button"
                            className="h-11 md:h-9"
                            disabled={full}
                            onClick={() => setEditing({ row: null })}
                        >
                            <Icon name="add-01" aria-hidden />
                            {t('AsistenAdmin.choices.add')}
                        </Button>
                    </>
                }
            >
                <div className="flex flex-col gap-3">
                    {(builtIn || full) && (
                        <p className="text-sm text-muted-foreground">
                            {full ? t('AsistenAdmin.choices.atMax', [maxChoices]) : t('AsistenAdmin.choices.builtIn')}
                        </p>
                    )}
                    <SortableList
                        items={choices}
                        getId={(row) => row.id}
                        getLabel={(row) => row.label.id}
                        label={t('AsistenAdmin.choices.list')}
                        onReorder={(ids) =>
                            router.put(routes.urutan.url(), { ids }, { preserveScroll: true, preserveState: true })
                        }
                        className="divide-y rounded-lg border"
                        itemClassName="bg-card first:rounded-t-lg last:rounded-b-lg"
                    >
                        {(row, { handle, moveButtons }) => (
                            <div className="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:gap-3">
                                <div className="hidden sm:block">{handle}</div>
                                <div className="grid min-w-0 flex-1 gap-1">
                                    <span className="font-medium break-words">{row.label.id}</span>
                                    <span className="line-clamp-2 text-sm break-words text-muted-foreground">
                                        {summary(t, row)}
                                    </span>
                                    {row.hidden && (
                                        <span className="text-sm text-muted-foreground">
                                            {t(`AsistenAdmin.choices.hiddenWhy.${row.hidden}`)}
                                        </span>
                                    )}
                                </div>
                                <div className="flex shrink-0 items-center justify-end gap-1">
                                    {row.hidden && (
                                        <Badge variant="outline" className="me-auto sm:me-2">
                                            {t('AsistenAdmin.choices.hidden')}
                                        </Badge>
                                    )}
                                    {moveButtons}
                                    <RowActions name={row.label.id} actions={actions(row)} />
                                </div>
                            </div>
                        )}
                    </SortableList>
                </div>
            </ListCard>
            {dialog}
            {editing && (
                <ChoiceForm
                    key={editing.row?.id ?? 'baru'}
                    row={editing.row}
                    pages={pages}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}
