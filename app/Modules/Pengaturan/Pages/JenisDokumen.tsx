import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { EmptyState, formatBytes, PageLayout, SortableList, StatusBadge, useConfirm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { DocumentTypeDialog } from './NomorDokumen/DocumentTypeDialog';
import { TemplateControls } from './NomorDokumen/TemplateControls';
import type { DocumentOptions, DocumentTypeRow, JenisDokumenProps } from './NomorDokumen/types';

/**
 * "Jenis berkas" (`pengaturan.jenis-dokumen`, D-224): the documents requested from applicants, in order, each with
 * how and when it is collected and an optional example file. Rows become cards on a phone.
 */
export default function JenisDokumen() {
    const { types, options, urls } = usePage<SharedProps & JenisDokumenProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<DocumentTypeRow | null>(null);
    const [open, setOpen] = useState(false);
    const [saving, setSaving] = useState(false);

    const openDialog = (type: DocumentTypeRow | null) => {
        setEditing(type);
        setOpen(true);
    };

    const reorder = (ids: (string | number)[]) => {
        router.put(
            urls.reorder,
            { ids },
            { preserveScroll: true, onStart: () => setSaving(true), onFinish: () => setSaving(false) },
        );
    };

    const addButton = (
        <Button type="button" onClick={() => openDialog(null)}>
            <Icon name="add-01" />
            {t('PengaturanNomorDokumen.documents.add')}
        </Button>
    );

    return (
        <PageLayout>
            <div className="flex flex-col gap-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="max-w-prose text-sm text-muted-foreground">
                        {types.length > 1 ? t('PengaturanNomorDokumen.documents.reorderHelp') : null}
                    </p>
                    {types.length > 0 ? addButton : null}
                </div>

                {types.length === 0 ? (
                    <EmptyState
                        icon="inbox"
                        title={t('PengaturanNomorDokumen.documents.emptyTitle')}
                        description={t('PengaturanNomorDokumen.documents.emptyBody')}
                        action={addButton}
                    />
                ) : (
                    <SortableList
                        items={types}
                        getId={(type) => type.id}
                        getLabel={(type) => type.name}
                        onReorder={(ids) => reorder(ids)}
                        label={t('PengaturanNomorDokumen.documents.listLabel')}
                        disabled={saving}
                        className="flex flex-col gap-3"
                        itemClassName="rounded-lg border"
                    >
                        {(type, controls) => (
                            <DocumentTypeItem
                                type={type}
                                options={options}
                                handle={controls.handle}
                                moveButtons={controls.moveButtons}
                                onEdit={() => openDialog(type)}
                            />
                        )}
                    </SortableList>
                )}
            </div>

            <DocumentTypeDialog
                open={open}
                onOpenChange={setOpen}
                type={editing}
                options={options}
                storeUrl={urls.store}
            />
        </PageLayout>
    );
}

function DocumentTypeItem({
    type,
    options,
    handle,
    moveButtons,
    onEdit,
}: {
    type: DocumentTypeRow;
    options: DocumentOptions;
    handle: ReactNode;
    moveButtons: ReactNode;
    onEdit: () => void;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const due = (value: string) => options.dues.find((option) => option.value === value)?.label ?? value;
    const paper = type.kind === 'paper';
    const file = paper
        ? t('PengaturanNomorDokumen.documents.noFile')
        : `${type.extensions.map((extension) => extension.toUpperCase()).join(', ')} · ${t(
              'PengaturanNomorDokumen.documents.sizeUpTo',
              { size: formatBytes(type.maxSizeKb * 1024) },
          )}`;

    const toggle = () => {
        router.put(type.urls.active, { active: !type.isActive }, { preserveScroll: true });
    };

    const remove = async () => {
        const sure = await confirm({
            title: t('PengaturanNomorDokumen.documents.deleteTitle', { name: type.name }),
            description: t('PengaturanNomorDokumen.documents.deleteBody'),
            confirmLabel: t('PengaturanNomorDokumen.documents.delete'),
            tone: 'destructive',
        });

        if (sure) {
            router.delete(type.urls.destroy, { preserveScroll: true });
        }
    };

    return (
        <article className="flex flex-col gap-4 p-4" aria-labelledby={`berkas-${type.id}`}>
            <div className="flex items-start gap-2">
                {handle}
                <div className="flex min-w-0 flex-1 flex-col gap-2">
                    <h2 id={`berkas-${type.id}`} className="text-base leading-8 font-semibold break-words">
                        {type.name}
                    </h2>
                    <div className="flex flex-wrap gap-1.5">
                        <StatusBadge
                            group="pengaturan"
                            status={type.isActive ? 'active' : 'inactive'}
                            tone={type.isActive ? 'success' : 'neutral'}
                            label={t(
                                type.isActive
                                    ? 'PengaturanNomorDokumen.documents.active'
                                    : 'PengaturanNomorDokumen.documents.inactive',
                            )}
                        />
                        <Badge variant="outline">
                            {t(
                                type.isRequired
                                    ? 'PengaturanNomorDokumen.documents.required'
                                    : 'PengaturanNomorDokumen.documents.optional',
                            )}
                        </Badge>
                        {type.mayFollow ? (
                            <Badge variant="outline">{t('PengaturanNomorDokumen.documents.mayFollow')}</Badge>
                        ) : null}
                        {type.inForm ? (
                            <Badge variant="outline">{t('PengaturanNomorDokumen.documents.inForm')}</Badge>
                        ) : null}
                        {type.showOnCard ? (
                            <Badge variant="outline">{t('PengaturanNomorDokumen.documents.onCard')}</Badge>
                        ) : null}
                    </div>
                </div>
                <div className="hidden md:block">{moveButtons}</div>
            </div>

            <dl className="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:gap-x-6 lg:grid-cols-4">
                <Detail label={t('PengaturanNomorDokumen.documents.column.kind')}>{type.kindLabel}</Detail>
                <Detail label={t('PengaturanNomorDokumen.documents.column.dueSelf')}>{due(type.dueSelf)}</Detail>
                <Detail label={t('PengaturanNomorDokumen.documents.column.dueAssisted')}>
                    {due(type.dueAssisted)}
                </Detail>
                <Detail label={t('PengaturanNomorDokumen.documents.column.file')}>{file}</Detail>
            </dl>

            <TemplateControls type={type} options={options} />

            <div className="flex flex-wrap items-center gap-2 border-t pt-3">
                <Button type="button" size="sm" variant="outline" onClick={onEdit}>
                    <Icon name="edit-02" />
                    {t('PengaturanNomorDokumen.documents.edit')}
                    <span className="sr-only">: {type.name}</span>
                </Button>
                <Button type="button" size="sm" variant="outline" onClick={toggle}>
                    <Icon name="toggle-on" />
                    {t(
                        type.isActive
                            ? 'PengaturanNomorDokumen.documents.deactivate'
                            : 'PengaturanNomorDokumen.documents.activate',
                    )}
                    <span className="sr-only">: {type.name}</span>
                </Button>
                <Button type="button" size="sm" variant="ghost" className="text-destructive" onClick={remove}>
                    <Icon name="delete-02" />
                    {t('PengaturanNomorDokumen.documents.delete')}
                    <span className="sr-only">: {type.name}</span>
                </Button>
                <div className="ms-auto md:hidden">{moveButtons}</div>
            </div>
            {dialog}
        </article>
    );
}

function Detail({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium break-words">{children}</dd>
        </div>
    );
}

JenisDokumen.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
