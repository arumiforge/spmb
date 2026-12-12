import { useWatch } from 'react-hook-form';

import { Notice } from '@/components/admin/Notice';
import { CheckboxField, SelectField, SpmbForm, SubmitButton, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { choiceLabel, removeSchema, seatSchema, type SeatRules } from './logic';

export interface SeatFormProps extends SeatRules {
    /** tes.jadwal-pendaftar.assign or .move. */
    action: string;
    submitLabel: string;
    submitIcon: IconName;
    onCancel?: () => void;
    onDone?: () => void;
}

/**
 * Session choice (with free seats), reason and, for staff with tes.atur, "Tetap masukkan walau sesi penuh"
 * when the chosen session is full. Used inline to give a first seat and in the move dialog.
 */
export function SeatForm({ action, submitLabel, submitIcon, onCancel, onDone, ...rules }: SeatFormProps) {
    const t = useT();
    const form = useSpmbForm({
        schema: seatSchema(t, rules),
        defaultValues: { session_id: '', reason: '', over_quota: false },
    });
    const chosen = useWatch({ control: form.control, name: 'session_id' });
    const choice = rules.choices.find((c) => c.value === chosen);

    if (rules.choices.length === 0) {
        return <Notice tone="warning">{t('TesPenjadwalan.noChoices')}</Notice>;
    }

    return (
        <SpmbForm
            form={form}
            action={action}
            transform={(values) => ({
                session_id: values.session_id,
                reason: values.reason.trim(),
                over_quota: rules.canOverQuota && values.over_quota,
            })}
            onSuccess={() => {
                form.reset();
                onDone?.();
            }}
            className="flex flex-col gap-5"
        >
            <SelectField
                name="session_id"
                label={t('TesPenjadwalan.chooseSession')}
                required
                placeholder={t('TesPenjadwalan.chooseSessionNone')}
                options={rules.choices.map((c) => ({
                    value: c.value,
                    label: choiceLabel(t, c),
                    disabled: c.free <= 0 && !rules.canOverQuota,
                }))}
            />
            {rules.canOverQuota && choice && choice.free <= 0 && (
                <CheckboxField
                    name="over_quota"
                    label={t('TesPenjadwalan.overQuota')}
                    description={t('TesPenjadwalan.overQuotaHelp')}
                />
            )}
            <TextareaField
                name="reason"
                label={t('TesPenjadwalan.reasonLabel')}
                description={t(
                    rules.reasonRequired ? 'TesPenjadwalan.reasonHelpMove' : 'TesPenjadwalan.reasonHelpAssign',
                )}
                required={rules.reasonRequired}
                rows={3}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                {onCancel && (
                    <Button type="button" variant="outline" onClick={onCancel}>
                        {t('TesPenjadwalan.cancel')}
                    </Button>
                )}
                <SubmitButton>
                    <Icon name={submitIcon} />
                    {submitLabel}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

export interface MoveDialogProps extends Omit<SeatRules, 'reasonRequired'> {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    action: string;
    /** The current session, shown above the form. */
    current: string;
}

/** "Pindah ke sesi lain": a reason is required (Scheduler::MIN_REASON letters). */
export function MoveDialog({ open, onOpenChange, action, current, ...rules }: MoveDialogProps) {
    const t = useT();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>{t('TesPenjadwalan.moveTitle')}</DialogTitle>
                    <DialogDescription>{t('TesPenjadwalan.moveIntro')}</DialogDescription>
                </DialogHeader>
                <div className="rounded-md border bg-muted/40 px-3 py-2 text-sm">
                    <p className="text-muted-foreground">{t('TesPenjadwalan.currentSchedule')}</p>
                    <p className="font-medium">{current}</p>
                </div>
                {open && (
                    <SeatForm
                        {...rules}
                        reasonRequired
                        action={action}
                        submitLabel={t('TesPenjadwalan.moveButton')}
                        submitIcon="user-arrow-left-right"
                        onCancel={() => onOpenChange(false)}
                        onDone={() => onOpenChange(false)}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

export interface RemoveDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    action: string;
    name: string;
    minReason: number;
    maxReason: number;
}

/** "Keluarkan dari jadwal": frees the seat; a reason is required. */
export function RemoveDialog({ open, onOpenChange, action, name, minReason, maxReason }: RemoveDialogProps) {
    const t = useT();
    const form = useSpmbForm({ schema: removeSchema(t, { minReason, maxReason }), defaultValues: { reason: '' } });

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) form.reset();
                onOpenChange(next);
            }}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('TesPenjadwalan.removeTitle', [name])}</DialogTitle>
                    <DialogDescription>{t('TesPenjadwalan.removeIntro')}</DialogDescription>
                </DialogHeader>
                <SpmbForm
                    form={form}
                    action={action}
                    transform={(values) => ({ reason: values.reason.trim() })}
                    onSuccess={() => {
                        form.reset();
                        onOpenChange(false);
                    }}
                    className="flex flex-col gap-5"
                >
                    <TextareaField
                        name="reason"
                        label={t('TesPenjadwalan.reasonLabel')}
                        description={t('TesPenjadwalan.removeReasonHelp')}
                        required
                        rows={3}
                    />
                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('TesPenjadwalan.cancel')}
                        </Button>
                        <SubmitButton variant="destructive">
                            <Icon name="user-remove-01" />
                            {t('TesPenjadwalan.removeButton')}
                        </SubmitButton>
                    </div>
                </SpmbForm>
            </DialogContent>
        </Dialog>
    );
}
