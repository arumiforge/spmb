import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import {
    EmptyState,
    InputField,
    PageLayout,
    SelectField,
    SortableList,
    SpmbForm,
    SwitchField,
    useSpmbForm,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import * as kelas from '@/routes/pengaturan/kelas';
import * as pernyataan from '@/routes/pengaturan/pernyataan';
import type { SharedProps } from '@/types';

import { TranslationFields } from '../components';
import { FormSheet } from './Pendaftaran/FormSheet';
import { ListCard } from './Pendaftaran/ListCard';
import { RowActions, type RowAction } from './Pendaftaran/RowActions';
import { translated, type ClassRow, type ClassStatementData, type KelasProps } from './Pendaftaran/types';

const CLASS_FORM = 'kelas-form';
const STATEMENT_FORM = 'pernyataan-form';
/** Select value for "every class" (a select item cannot be empty); sent as null. */
const ALL = 'semua';

/** Rules live in SaveClassType / SaveClassStatement on the server; their messages land on the same fields. */
const schema = z.looseObject({});

type Editing =
    | { kind: 'class'; row: ClassRow | null }
    | { kind: 'statement'; row: ClassStatementData | null; classTypeId: number | null }
    | null;

const putOrder = (url: string, data: Record<string, unknown>) =>
    router.put(url, data as never, { preserveScroll: true, preserveState: true });

/**
 * "Kelas dan pernyataan" (`pengaturan.pendaftaran`, D-224): the class types applicants choose from, and the
 * statements they tick — for every class or for one class. Both lists are ordered by dragging or with the
 * up and down buttons.
 */
export default function Kelas() {
    const { classes, statements } = usePage<SharedProps & KelasProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<Editing>(null);

    const classActions = (row: ClassRow): RowAction[] => [
        {
            key: 'edit',
            label: t('PengaturanPendaftaran.common.edit'),
            icon: 'edit-02',
            onSelect: () => setEditing({ kind: 'class', row }),
        },
        row.isActive
            ? {
                  key: 'active',
                  label: t('PengaturanPendaftaran.common.deactivate'),
                  icon: 'view-off',
                  visit: { method: 'put', url: kelas.active.url(row.id), data: { active: false } },
              }
            : {
                  key: 'active',
                  label: t('PengaturanPendaftaran.common.activate'),
                  icon: 'checkmark-circle-02',
                  visit: { method: 'put', url: kelas.active.url(row.id), data: { active: true } },
              },
        {
            key: 'delete',
            label: t('PengaturanPendaftaran.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('PengaturanPendaftaran.classes.deleteTitle', { name: row.name }),
                description: t('PengaturanPendaftaran.classes.deleteBody'),
                destructive: true,
            },
            visit: { method: 'delete', url: kelas.destroy.url(row.id) },
        },
    ];

    const statementActions = (row: ClassStatementData): RowAction[] => [
        {
            key: 'edit',
            label: t('PengaturanPendaftaran.common.edit'),
            icon: 'edit-02',
            onSelect: () => setEditing({ kind: 'statement', row, classTypeId: row.classTypeId }),
        },
        row.isActive
            ? {
                  key: 'active',
                  label: t('PengaturanPendaftaran.statements.hide'),
                  icon: 'view-off',
                  visit: { method: 'put', url: pernyataan.active.url(row.id), data: { active: false } },
              }
            : {
                  key: 'active',
                  label: t('PengaturanPendaftaran.statements.show'),
                  icon: 'view',
                  visit: { method: 'put', url: pernyataan.active.url(row.id), data: { active: true } },
              },
        {
            key: 'delete',
            label: t('PengaturanPendaftaran.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('PengaturanPendaftaran.statements.deleteTitle', { code: row.code }),
                description: t('PengaturanPendaftaran.statements.deleteBody'),
                destructive: true,
            },
            visit: { method: 'delete', url: pernyataan.destroy.url(row.id) },
        },
    ];

    const addClass = (
        <Button type="button" onClick={() => setEditing({ kind: 'class', row: null })}>
            <Icon name="add-01" aria-hidden />
            {t('PengaturanPendaftaran.classes.add')}
        </Button>
    );
    const addStatement = (classTypeId: number | null, variant: 'default' | 'outline' = 'default') => (
        <Button
            type="button"
            variant={variant}
            size={variant === 'outline' ? 'sm' : 'default'}
            onClick={() => setEditing({ kind: 'statement', row: null, classTypeId })}
        >
            <Icon name="add-01" aria-hidden />
            {t('PengaturanPendaftaran.statements.add')}
        </Button>
    );

    const groups: { id: number | null; name: string; title: string; rows: ClassStatementData[] }[] = [
        {
            id: null,
            name: t('PengaturanPendaftaran.statements.allClasses'),
            title: t('PengaturanPendaftaran.statements.allClasses'),
            rows: statements.filter((row) => row.classTypeId === null),
        },
        ...classes.map((row) => ({
            id: row.id,
            name: row.name,
            title: t('PengaturanPendaftaran.statements.forClass', { name: row.name }),
            rows: statements.filter((statement) => statement.classTypeId === row.id),
        })),
    ];

    return (
        <PageLayout
            sections={[
                { id: 'bagian-kelas', label: t('PengaturanPendaftaran.classes.listTitle') },
                { id: 'bagian-pernyataan', label: t('PengaturanPendaftaran.statements.listTitle') },
            ]}
        >
            <div className="flex flex-col gap-6">
                <ListCard
                    id="bagian-kelas"
                    title={t('PengaturanPendaftaran.classes.listTitle')}
                    intro={t('PengaturanPendaftaran.classes.listIntro')}
                    icon="school"
                    action={classes.length > 0 ? addClass : undefined}
                >
                    {classes.length === 0 ? (
                        <EmptyState
                            icon="school"
                            title={t('PengaturanPendaftaran.classes.emptyTitle')}
                            description={t('PengaturanPendaftaran.classes.emptyBody')}
                            action={addClass}
                            compact
                        />
                    ) : (
                        <SortableList
                            items={classes}
                            getId={(row) => row.id}
                            getLabel={(row) => row.name}
                            label={t('PengaturanPendaftaran.classes.listLabel')}
                            onReorder={(ids) => putOrder(kelas.reorder.url(), { ids })}
                            className="divide-y rounded-lg border"
                            itemClassName="bg-card"
                        >
                            {(row, { handle, moveButtons }) => (
                                <div className="flex items-center gap-2 p-2 ps-3 sm:gap-3 sm:p-3">
                                    <div className="hidden sm:block">{handle}</div>
                                    <span className="flex size-8 shrink-0 items-center justify-center rounded-md bg-muted text-sm font-semibold tabular-nums sm:size-9 sm:text-base">
                                        {row.code}
                                    </span>
                                    <div className="grid min-w-0 flex-1 gap-1">
                                        <span className="font-medium break-words">{row.name}</span>
                                        <span className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                            {row.statementsCount > 0
                                                ? t('PengaturanPendaftaran.classes.statementsCount', {
                                                      count: row.statementsCount,
                                                  })
                                                : t('PengaturanPendaftaran.classes.noStatements')}
                                            {row.quota !== null && (
                                                <span>
                                                    {t('PengaturanPendaftaran.classes.quotaValue', {
                                                        quota: row.quota,
                                                    })}
                                                </span>
                                            )}
                                            {!row.isActive && (
                                                <Badge variant="outline">
                                                    {t('PengaturanPendaftaran.common.inactive')}
                                                </Badge>
                                            )}
                                        </span>
                                    </div>
                                    <div className="flex shrink-0 items-center">
                                        {moveButtons}
                                        <RowActions name={row.name} actions={classActions(row)} />
                                    </div>
                                </div>
                            )}
                        </SortableList>
                    )}
                </ListCard>

                <ListCard
                    id="bagian-pernyataan"
                    title={t('PengaturanPendaftaran.statements.listTitle')}
                    intro={t('PengaturanPendaftaran.statements.listIntro')}
                    icon="task-01"
                    action={statements.length > 0 ? addStatement(null) : undefined}
                >
                    {statements.length === 0 ? (
                        <EmptyState
                            icon="task-01"
                            title={t('PengaturanPendaftaran.statements.emptyTitle')}
                            description={t('PengaturanPendaftaran.statements.emptyBody')}
                            action={addStatement(null)}
                            compact
                        />
                    ) : (
                        <div className="flex flex-col gap-6">
                            {groups.map((group) => (
                                <section key={group.id ?? ALL} className="flex flex-col gap-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="text-sm font-semibold">{group.title}</h3>
                                        {group.rows.length === 0 && addStatement(group.id, 'outline')}
                                    </div>
                                    {group.rows.length === 0 ? (
                                        <p className="rounded-lg border border-dashed p-3 text-sm text-muted-foreground">
                                            {t('PengaturanPendaftaran.statements.groupEmpty')}
                                        </p>
                                    ) : (
                                        <SortableList
                                            items={group.rows}
                                            getId={(row) => row.id}
                                            getLabel={(row) => row.code}
                                            label={t('PengaturanPendaftaran.statements.listLabel', {
                                                name: group.name,
                                            })}
                                            onReorder={(ids) =>
                                                putOrder(pernyataan.reorder.url(), {
                                                    class_type_id: group.id,
                                                    ids,
                                                })
                                            }
                                            className="divide-y rounded-lg border"
                                            itemClassName="bg-card"
                                        >
                                            {(row, { handle, moveButtons }) => (
                                                <StatementRow
                                                    row={row}
                                                    handle={handle}
                                                    controls={
                                                        <>
                                                            {moveButtons}
                                                            <RowActions
                                                                name={row.code}
                                                                actions={statementActions(row)}
                                                            />
                                                        </>
                                                    }
                                                />
                                            )}
                                        </SortableList>
                                    )}
                                </section>
                            ))}
                            {classes.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    {t('PengaturanPendaftaran.statements.needClass')}
                                </p>
                            )}
                        </div>
                    )}
                </ListCard>
            </div>

            {editing?.kind === 'class' && (
                <ClassForm key={editing.row?.id ?? 'new'} row={editing.row} onClose={() => setEditing(null)} />
            )}
            {editing?.kind === 'statement' && (
                <StatementForm
                    key={editing.row?.id ?? `new-${editing.classTypeId ?? ALL}`}
                    row={editing.row}
                    classTypeId={editing.classTypeId}
                    classes={classes}
                    onClose={() => setEditing(null)}
                />
            )}
        </PageLayout>
    );
}

