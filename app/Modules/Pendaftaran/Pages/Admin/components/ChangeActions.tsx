import { useState } from 'react';
import { z } from 'zod';

import { SelectField, TextareaField } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { AdminChanges, Option } from '../types';
import { ChangeDialog } from './ChangeDialog';

export const REASON_MAX = 255;

export interface ChangeActionsProps {
    changes: AdminChanges;
    /** The applicant's name, for the delete question ("Hapus pendaftar Ahmad?"). */
    name?: string;
}

type Open = 'class' | 'wave' | 'status' | 'delete' | null;

const labelOf = (options: Option[], value: string) => options.find((option) => option.value === value)?.label ?? '';

/**
 * Buttons on the registration detail page for what staff may change: correct the data, move to another
 * class or wave with a reason (D-115, D-121), change the registration status (a note is needed to cancel;
 * asks before saving), delete with a reason. Each opens a dialog and posts to its action; entries the user
 * may not use are null and have no button. Texts: PendaftarForm.changes.* (the page declares PendaftarForm).
 */
export function ChangeActions({ changes, name }: ChangeActionsProps) {
    const t = useT();
    const [open, setOpen] = useState<Open>(null);
    const toggle = (which: Exclude<Open, null>) => (next: boolean) => setOpen(next ? which : null);

    const reason = (label = t('PendaftarForm.changes.reason')) => (
        <TextareaField
            name="reason"
            label={label}
            description={t('PendaftarForm.changes.reasonHelp')}
            required
            rows={3}
        />
    );
    const reasonSchema = z
        .string()
        .trim()
        .min(1, t('PendaftarForm.errors.reason'))
        .max(REASON_MAX, t('PendaftarForm.errors.reasonLong'));

    const button = (which: Exclude<Open, null>, icon: IconName, label: string, destructive = false) => (
        <Button
            type="button"
            variant={destructive ? 'destructive' : 'outline'}
            onClick={() => setOpen(which)}
            data-testid={`pendaftar-${which}`}
        >
            <Icon name={icon} />
            {label}
        </Button>
    );

    const { classChange, waveChange, statusChange, deleteAction, editUrl } = changes;
    if (!editUrl && !classChange && !waveChange && !statusChange && !deleteAction) {
        return null;
    }

    return (
        <div role="group" aria-label={t('PendaftarForm.changes.label')} className="flex flex-wrap gap-2">
            {editUrl && (
                <Button asChild variant="outline">
                    <a href={editUrl}>
                        <Icon name="edit-02" />
                        {t('PendaftarForm.changes.edit')}
                    </a>
                </Button>
            )}
            {classChange && button('class', 'school', t('PendaftarForm.changes.class'))}
            {waveChange && button('wave', 'calendar-01', t('PendaftarForm.changes.wave'))}
            {statusChange && button('status', 'task-done-02', t('PendaftarForm.changes.status'))}
            {deleteAction && button('delete', 'delete-02', t('PendaftarForm.changes.delete'), true)}

            {classChange && (
                <ChangeDialog
                    open={open === 'class'}
                    onOpenChange={toggle('class')}
                    title={t('PendaftarForm.changes.classTitle')}
                    description={t('PendaftarForm.changes.classIntro')}
                    action={classChange.action}
                    schema={z.object({
                        class_type_id: z
                            .string()
                            .min(1, t('PendaftarForm.errors.class'))
                            .refine((value) => value !== classChange.current, t('PendaftarForm.errors.sameClass')),
                        reason: reasonSchema,
                    })}
                    defaultValues={{ class_type_id: '', reason: '' }}
                    submitLabel={t('PendaftarForm.changes.save')}
                >
                    <Current
                        label={t('PendaftarForm.changes.classCurrent')}
                        value={labelOf(classChange.options, classChange.current)}
                    />
                    <SelectField
                        name="class_type_id"
                        label={t('PendaftarForm.changes.classNew')}
                        required
                        placeholder={t('PendaftarForm.changes.choose')}
                        options={classChange.options.filter((option) => option.value !== classChange.current)}
                    />
                    {reason()}
                </ChangeDialog>
            )}

            {waveChange && (
                <ChangeDialog
                    open={open === 'wave'}
                    onOpenChange={toggle('wave')}
                    title={t('PendaftarForm.changes.waveTitle')}
                    description={t('PendaftarForm.changes.waveIntro')}
                    action={waveChange.action}
                    schema={z.object({
                        wave_id: z
                            .string()
                            .min(1, t('PendaftarForm.errors.wave'))
                            .refine((value) => value !== waveChange.current, t('PendaftarForm.errors.sameWave')),
                        reason: reasonSchema,
                    })}
                    defaultValues={{ wave_id: '', reason: '' }}
                    submitLabel={t('PendaftarForm.changes.save')}
                >
                    <Current
                        label={t('PendaftarForm.changes.waveCurrent')}
                        value={labelOf(waveChange.options, waveChange.current)}
                    />
                    <SelectField
                        name="wave_id"
                        label={t('PendaftarForm.changes.waveNew')}
                        required
                        placeholder={t('PendaftarForm.changes.choose')}
                        options={waveChange.options.filter((option) => option.value !== waveChange.current)}
                    />
                    {reason()}
                </ChangeDialog>
            )}

            {statusChange && (
                <ChangeDialog
                    open={open === 'status'}
                    onOpenChange={toggle('status')}
                    title={t('PendaftarForm.changes.statusTitle')}
                    description={t('PendaftarForm.changes.statusIntro')}
                    action={statusChange.action}
                    schema={z
                        .object({
                            status: z.string().min(1, t('PendaftarForm.errors.status')),
                            note: z.string().trim().max(REASON_MAX, t('PendaftarForm.errors.reasonLong')),
                        })
                        .superRefine((values, ctx) => {
                            if (values.status === 'cancelled' && values.note === '') {
                                ctx.addIssue({
                                    code: 'custom',
                                    path: ['note'],
                                    message: t('PendaftarForm.errors.cancelNote'),
                                });
                            }
                        })}
                    defaultValues={{ status: '', note: '' }}
                    submitLabel={t('PendaftarForm.changes.save')}
                    confirmWith={(values) => ({
                        title: t('PendaftarForm.changes.statusConfirm', [labelOf(statusChange.options, values.status)]),
                        description:
                            values.status === 'cancelled'
                                ? t('PendaftarForm.changes.cancelText')
                                : t('PendaftarForm.changes.statusText'),
                        confirmLabel: t('PendaftarForm.changes.save'),
                        tone: values.status === 'cancelled' ? 'destructive' : 'default',
                    })}
                >
                    <Current
                        label={t('PendaftarForm.changes.statusCurrent')}
                        value={labelOf(statusChange.options, statusChange.current)}
                    />
                    <SelectField
                        name="status"
                        label={t('PendaftarForm.changes.statusNew')}
                        required
                        placeholder={t('PendaftarForm.changes.choose')}
                        options={statusChange.options.filter((option) => option.value !== statusChange.current)}
                    />
                    <TextareaField
                        name="note"
                        label={t('PendaftarForm.changes.note')}
                        description={t('PendaftarForm.changes.noteHelp')}
                        rows={3}
                    />
                </ChangeDialog>
            )}

            {deleteAction && (
                <ChangeDialog
                    open={open === 'delete'}
                    onOpenChange={toggle('delete')}
                    title={
                        name
                            ? t('PendaftarForm.changes.deleteTitle', [name])
                            : t('PendaftarForm.changes.deleteTitleAny')
                    }
                    description={t('PendaftarForm.changes.deleteText')}
                    action={deleteAction}
                    schema={z.object({ reason: reasonSchema })}
                    defaultValues={{ reason: '' }}
                    submitLabel={t('PendaftarForm.changes.deleteConfirm')}
                    tone="destructive"
                >
                    {reason(t('PendaftarForm.changes.deleteReason'))}
                </ChangeDialog>
            )}
        </div>
    );
}

function Current({ label, value }: { label: string; value: string }) {
    return (
        <p className="text-sm">
            <span className="text-muted-foreground">{label}: </span>
            <span className="font-medium">{value}</span>
        </p>
    );
}
