import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import {
    EmptyState,
    InputField,
    SelectField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Notice } from '@/components/admin/Notice';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { FormDialog } from './components/FormDialog';
import { EditDeleteButtons, MoveButtons } from './components/RowButtons';
import { TranslationFields } from './components/TranslationFields';

export interface ClassRow {
    id: number;
    code: number;
    name: string;
    name_en: string;
    name_ar: string;
    description: string;
    description_en: string;
    description_ar: string;
    is_active: boolean;
    registrations: number;
    deletable: boolean;
    update_url: string;
    delete_url: string;
    move_url: string;
}

export interface StatementRow {
    id: number;
    class_type_id: number | null;
    scope: string;
    code: string;
    text: string;
    text_en: string;
    text_ar: string;
    version: number;
    is_required: boolean;
    is_active: boolean;
    answers: number;
    deletable: boolean;
    update_url: string;
    delete_url: string;
    move_url: string;
}

type KelasProps = PageProps<{
    classes: ClassRow[];
    statements: StatementRow[];
    locales: string[];
    create_class_url: string;
    create_statement_url: string;
}>;

/** Classes (D-115) and the final statements (D-116) on one page. */
export default function Kelas() {
    const {
        classes,
        statements,
        create_class_url: createClassUrl,
        create_statement_url: createStatementUrl,
    } = usePage<KelasProps>().props;
    const t = useT();
    const [editingClass, setEditingClass] = useState<ClassRow | 'new' | null>(null);
    const [editingStatement, setEditingStatement] = useState<StatementRow | 'new' | null>(null);

    const sameScope = (row: StatementRow) => statements.filter((other) => other.class_type_id === row.class_type_id);

    return (
        <div className="flex flex-col gap-10">
            <section aria-labelledby="kelas-judul" className="flex flex-col gap-4">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="flex flex-col gap-1">
                        <h2 id="kelas-judul" className="text-lg font-semibold">
                            {t('Pendaftaran.classes.sectionTitle')}
                        </h2>
                        <p className="text-sm text-muted-foreground">{t('Pendaftaran.classes.sectionIntro')}</p>
                    </div>
                    <Button type="button" onClick={() => setEditingClass('new')}>
                        <Icon name="add-01" />
                        {t('Pendaftaran.classes.add')}
                    </Button>
                </div>
                <Card className="py-0">
                    <CardContent className="px-0">
                        {classes.length === 0 ? (
                            <EmptyState
                                compact
                                icon="school"
                                title={t('Pendaftaran.classes.emptyTitle')}
                                description={t('Pendaftaran.classes.emptyText')}
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-20 ps-6">
                                            <span className="sr-only">Urutan</span>
                                        </TableHead>
                                        <TableHead>{t('Pendaftaran.classes.code')}</TableHead>
                                        <TableHead>{t('Pendaftaran.classes.name')}</TableHead>
                                        <TableHead>{t('Pendaftaran.years.status')}</TableHead>
                                        <TableHead className="text-end">
                                            {t('Pendaftaran.years.registrations')}
                                        </TableHead>
                                        <TableHead className="pe-6 text-end">{t('Pendaftaran.actions')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {classes.map((row, index) => (
                                        <TableRow key={row.id}>
                                            <TableCell className="ps-6">
                                                <MoveButtons
                                                    url={row.move_url}
                                                    label={row.name}
                                                    first={index === 0}
                                                    last={index === classes.length - 1}
                                                />
                                            </TableCell>
                                            <TableCell className="font-mono tabular-nums">{row.code}</TableCell>
                                            <TableCell className="max-w-md whitespace-normal">
                                                <div className="font-medium">{row.name}</div>
                                                {row.description && (
                                                    <div className="text-sm text-muted-foreground">
                                                        {row.description}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <ActiveBadge active={row.is_active} />
                                            </TableCell>
                                            <TableCell className="text-end tabular-nums">{row.registrations}</TableCell>
                                            <TableCell className="pe-6">
                                                <EditDeleteButtons
                                                    name={row.name}
                                                    onEdit={() => setEditingClass(row)}
                                                    deleteUrl={row.delete_url}
                                                    deletable={row.deletable}
                                                    confirmTitle={t('Pendaftaran.classes.deleteTitle', [row.name])}
                                                    confirmText={t('Pendaftaran.classes.deleteText')}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </section>

            <section aria-labelledby="pernyataan-judul" className="flex flex-col gap-4">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="flex flex-col gap-1">
                        <h2 id="pernyataan-judul" className="text-lg font-semibold">
                            {t('Pendaftaran.statements.sectionTitle')}
                        </h2>
                        <p className="text-sm text-muted-foreground">{t('Pendaftaran.statements.sectionIntro')}</p>
                    </div>
                    <Button type="button" onClick={() => setEditingStatement('new')}>
                        <Icon name="add-01" />
                        {t('Pendaftaran.statements.add')}
                    </Button>
                </div>
                <Card className="py-0">
                    <CardContent className="px-0">
                        {statements.length === 0 ? (
                            <EmptyState
                                compact
                                icon="checkmark-badge-01"
                                title={t('Pendaftaran.statements.emptyTitle')}
                                description={t('Pendaftaran.statements.emptyText')}
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-20 ps-6">
                                            <span className="sr-only">Urutan</span>
                                        </TableHead>
                                        <TableHead>{t('Pendaftaran.statements.scope')}</TableHead>
                                        <TableHead>{t('Pendaftaran.statements.text')}</TableHead>
                                        <TableHead>{t('Pendaftaran.years.status')}</TableHead>
                                        <TableHead className="pe-6 text-end">{t('Pendaftaran.actions')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {statements.map((row) => {
                                        const group = sameScope(row);

                                        return (
                                            <TableRow key={row.id}>
                                                <TableCell className="ps-6">
                                                    <MoveButtons
                                                        url={row.move_url}
                                                        label={row.code}
                                                        first={group[0]?.id === row.id}
                                                        last={group[group.length - 1]?.id === row.id}
                                                    />
                                                </TableCell>
                                                <TableCell>{row.scope}</TableCell>
                                                <TableCell className="max-w-lg min-w-64 whitespace-normal">
                                                    <div>{row.text}</div>
                                                    <div className="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                                        <span className="font-mono">{row.code}</span>
                                                        <Badge variant="outline">
                                                            {t('Pendaftaran.statements.version', [row.version])}
                                                        </Badge>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex flex-wrap gap-1.5">
                                                        <StatusBadge
                                                            group="statementRequired"
                                                            status={row.is_required ? 'required' : 'optional'}
                                                            label={t(
                                                                row.is_required
                                                                    ? 'Pendaftaran.statements.required'
                                                                    : 'Pendaftaran.statements.optional',
                                                            )}
                                                            tone={row.is_required ? 'info' : 'neutral'}
                                                        />
                                                        <ActiveBadge active={row.is_active} />
                                                    </div>
                                                </TableCell>
                                                <TableCell className="pe-6">
                                                    <EditDeleteButtons
                                                        name={row.code}
                                                        onEdit={() => setEditingStatement(row)}
                                                        deleteUrl={row.delete_url}
                                                        deletable={row.deletable}
                                                        confirmTitle={t('Pendaftaran.statements.deleteTitle', [
                                                            row.code,
                                                        ])}
                                                        confirmText={t('Pendaftaran.statements.deleteText')}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </section>

            <FormDialog
                open={editingClass !== null}
                onOpenChange={(open) => !open && setEditingClass(null)}
                title={
                    editingClass === 'new' || editingClass === null
                        ? t('Pendaftaran.classes.addTitle')
                        : t('Pendaftaran.classes.editTitle', [editingClass.name])
                }
            >
                {editingClass !== null && (
                    <ClassForm
                        key={editingClass === 'new' ? 'new' : editingClass.id}
                        row={editingClass === 'new' ? null : editingClass}
                        action={editingClass === 'new' ? createClassUrl : editingClass.update_url}
                        onDone={() => setEditingClass(null)}
                    />
                )}
            </FormDialog>
            <FormDialog
                open={editingStatement !== null}
                onOpenChange={(open) => !open && setEditingStatement(null)}
                title={
                    editingStatement === 'new' || editingStatement === null
                        ? t('Pendaftaran.statements.addTitle')
                        : t('Pendaftaran.statements.editTitle')
                }
            >
                {editingStatement !== null && (
                    <StatementForm
                        key={editingStatement === 'new' ? 'new' : editingStatement.id}
                        row={editingStatement === 'new' ? null : editingStatement}
                        action={editingStatement === 'new' ? createStatementUrl : editingStatement.update_url}
                        onDone={() => setEditingStatement(null)}
                    />
                )}
            </FormDialog>
        </div>
    );
}

function ActiveBadge({ active }: { active: boolean }) {
    const t = useT();

    return (
        <StatusBadge
            group="active"
            status={active ? 'active' : 'inactive'}
            label={t(active ? 'Pendaftaran.active' : 'Pendaftaran.inactive')}
            tone={active ? 'success' : 'neutral'}
        />
    );
}

function FormButtons({ onDone }: { onDone: () => void }) {
    const t = useT();

    return (
        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Button type="button" variant="outline" onClick={onDone}>
                {t('Pendaftaran.cancel')}
            </Button>
            <SubmitButton>
                <Icon name="floppy-disk" />
                {t('Pendaftaran.save')}
            </SubmitButton>
        </div>
    );
}

function ClassForm({ row, action, onDone }: { row: ClassRow | null; action: string; onDone: () => void }) {
    const { locales, classes } = usePage<KelasProps>().props;
    const t = useT();
    const usedCodes = classes.filter((other) => other.id !== row?.id).map((other) => String(other.code));

    const schema = z.object({
        code: z
            .string()
            .regex(/^[0-9]$/, t('Pendaftaran.classes.codeInvalid'))
            .superRefine((code, ctx) => {
                if (usedCodes.includes(code)) {
                    ctx.addIssue({ code: 'custom', message: t('Pendaftaran.classes.codeTaken', [code]) });
                }
            }),
        name: z.string().trim().min(1).max(60),
        description: z.string().max(1000),
        is_active: z.boolean(),
        name_en: z.string().max(60),
        name_ar: z.string().max(60),
        description_en: z.string().max(1000),
        description_ar: z.string().max(1000),
    });
    const nextCode = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'].find((code) => !usedCodes.includes(code)) ?? '';
    const form = useSpmbForm({
        schema,
        defaultValues: {
            code: row ? String(row.code) : nextCode,
            name: row?.name ?? '',
            description: row?.description ?? '',
            is_active: row?.is_active ?? true,
            name_en: row?.name_en ?? '',
            name_ar: row?.name_ar ?? '',
            description_en: row?.description_en ?? '',
            description_ar: row?.description_ar ?? '',
        },
    });

    return (
        <SpmbForm
            form={form}
            action={action}
            visitOptions={{ forceFormData: true }}
            onSuccess={onDone}
            className="grid gap-5"
        >
            <div className="grid gap-5 sm:grid-cols-[8rem_1fr]">
                <InputField
                    name="code"
                    label={t('Pendaftaran.classes.code')}
                    description={t('Pendaftaran.classes.codeHelp')}
                    required
                    inputMode="numeric"
                />
                <InputField
                    name="name"
                    label={t('Pendaftaran.classes.name')}
                    description={t('Pendaftaran.classes.nameHelp')}
                    required
                />
            </div>
            <TextareaField
                name="description"
                label={t('Pendaftaran.classes.description')}
                description={t('Pendaftaran.classes.descriptionHelp')}
                rows={3}
            />
            <SwitchField name="is_active" label={t('Pendaftaran.classes.isActive')} />
            <TranslationFields
                locales={locales}
                fields={[
                    { name: 'name', label: t('Pendaftaran.classes.name') },
                    { name: 'description', label: t('Pendaftaran.classes.description'), multiline: true },
                ]}
            />
            <FormButtons onDone={onDone} />
        </SpmbForm>
    );
}

function StatementForm({ row, action, onDone }: { row: StatementRow | null; action: string; onDone: () => void }) {
    const { locales, classes } = usePage<KelasProps>().props;
    const t = useT();

    const schema = z.object({
        class_type_id: z.string(),
        code: z
            .string()
            .trim()
            .regex(/^[a-z0-9_]{1,40}$/, t('Pendaftaran.statements.codeInvalid')),
        text: z.string().trim().min(1).max(1000),
        is_required: z.boolean(),
        is_active: z.boolean(),
        text_en: z.string().max(1000),
        text_ar: z.string().max(1000),
    });
    const form = useSpmbForm({
        schema,
        defaultValues: {
            class_type_id: row?.class_type_id ? String(row.class_type_id) : 'all',
            code: row?.code ?? '',
            text: row?.text ?? '',
            is_required: row?.is_required ?? true,
            is_active: row?.is_active ?? true,
            text_en: row?.text_en ?? '',
            text_ar: row?.text_ar ?? '',
        },
    });

    return (
        <SpmbForm
            form={form}
            action={action}
            visitOptions={{ forceFormData: true }}
            onSuccess={onDone}
            className="grid gap-5"
        >
            <div className="grid gap-5 sm:grid-cols-2">
                <SelectField
                    name="class_type_id"
                    label={t('Pendaftaran.statements.scope')}
                    required
                    options={[
                        { value: 'all', label: t('Pendaftaran.statements.allClasses') },
                        ...classes.map((option) => ({ value: String(option.id), label: option.name })),
                    ]}
                />
                <InputField
                    name="code"
                    label={t('Pendaftaran.statements.code')}
                    description={t('Pendaftaran.statements.codeHelp')}
                    required
                    autoComplete="off"
                />
            </div>
            <TextareaField
                name="text"
                label={t('Pendaftaran.statements.text')}
                description={t('Pendaftaran.statements.textHelp')}
                required
                rows={3}
            />
            {row && (
                <Notice tone="info">
                    <span className="font-medium">{t('Pendaftaran.statements.version', [row.version])}.</span>{' '}
                    {t('Pendaftaran.statements.versionNote')}
                </Notice>
            )}
            <SwitchField name="is_required" label={t('Pendaftaran.statements.isRequired')} />
            <SwitchField name="is_active" label={t('Pendaftaran.statements.isActive')} />
            <TranslationFields
                locales={locales}
                fields={[{ name: 'text', label: t('Pendaftaran.statements.text'), multiline: true }]}
            />
            <FormButtons onDone={onDone} />
        </SpmbForm>
    );
}

Kelas.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