function StatementRow({ row, handle, controls }: { row: ClassStatementData; handle: ReactNode; controls: ReactNode }) {
    const t = useT();

    return (
        <div className="flex items-start gap-2 p-2 ps-3 sm:gap-3 sm:p-3">
            <div className="hidden pt-0.5 sm:block">{handle}</div>
            <div className="grid min-w-0 flex-1 gap-1.5">
                <span className="line-clamp-4 text-sm break-words">{row.text}</span>
                <span className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <code className="rounded bg-muted px-1.5 py-0.5">{row.code}</code>
                    <Badge variant={row.isRequired ? 'secondary' : 'outline'}>
                        {row.isRequired
                            ? t('PengaturanPendaftaran.statements.required')
                            : t('PengaturanPendaftaran.statements.optional')}
                    </Badge>
                    <span>{t('PengaturanPendaftaran.statements.version', { version: row.version })}</span>
                    {!row.isActive && <Badge variant="outline">{t('PengaturanPendaftaran.statements.hidden')}</Badge>}
                </span>
            </div>
            <div className="flex shrink-0 items-center">{controls}</div>
        </div>
    );
}

function useSheet(onClose: () => void) {
    const [open, setOpen] = useState(true);

    return {
        open,
        onOpenChange: (next: boolean) => {
            setOpen(next);
            if (!next) {
                window.setTimeout(onClose, 300);
            }
        },
    };
}

