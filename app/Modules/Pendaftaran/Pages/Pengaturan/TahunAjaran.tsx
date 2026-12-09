import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import { z } from 'zod';

import {
    EmptyState,
    InputField,
    RadioGroupField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    useConfirm,
    useSpmbForm,
    type StatusTone,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { followName, isValidYearCode } from './academic-year';
import { FormDialog } from './components/FormDialog';
import { EditDeleteButtons } from './components/RowButtons';

export interface YearRow {
    id: number;
    code: string;
    name: string;
    starts_on: string;
    ends_on: string;
    dates: string;
    status: string;
    is_current: boolean;
    waves: number;
    registrations: number;
    deletable: boolean;
    update_url: string;
    current_url: string;
    delete_url: string;
}

type TahunAjaranProps = PageProps<{
    years: YearRow[];
    statuses: string[];
    suggested: string;
    create_url: string;
}>;

const statusTones: Record<string, StatusTone> = { draft: 'info', active: 'success', archived: 'neutral' };

/** Academic years: list, add/edit in a dialog, make one the current year, delete unused ones. */
export default function TahunAjaran() {
    const { years, create_url: createUrl } = usePage<TahunAjaranProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [editing, setEditing] = useState<YearRow | 'new' | null>(null);

    const makeCurrent = async (year: YearRow) => {
        const ok = await confirm({
            title: t('Pendaftaran.years.makeCurrentTitle', [year.code]),
            description: t('Pendaftaran.years.makeCurrentText'),
            confirmLabel: t('Pendaftaran.years.makeCurrent'),
            cancelLabel: t('Pendaftaran.cancel'),
        });
        if (ok) {
            router.post(year.current_url, {}, { preserveScroll: true, forceFormData: true });
        }
    };

    const addButton = (
        <Button type="button" onClick={() => setEditing('new')}>
            <Icon name="add-01" />
            {t('Pendaftaran.years.add')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-4">
            <div className="flex justify-end">{addButton}</div>
            <Card className="py-0">
                <CardContent className="px-0">
                    {years.length === 0 ? (
                        <EmptyState
                            icon="calendar-03"
                            title={t('Pendaftaran.years.emptyTitle')}
                            description={t('Pendaftaran.years.emptyText')}
                            action={addButton}
                        />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="ps-6">{t('Pendaftaran.years.code')}</TableHead>
                                    <TableHead>{t('Pendaftaran.years.dates')}</TableHead>
                                    <TableHead>{t('Pendaftaran.years.status')}</TableHead>
                                    <TableHead className="text-end">{t('Pendaftaran.years.waves')}</TableHead>
                                    <TableHead className="text-end">{t('Pendaftaran.years.registrations')}</TableHead>
                                    <TableHead className="pe-6 text-end">{t('Pendaftaran.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {years.map((year) => (
                                    <TableRow key={year.id}>
                                        <TableCell className="ps-6">
                                            <div className="font-medium">{year.code}</div>
                                            <div className="text-sm text-muted-foreground">{year.name}</div>
                                        </TableCell>
                                        <TableCell>{year.dates || t('Pendaftaran.years.noDates')}</TableCell>
                                        <TableCell>
                                            <div className="flex flex-wrap gap-1.5">
                                                <StatusBadge
                                                    group="academicYear"
                                                    status={year.status}
                                                    label={t(`Pendaftaran.years.statuses.${year.status}`)}
                                                    tone={statusTones[year.status]}
                                                />
                                                {year.is_current && (
                                                    <Badge>
                                                        <Icon name="checkmark-circle-02" />
                                                        {t('Pendaftaran.years.current')}
                                                    </Badge>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">{year.waves}</TableCell>
                                        <TableCell className="text-end tabular-nums">{year.registrations}</TableCell>
                                        <TableCell className="pe-6">
                                            <div className="flex flex-wrap items-center justify-end gap-1">
                                                {!year.is_current && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => makeCurrent(year)}
                                                    >
                                                        {t('Pendaftaran.years.makeCurrent')}
                                                    </Button>
                                                )}
                                                <EditDeleteButtons
                                                    name={year.code}
                                                    onEdit={() => setEditing(year)}
                                                    deleteUrl={year.delete_url}
                                                    deletable={year.deletable}
                                                    confirmTitle={t('Pendaftaran.years.deleteTitle', [year.code])}
                                                    confirmText={t('Pendaftaran.years.deleteText')}
                                                />
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </CardContent>
            </Card>
            <FormDialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                title={
                    editing === 'new' || editing === null
                        ? t('Pendaftaran.years.addTitle')
                        : t('Pendaftaran.years.editTitle', [editing.code])
                }
            >
                {editing !== null && (
                    <YearForm
                        key={editing === 'new' ? 'new' : editing.id}
                        year={editing === 'new' ? null : editing}
                        action={editing === 'new' ? createUrl : editing.update_url}
                        onDone={() => setEditing(null)}
                    />
                )}
            </FormDialog>
            {dialog}
        </div>
    );
}

function YearForm({ year, action, onDone }: { year: YearRow | null; action: string; onDone: () => void }) {
    const { statuses, suggested } = usePage<TahunAjaranProps>().props;
    const t = useT();
    const nameTemplate = t('Pendaftaran.years.nameDefault');

    const schema = z
        .object({
            code: z.string().refine(isValidYearCode, t('Pendaftaran.years.codeInvalid')),
            name: z.string().max(40),
            starts_on: z.string(),
            ends_on: z.string(),
            status: z.string().min(1, t('Pendaftaran.years.statusInvalid')),
        })
        .refine((v) => v.starts_on === '' || v.ends_on === '' || v.ends_on > v.starts_on, {
            path: ['ends_on'],
            message: t('Pendaftaran.years.endsBeforeStarts'),
        })
        .refine((v) => !year?.is_current || v.status === 'active', {
            path: ['status'],
            message: t('Pendaftaran.years.currentCannotArchive'),
        });

    const code = year?.code ?? suggested;
    const form = useSpmbForm({
        schema,
        defaultValues: {
            code,
            name: year?.name ?? nameTemplate.replace('{0}', code),
            starts_on: year?.starts_on ?? '',
            ends_on: year?.ends_on ?? '',
            status: year?.status ?? 'draft',
        },
    });

    // The name follows the code while it is still the automatic one.
    const previousCode = useRef(code);
    useEffect(() => {
        const subscription = form.watch((values, { name }) => {
            if (name !== 'code') return;
            const next = values.code ?? '';
            const followed = followName(values.name ?? '', previousCode.current, next, nameTemplate);
            previousCode.current = next;
            if (followed !== values.name) form.setValue('name', followed);
        });

        return () => subscription.unsubscribe();
    }, [form, nameTemplate]);

    return (
        <SpmbForm
            form={form}
            action={action}
            visitOptions={{ forceFormData: true }}
            onSuccess={onDone}
            className="grid gap-5"
        >
            <div className="grid gap-5 sm:grid-cols-2">
                <InputField
                    name="code"
                    label={t('Pendaftaran.years.code')}
                    description={t('Pendaftaran.years.codeHelp')}
                    required
                    inputMode="numeric"
                    placeholder="2027/2028"
                />
                <InputField
                    name="name"
                    label={t('Pendaftaran.years.name')}
                    description={t('Pendaftaran.years.nameHelp')}
                />
                <InputField name="starts_on" type="date" label={t('Pendaftaran.years.startsOn')} />
                <InputField name="ends_on" type="date" label={t('Pendaftaran.years.endsOn')} />
            </div>
            <RadioGroupField
                name="status"
                label={t('Pendaftaran.years.status')}
                required
                options={statuses.map((status) => ({
                    value: status,
                    label: t(`Pendaftaran.years.statuses.${status}`),
                    description: t(`Pendaftaran.years.statusHelp.${status}`),
                    disabled: !!year?.is_current && status !== 'active',
                }))}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('Pendaftaran.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Pendaftaran.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

TahunAjaran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
