import { useState } from 'react';
import { z } from 'zod';

import {
    EmptyState,
    FileField,
    InputField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { AdminDocument } from '../../../Pendaftaran/Pages/Admin/types';
import { NOTE_MAX, reviewTarget, today, uploadedText, type ReviewTarget } from './documents';
import { FileDialog, ViewerDialog } from './FileViewer';
import { ReviewDialog } from './ReviewDialog';

export interface DocumentsPanelProps {
    documents: AdminDocument[];
    /** Registration number and name, for dialog titles. */
    registration: { number: string; name: string };
}

const dueKeys: Record<AdminDocument['due'], string> = {
    registration: 'Berkas.dueAtRegistration',
    reregistration: 'Berkas.dueAtReregistration',
    none: 'Berkas.dueNotAsked',
};

function DocumentRow({
    doc,
    onView,
    onReview,
    onReceive,
    onUpload,
}: {
    doc: AdminDocument;
    onView: () => void;
    onReview: () => void;
    onReceive: () => void;
    onUpload: () => void;
}) {
    const t = useT();
    const lines: string[] = [];

    if (doc.file) {
        lines.push(`${doc.file.name} · ${doc.file.size}`, uploadedText(t, doc.file));
        if (doc.versions > 1) lines.push(t('Berkas.versionsLine', [String(doc.versions)]));
    }
    if (doc.receivedAt) {
        lines.push(
            doc.receivedBy
                ? t('Berkas.receivedLine', [doc.receivedAt, doc.receivedBy])
                : t('Berkas.receivedLineShort', [doc.receivedAt]),
        );
    }
    if (doc.receiptNote) lines.push(t('Berkas.receiptNoteLine', [doc.receiptNote]));
    if (doc.verifiedBy && doc.verifiedAt && doc.type.kind === 'upload' && doc.status !== 'diunggah') {
        lines.push(t('Berkas.checkedLine', [doc.verifiedAt, doc.verifiedBy]));
    }

    const showNote = doc.note && (doc.status === 'ditolak' || doc.status === 'perlu_diperbaiki');

    return (
        <li className="flex flex-col gap-3 py-4 sm:flex-row sm:items-start" data-document={doc.type.code}>
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                <div className="flex flex-wrap items-center gap-2">
                    <p className="font-medium">{doc.type.name}</p>
                    <StatusBadge group="document" status={doc.status} label={doc.statusLabel} />
                </div>
                <p className="flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground">
                    <Badge variant="secondary">{t(doc.type.required ? 'Berkas.required' : 'Berkas.optional')}</Badge>
                    <span>{t(dueKeys[doc.due])}</span>
                    {doc.type.kind === 'upload' && doc.type.formats && (
                        <span>· {t('Berkas.formatsHint', [doc.type.formats, doc.type.maxLabel])}</span>
                    )}
                </p>
                {doc.acceptedBefore && <p className="text-sm">{t('Berkas.acceptedBefore')}</p>}
                {lines.map((line) => (
                    <p key={line} className="text-sm text-muted-foreground">
                        {line}
                    </p>
                ))}
                {doc.type.kind === 'upload' && !doc.file && !doc.acceptedBefore && (
                    <p className="text-sm text-muted-foreground">{t('Berkas.noFile')}</p>
                )}
                {showNote && (
                    <p className="mt-1 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100">
                        <span className="font-medium">{t('Berkas.noteForApplicant')}:</span> {doc.note}
                    </p>
                )}
            </div>
            <div className="flex shrink-0 flex-wrap gap-2" aria-label={t('Berkas.actionsFor', [doc.type.name])}>
                {doc.file && (
                    <Button type="button" variant="outline" size="sm" onClick={onView}>
                        <Icon name="view" />
                        {t('Berkas.actionView')}
                    </Button>
                )}
                {doc.links.review && doc.file && (
                    <Button type="button" size="sm" onClick={onReview}>
                        <Icon name="file-verified" />
                        {t('Berkas.actionReview')}
                    </Button>
                )}
                {doc.links.receive && (
                    <Button type="button" size="sm" onClick={onReceive}>
                        <Icon name="package-receive" />
                        {t('Berkas.actionReceive')}
                    </Button>
                )}
                {doc.links.upload && (
                    <Button type="button" variant="outline" size="sm" onClick={onUpload}>
                        <Icon name="upload-04" />
                        {t('Berkas.actionUpload')}
                    </Button>
                )}
            </div>
        </li>
    );
}

function ReceiveForm({ doc, onDone }: { doc: AdminDocument; onDone: () => void }) {
    const t = useT();
    const max = today();
    const schema = z.object({
        received_at: z
            .string()
            .regex(/^\d{4}-\d{2}-\d{2}$/, t('Berkas.errReceivedDate'))
            .refine((value) => value <= max, t('Berkas.errReceivedDate')),
        note: z.string().max(NOTE_MAX, t('Berkas.errNoteTooLong', [String(NOTE_MAX)])),
    });
    const form = useSpmbForm({ schema, defaultValues: { received_at: max, note: '' } });

    return (
        <SpmbForm
            form={form}
            action={doc.links.receive ?? ''}
            visitOptions={STAY}
            onSuccess={onDone}
            className="flex flex-col gap-5"
        >
            <InputField name="received_at" type="date" label={t('Berkas.receivedAtLabel')} required />
            <TextareaField
                name="note"
                label={t('Berkas.receiptNoteLabel')}
                description={t('Berkas.receiptNoteHelp')}
                rows={2}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('Berkas.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="package-receive" />
                    {t('Berkas.saveReceipt')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

function UploadForm({ doc, onDone }: { doc: AdminDocument; onDone: () => void }) {
    const t = useT();
    const schema = z.object({ berkas: z.array(z.instanceof(File)).min(1, t('Berkas.errNoFile')) });
    const form = useSpmbForm({ schema, defaultValues: { berkas: [] } });
    const accept = doc.type.accept.split(',').filter(Boolean);

    return (
        <SpmbForm
            form={form}
            action={doc.links.upload ?? ''}
            transform={(values) => ({ berkas: values.berkas[0] })}
            visitOptions={STAY}
            onSuccess={onDone}
            className="flex flex-col gap-5"
        >
            <FileField
                name="berkas"
                label={t('Berkas.uploadFile')}
                required
                accept={accept}
                maxSize={doc.type.maxBytes}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('Berkas.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="upload-04" />
                    {t('Berkas.uploadSubmit')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

/**
 * After a save the server redirects back to the detail page: keep its state (the open Berkas tab) and the
 * scroll position, so staff can go on with the next document.
 */
const STAY = { preserveScroll: true, preserveState: true } as const;

type Open = { kind: 'view' | 'receive' | 'upload'; doc: AdminDocument } | null;

/**
 * Documents tab of the registration detail page: uploads and paper documents in two groups, one row per
 * document type with its status, file or receipt, the committee's note and the actions this user may take
 * (view, check, record a paper receipt, upload on the applicant's behalf). D-118.
 */
export function DocumentsPanel({ documents, registration }: DocumentsPanelProps) {
    const t = useT();
    const [open, setOpen] = useState<Open>(null);
    const [review, setReview] = useState<ReviewTarget | null>(null);
    const applicant = `${registration.number} · ${registration.name}`;
    const close = () => setOpen(null);

    if (documents.length === 0) {
        return (
            <EmptyState
                compact
                icon="file-search:rounded-bulk"
                title={t('Berkas.panelEmptyTitle')}
                description={t('Berkas.panelEmptyText')}
            />
        );
    }

    const groups = [
        { kind: 'upload', title: t('Berkas.groupUpload'), help: t('Berkas.groupUploadHelp') },
        { kind: 'paper', title: t('Berkas.groupPaper'), help: t('Berkas.groupPaperHelp') },
    ] as const;

    return (
        <div className="flex flex-col gap-8">
            {groups.map((group) => {
                const items = documents.filter((doc) => doc.type.kind === group.kind);
                if (items.length === 0) return null;
                const headingId = `berkas-${group.kind}`;

                return (
                    <section key={group.kind} aria-labelledby={headingId} className="flex flex-col gap-1">
                        <h3 id={headingId} className="text-base font-semibold">
                            {group.title}
                        </h3>
                        <p className="text-sm text-muted-foreground">{group.help}</p>
                        <ul className="divide-y border-y" aria-labelledby={headingId}>
                            {items.map((doc) => (
                                <DocumentRow
                                    key={doc.key}
                                    doc={doc}
                                    onView={() => setOpen({ kind: 'view', doc })}
                                    onReview={() => setReview(reviewTarget(doc, applicant))}
                                    onReceive={() => setOpen({ kind: 'receive', doc })}
                                    onUpload={() => setOpen({ kind: 'upload', doc })}
                                />
                            ))}
                        </ul>
                    </section>
                );
            })}

            <ViewerDialog
                file={open?.kind === 'view' ? open.doc.file : null}
                title={open?.doc.type.name ?? ''}
                applicant={applicant}
                onClose={close}
            />
            <ReviewDialog target={review} onClose={() => setReview(null)} preserveState />
            <FileDialog
                open={open?.kind === 'receive'}
                onOpenChange={(value) => !value && close()}
                title={open ? t('Berkas.receiveTitle', [open.doc.type.name]) : ''}
                description={t('Berkas.receiveIntro', [applicant])}
            >
                {open?.kind === 'receive' && <ReceiveForm key={open.doc.key} doc={open.doc} onDone={close} />}
            </FileDialog>
            <FileDialog
                open={open?.kind === 'upload'}
                onOpenChange={(value) => !value && close()}
                title={open ? t('Berkas.uploadTitle', [open.doc.type.name]) : ''}
                description={t('Berkas.uploadIntro', [applicant])}
            >
                {open?.kind === 'upload' && <UploadForm key={open.doc.key} doc={open.doc} onDone={close} />}
            </FileDialog>
        </div>
    );
}
