import { useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactElement, type ReactNode } from 'react';

import { FieldError } from '@/components/admin/PasswordInput';
import { FileDrop, StatusBadge, formatBytes } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';

import type { DocumentsPanelData, StaffDocument } from '../types';

const MIME_BY_EXTENSION: Record<string, string> = {
    jpg: 'image/jpeg',
    jpeg: 'image/jpeg',
    png: 'image/png',
    webp: 'image/webp',
    pdf: 'application/pdf',
};

function date(value: string | null): string {
    return value ? formatDate(value, 'id', { dateStyle: 'medium' }) : '';
}

/**
 * The documents of one registration for staff (D-253): uploaded files to check ("Periksa"), paper documents to note
 * as received ("Catat diterima"), a replacement upload ("Ganti berkas") and the paper receipt. The props are exactly
 * what RegistrationDocumentsData::for() returns; every action posts to the link the server gave and comes back to
 * the same page, which sends fresh props.
 */
export function DocumentsPanel({ documents, permissions, receiptUrl, cancelled }: DocumentsPanelData) {
    const t = useT();
    const uploads = documents.filter((document) => document.kind === 'upload');
    const paper = documents.filter((document) => document.kind === 'paper');

    if (documents.length === 0) {
        return <p className="text-sm text-muted-foreground">{t('BerkasStaf.panel.empty')}</p>;
    }

    return (
        <div className="flex flex-col gap-6">
            {cancelled && (
                <p role="status" className="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                    {t('BerkasStaf.panel.cancelled')}
                </p>
            )}
            {uploads.length > 0 && (
                <DocumentGroup
                    title={t('BerkasStaf.panel.groupUpload')}
                    documents={uploads}
                    t={t}
                    canView={permissions.view}
                />
            )}
            {paper.length > 0 && (
                <DocumentGroup
                    title={t('BerkasStaf.panel.groupPaper')}
                    documents={paper}
                    t={t}
                    canView={permissions.view}
                />
            )}
            {receiptUrl && (
                <div>
                    <Button variant="outline" asChild>
                        <a href={receiptUrl} target="_blank" rel="noopener">
                            <Icon name="printer" aria-hidden />
                            {t('BerkasStaf.panel.receipt')}
                        </a>
                    </Button>
                </div>
            )}
        </div>
    );
}

function DocumentGroup({
    title,
    documents,
    t,
    canView,
}: {
    title: string;
    documents: StaffDocument[];
    t: TFunction;
    canView: boolean;
}) {
    return (
        <section className="flex flex-col gap-2">
            <h3 className="text-sm font-semibold text-muted-foreground">{title}</h3>
            <ul className="flex flex-col divide-y rounded-lg border">
                {documents.map((document) => (
                    <DocumentItem key={document.typeId} document={document} t={t} canView={canView} />
                ))}
            </ul>
        </section>
    );
}

