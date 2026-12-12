import { RadioGroupField, SpmbForm, SubmitButton, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { reviewSchema, VERDICTS, type ReviewTarget } from './documents';
import { FileDialog, FileViewer } from './FileViewer';

export interface ReviewDialogProps {
    target: ReviewTarget | null;
    onClose: () => void;
    /** Called after the verdict was saved; default: close. */
    onDone?: () => void;
    /** Keep the page's state after saving (the queue opens the next upload). */
    preserveState?: boolean;
}

function ReviewForm({ target, onClose, onDone, preserveState }: ReviewDialogProps & { target: ReviewTarget }) {
    const t = useT();
    const form = useSpmbForm({
        schema: reviewSchema(t),
        defaultValues: {
            status: (VERDICTS as readonly string[]).includes(target.status) ? target.status : '',
            note: target.note ?? '',
        },
    });

    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            <FileViewer file={target.file} alt={t('Berkas.imageAlt', [target.title, target.applicant])} />
            <SpmbForm
                form={form}
                action={target.action}
                transform={(values) => ({ status: values.status, note: values.note.trim() })}
                visitOptions={preserveState ? { preserveScroll: true, preserveState: true } : undefined}
                onSuccess={onDone ?? onClose}
                className="flex flex-col gap-5"
            >
                <RadioGroupField
                    name="status"
                    label={t('Berkas.verdictLabel')}
                    required
                    options={[
                        {
                            value: 'diterima',
                            label: t('Berkas.verdictAccept'),
                            description: t('Berkas.verdictAcceptHelp'),
                        },
                        {
                            value: 'perlu_diperbaiki',
                            label: t('Berkas.verdictFix'),
                            description: t('Berkas.verdictFixHelp'),
                        },
                        {
                            value: 'ditolak',
                            label: t('Berkas.verdictReject'),
                            description: t('Berkas.verdictRejectHelp'),
                        },
                    ]}
                />
                <TextareaField name="note" label={t('Berkas.noteLabel')} description={t('Berkas.noteHelp')} rows={3} />
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" onClick={onClose}>
                        {t('Berkas.cancel')}
                    </Button>
                    <SubmitButton>
                        <Icon name="file-verified" />
                        {t('Berkas.saveVerdict')}
                    </SubmitButton>
                </div>
            </SpmbForm>
        </div>
    );
}

/**
 * The committee's check of an upload (shared by the registration page and the queue): the file next to
 * Terima / Minta perbaiki / Tolak. A note is required for the last two; the applicant reads it.
 */
export function ReviewDialog({ target, onClose, onDone, preserveState }: ReviewDialogProps) {
    const t = useT();

    return (
        <FileDialog
            open={target !== null}
            onOpenChange={(open) => !open && onClose()}
            title={target ? `${t('Berkas.actionReview')}: ${target.title}` : t('Berkas.actionReview')}
            description={target?.applicant ?? ''}
            wide
        >
            {target && (
                <ReviewForm
                    key={target.id}
                    target={target}
                    onClose={onClose}
                    onDone={onDone}
                    preserveState={preserveState}
                />
            )}
        </FileDialog>
    );
}