function ClassForm({ row, onClose }: { row: ClassRow | null; onClose: () => void }) {
    const t = useT();
    const sheet = useSheet(onClose);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            code: row ? String(row.code) : '',
            name: translated(row?.name, row?.nameEn, row?.nameAr),
            description: translated(row?.description, row?.descriptionEn, row?.descriptionAr),
            quota: row?.quota === null || row?.quota === undefined ? '' : String(row.quota),
            is_active: row?.isActive ?? true,
        },
    });

    return (
        <FormSheet
            {...sheet}
            title={
                row
                    ? t('PengaturanPendaftaran.classes.editTitle', { name: row.name })
                    : t('PengaturanPendaftaran.classes.addTitle')
            }
            description={t('PengaturanPendaftaran.classes.formIntro')}
            formId={CLASS_FORM}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={CLASS_FORM}
                form={form}
                action={row ? kelas.update.url(row.id) : kelas.store.url()}
                method={row ? 'put' : 'post'}
                className="flex flex-col gap-5"
            >
                <InputField
                    name="code"
                    label={t('PengaturanPendaftaran.classes.code')}
                    description={t('PengaturanPendaftaran.classes.codeHelp')}
                    inputMode="numeric"
                    required
                />
                <TranslationFields name="name" label={t('PengaturanPendaftaran.classes.name')} required />
                <TranslationFields
                    name="description"
                    label={t('PengaturanPendaftaran.classes.descriptionField')}
                    multiline
                />
                <InputField
                    name="quota"
                    type="number"
                    inputMode="numeric"
                    label={t('PengaturanPendaftaran.classes.quota')}
                    description={t('PengaturanPendaftaran.classes.quotaHelp')}
                />
                <SwitchField name="is_active" label={t('PengaturanPendaftaran.classes.isActive')} />
            </SpmbForm>
        </FormSheet>
    );
}