function DocumentItem({ document, t, canView }: { document: StaffDocument; t: TFunction; canView: boolean }) {
    const someone = t('BerkasStaf.panel.someone');
    const lines: string[] = [];

    if (document.file?.uploadedBy) {
        lines.push(t('BerkasStaf.panel.uploadedByStaff', { name: document.file.uploadedBy }));
    }
    if (document.verifiedAt) {
        lines.push(
            t('BerkasStaf.panel.checkedLine', {
                date: date(document.verifiedAt),
                name: document.verifiedBy ?? someone,
            }),
        );
    }
    if (document.receivedAt) {
        lines.push(
            t('BerkasStaf.panel.receivedLine', {
                date: date(document.receivedAt),
                name: document.receivedBy ?? someone,
            }),
        );
    }
    if (document.note) {
        lines.push(t('BerkasStaf.panel.noteLine', { note: document.note }));
    }
    if (document.receiptNote) {
        lines.push(t('BerkasStaf.panel.noteLine', { note: document.receiptNote }));
    }

    const tags = [
        document.required ? t('BerkasStaf.panel.required') : t('BerkasStaf.panel.optional'),
        document.mayFollow ? t('BerkasStaf.panel.mayFollow') : null,
        document.due === 'reregistration' ? t('BerkasStaf.panel.atReregistration') : null,
        document.acceptedEarlier ? t('BerkasStaf.panel.acceptedEarlier') : null,
    ].filter((tag): tag is string => tag !== null);

    return (
        <li
            data-document={document.code}
            className="flex flex-col gap-3 p-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div className="flex min-w-0 flex-col gap-1">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="font-medium">{document.name}</span>
                    <StatusBadge
                        group="document"
                        status={document.status}
                        label={t(`BerkasStaf.status.${document.status}`)}
                    />
                </div>
                <p className="text-xs text-muted-foreground">{tags.join(' · ')}</p>
                {document.file ? (
                    <p className="truncate text-sm">
                        {document.file.name} · {formatBytes(document.file.size)}
                    </p>
                ) : (
                    document.kind === 'upload' && (
                        <p className="text-sm text-muted-foreground">{t('BerkasStaf.panel.noFile')}</p>
                    )
                )}
                {lines.map((line, index) => (
                    <p key={index} className="text-sm text-muted-foreground">
                        {line}
                    </p>
                ))}
            </div>
            <div className="flex shrink-0 flex-wrap gap-2">
                {canView && document.file?.previewUrl && (
                    <Button variant="ghost" size="sm" asChild>
                        <a
                            href={document.file.previewUrl}
                            target="_blank"
                            rel="noopener"
                            aria-label={t('BerkasStaf.panel.viewLabel', { name: document.name })}
                        >
                            <Icon name="view" aria-hidden />
                            {t('BerkasStaf.panel.view')}
                        </a>
                    </Button>
                )}
                {document.urls.verify && <ReviewDialog document={document} action={document.urls.verify} t={t} />}
                {document.urls.receive && <ReceiveDialog document={document} action={document.urls.receive} t={t} />}
                {document.urls.replace && <ReplaceDialog document={document} action={document.urls.replace} t={t} />}
            </div>
        </li>
    );
}

function ActionDialog({
    trigger,
    title,
    description,
    submitLabel,
    processing,
    onSubmit,
    open,
    onOpenChange,
    children,
    t,
}: {
    trigger: ReactElement;
    title: string;
    description: string;
    submitLabel: string;
    processing: boolean;
    onSubmit: (event: FormEvent) => void;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    children: ReactNode;
    t: TFunction;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <form onSubmit={onSubmit} className="flex flex-col gap-4">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    {children}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('BerkasStaf.panel.cancel')}
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {submitLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

type Verdict = 'diterima' | 'perlu_diperbaiki' | 'ditolak';

function ReviewDialog({ document, action, t }: { document: StaffDocument; action: string; t: TFunction }) {
    const [open, setOpen] = useState(false);
    const form = useForm<{ verdict: Verdict | ''; note: string }>({ verdict: '', note: document.note ?? '' });
    const id = `periksa-${document.code}`;
    const options: Array<{ value: Verdict; label: string; help: string }> = [
        { value: 'diterima', label: t('BerkasStaf.review.accept'), help: t('BerkasStaf.review.acceptHelp') },
        { value: 'perlu_diperbaiki', label: t('BerkasStaf.review.fix'), help: t('BerkasStaf.review.fixHelp') },
        { value: 'ditolak', label: t('BerkasStaf.review.reject'), help: t('BerkasStaf.review.rejectHelp') },
    ];
    const generalError = form.errors.verdict ?? (form.errors as Record<string, string | undefined>).registration;

    return (
        <ActionDialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
            trigger={
                <Button size="sm">
                    <Icon name="file-verified" aria-hidden />
                    {t('BerkasStaf.panel.review')}
                </Button>
            }
            title={t('BerkasStaf.review.title', { name: document.name })}
            description={document.file?.name ?? ''}
            submitLabel={t('BerkasStaf.review.save')}
            processing={form.processing}
            onSubmit={(event) => {
                event.preventDefault();
                form.post(action, { preserveScroll: true, onSuccess: () => setOpen(false) });
            }}
            t={t}
        >
            <fieldset className="flex flex-col gap-2">
                <legend className="mb-2 text-sm font-medium">{t('BerkasStaf.review.verdict')}</legend>
                <RadioGroup
                    value={form.data.verdict}
                    onValueChange={(value) => form.setData('verdict', value as Verdict)}
                    aria-describedby={generalError ? `${id}-verdict-error` : undefined}
                >
                    {options.map((option) => (
                        <div key={option.value} className="flex items-start gap-2">
                            <RadioGroupItem id={`${id}-${option.value}`} value={option.value} className="mt-0.5" />
                            <div className="flex flex-col">
                                <Label htmlFor={`${id}-${option.value}`}>{option.label}</Label>
                                <span className="text-xs text-muted-foreground">{option.help}</span>
                            </div>
                        </div>
                    ))}
                </RadioGroup>
                <FieldError id={`${id}-verdict-error`} message={generalError} />
            </fieldset>
            <div className="flex flex-col gap-2">
                <Label htmlFor={`${id}-note`}>{t('BerkasStaf.review.note')}</Label>
                <Textarea
                    id={`${id}-note`}
                    value={form.data.note}
                    onChange={(event) => form.setData('note', event.target.value)}
                    maxLength={1000}
                    required={form.data.verdict !== '' && form.data.verdict !== 'diterima'}
                    aria-invalid={form.errors.note ? true : undefined}
                    aria-describedby={`${id}-note-help${form.errors.note ? ` ${id}-note-error` : ''}`}
                />
                <p id={`${id}-note-help`} className="text-xs text-muted-foreground">
                    {t('BerkasStaf.review.noteHelp')}
                </p>
                <FieldError id={`${id}-note-error`} message={form.errors.note} />
            </div>
        </ActionDialog>
    );
}

function ReceiveDialog({ document, action, t }: { document: StaffDocument; action: string; t: TFunction }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ receipt_note: '' });
    const id = `terima-${document.code}`;
    const error = form.errors.receipt_note ?? (form.errors as Record<string, string | undefined>).registration;

    return (
        <ActionDialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
            trigger={
                <Button size="sm">
                    <Icon name="package-receive" aria-hidden />
                    {t('BerkasStaf.panel.receive')}
                </Button>
            }
            title={t('BerkasStaf.receive.title', { name: document.name })}
            description={t('BerkasStaf.receive.intro')}
            submitLabel={t('BerkasStaf.receive.save')}
            processing={form.processing}
            onSubmit={(event) => {
                event.preventDefault();
                form.post(action, { preserveScroll: true, onSuccess: () => setOpen(false) });
            }}
            t={t}
        >
            <div className="flex flex-col gap-2">
                <Label htmlFor={`${id}-note`}>{t('BerkasStaf.receive.note')}</Label>
                <Textarea
                    id={`${id}-note`}
                    value={form.data.receipt_note}
                    onChange={(event) => form.setData('receipt_note', event.target.value)}
                    maxLength={500}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={`${id}-help${error ? ` ${id}-error` : ''}`}
                />
                <p id={`${id}-help`} className="text-xs text-muted-foreground">
                    {t('BerkasStaf.receive.noteHelp')}
                </p>
                <FieldError id={`${id}-error`} message={error} />
            </div>
        </ActionDialog>
    );
}

function ReplaceDialog({ document, action, t }: { document: StaffDocument; action: string; t: TFunction }) {
    const [open, setOpen] = useState(false);
    const form = useForm<{ file: File | null }>({ file: null });
    const id = `ganti-${document.code}`;
    const first = document.file === null;
    const accept = document.accept.extensions.map((extension) => MIME_BY_EXTENSION[extension] ?? `.${extension}`);
    const error = form.errors.file ?? (form.errors as Record<string, string | undefined>).registration;

    return (
        <ActionDialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
            trigger={
                <Button size="sm" variant="outline">
                    <Icon name="upload-04" aria-hidden />
                    {t(first ? 'BerkasStaf.panel.upload' : 'BerkasStaf.panel.replace')}
                </Button>
            }
            title={t(first ? 'BerkasStaf.replace.uploadTitle' : 'BerkasStaf.replace.title', { name: document.name })}
            description={t(first ? 'BerkasStaf.replace.uploadIntro' : 'BerkasStaf.replace.intro')}
            submitLabel={t('BerkasStaf.replace.save')}
            processing={form.processing || form.data.file === null}
            onSubmit={(event) => {
                event.preventDefault();
                form.post(action, { forceFormData: true, preserveScroll: true, onSuccess: () => setOpen(false) });
            }}
            t={t}
        >
            <div className="flex flex-col gap-2">
                <Label htmlFor={id}>{t(first ? 'BerkasStaf.replace.uploadFile' : 'BerkasStaf.replace.file')}</Label>
                <FileDrop
                    id={id}
                    value={form.data.file ? [form.data.file] : []}
                    onChange={(files) => form.setData('file', files[0] ?? null)}
                    accept={accept}
                    progress={form.progress?.percentage ?? null}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? `${id}-error` : undefined}
                />
                <FieldError id={`${id}-error`} message={error} />
            </div>
        </ActionDialog>
    );
}