function StatementForm({
    row,
    classTypeId,
    classes,
    onClose,
}: {
    row: ClassStatementData | null;
    classTypeId: number | null;
    classes: ClassRow[];
    onClose: () => void;
}) {
    const t = useT();
    const sheet = useSheet(onClose);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            class_type_id: classTypeId === null ? ALL : String(classTypeId),
            code: row?.code ?? '',
            text: translated(row?.text, row?.textEn, row?.textAr),
            is_required: row?.isRequired ?? true,
            is_active: row?.isActive ?? true,
        },
    });

    return (
        <FormSheet
            {...sheet}
            title={
                row
                    ? t('PengaturanPendaftaran.statements.editTitle', { code: row.code })
                    : t('PengaturanPendaftaran.statements.addTitle')
            }
            description={t('PengaturanPendaftaran.statements.formIntro')}
            formId={STATEMENT_FORM}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={STATEMENT_FORM}
                form={form}
                action={row ? pernyataan.update.url(row.id) : pernyataan.store.url()}
                method={row ? 'put' : 'post'}
                transform={(values) => ({
                    ...values,
                    class_type_id: values.class_type_id === ALL ? null : Number(values.class_type_id),
                })}
                className="flex flex-col gap-5"
            >
                <SelectField
                    name="class_type_id"
                    label={t('PengaturanPendaftaran.statements.class')}
                    options={[
                        { value: ALL, label: t('PengaturanPendaftaran.statements.allClasses') },
                        ...classes.map((item) => ({
                            value: String(item.id),
                            label: t('PengaturanPendaftaran.statements.forClass', { name: item.name }),
                        })),
                    ]}
                    required
                />
                <InputField
                    name="code"
                    label={t('PengaturanPendaftaran.statements.code')}
                    description={t('PengaturanPendaftaran.statements.codeHelp')}
                    autoComplete="off"
                    required
                />
                <TranslationFields name="text" label={t('PengaturanPendaftaran.statements.text')} required multiline />
                <SwitchField
                    name="is_required"
                    label={t('PengaturanPendaftaran.statements.isRequired')}
                    description={t('PengaturanPendaftaran.statements.isRequiredHelp')}
                />
                <SwitchField name="is_active" label={t('PengaturanPendaftaran.statements.isActive')} />
            </SpmbForm>
        </FormSheet>
    );
}

Kelas.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
