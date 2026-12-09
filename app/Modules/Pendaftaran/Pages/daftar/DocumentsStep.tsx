import { useState } from 'react';

import { FileDrop } from '@/components/spmb/FileDrop';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { useFormatBytes } from './hooks';
import { postForm } from './http';
import type { DaftarDocument, DaftarUpload } from './types';

interface DocumentBlockProps {
    document: DaftarDocument;
    upload: DaftarUpload | undefined;
    /** Missing-file or server message for this document. */
    error: string | undefined;
    uploadUrl: string;
    removeUrl: string;
    onUploaded: (upload: DaftarUpload) => void;
    onRemoved: (documentTypeId: number) => void;
}

/**
 * One document asked inside the form (D-118): a chosen file is uploaded at once and kept by the server as a
 * draft for 24 hours, so it survives a reload; the browser never stores it.
 */
function DocumentBlock({ document, upload, error, uploadUrl, removeUrl, onUploaded, onRemoved }: DocumentBlockProps) {
    const t = useT();
    const size = useFormatBytes();
    const [busy, setBusy] = useState<'upload' | 'remove' | null>(null);
    const [problem, setProblem] = useState<string | null>(null);
    const [replacing, setReplacing] = useState(false);
    const headingId = `daftar-doc-${document.code}-title`;

    const send = async (files: File[]) => {
        const file = files[0];
        if (!file) {
            return;
        }
        const body = new FormData();
        body.append('document_type_id', String(document.id));
        body.append('berkas', file);
        setBusy('upload');
        setProblem(null);
        const result = await postForm<{ upload?: DaftarUpload }>(uploadUrl, body);
        setBusy(null);
        if (result.ok && result.data.upload) {
            setReplacing(false);
            onUploaded(result.data.upload);
        } else {
            setProblem((!result.ok && result.message) || t('Daftar.documents.failed'));
        }
    };

    const remove = async () => {
        const body = new FormData();
        body.append('document_type_id', String(document.id));
        setBusy('remove');
        setProblem(null);
        const result = await postForm<{ ok?: boolean }>(removeUrl, body);
        setBusy(null);
        if (result.ok) {
            setReplacing(false);
            onRemoved(document.id);
        } else {
            setProblem(result.message || t('Daftar.documents.failed'));
        }
    };

    const message = problem ?? error;
    const showDrop = !upload || replacing;

    return (
        <section
            data-testid={`daftar-doc-${document.code}`}
            aria-labelledby={headingId}
            className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:p-5"
        >
            <div className="flex flex-wrap items-start justify-between gap-2">
                <h3 id={headingId} className="font-semibold">
                    <bdi>{document.name}</bdi>
                    {document.required && (
                        <span aria-hidden="true" className="ms-1 text-destructive">
                            *
                        </span>
                    )}
                </h3>
                {!document.required && <Badge variant="secondary">{t('Daftar.documents.optional')}</Badge>}
            </div>
            {document.description && <p className="text-sm text-muted-foreground">{document.description}</p>}
            <p className="text-sm text-muted-foreground">
                {t('Daftar.documents.formats', { formats: document.formats, size: size(document.maxBytes) })}
            </p>
            {document.template && (
                <div className="flex flex-col gap-1 text-sm">
                    <a
                        href={document.template.url}
                        className="inline-flex items-center gap-1.5 self-start font-medium text-primary hover:underline"
                        download
                    >
                        <Icon name="download-04" className="size-4" />
                        {document.template.label || t('Daftar.documents.template')}
                    </a>
                    <p className="text-muted-foreground">{t('Daftar.documents.ownFormat')}</p>
                </div>
            )}

            {upload && (
                <div
                    data-testid={`daftar-doc-${document.code}-done`}
                    className="flex flex-col gap-3 rounded-md border px-3 py-2 sm:flex-row sm:items-center"
                >
                    <Icon name="checkmark-circle-02" className="size-6 text-primary" />
                    <span className="flex min-w-0 flex-1 flex-col">
                        <span className="text-xs text-muted-foreground">{t('Daftar.documents.uploaded')}</span>
                        <span className="truncate text-sm font-medium">
                            <bdi>{upload.name}</bdi>
                        </span>
                        <span className="text-xs text-muted-foreground">{size(upload.size)}</span>
                    </span>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={busy !== null}
                            aria-expanded={replacing}
                            onClick={() => setReplacing((value) => !value)}
                        >
                            <Icon name="repeat" />
                            {t('Daftar.documents.replace')}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            disabled={busy !== null}
                            aria-busy={busy === 'remove' || undefined}
                            onClick={remove}
                        >
                            {busy === 'remove' ? (
                                <Icon name="loading" className="animate-spin" />
                            ) : (
                                <Icon name="delete-02" />
                            )}
                            {t('Daftar.documents.remove')}
                        </Button>
                    </div>
                </div>
            )}

            {showDrop && (
                <FileDrop
                    name={`berkas_${document.id}`}
                    value={[]}
                    onChange={send}
                    accept={document.accept}
                    maxSize={document.maxBytes}
                    disabled={busy !== null}
                    aria-invalid={message ? true : undefined}
                />
            )}

            {busy === 'upload' && (
                <p role="status" className="flex items-center gap-2 text-sm text-muted-foreground">
                    <Icon name="loading" className="size-4 animate-spin" />
                    {t('Daftar.documents.uploading')}
                </p>
            )}
            {message && (
                <p role="alert" className="flex items-start gap-2 text-sm text-destructive">
                    <Icon name="alert-circle" className="mt-0.5 size-4" />
                    {message}
                </p>
            )}
        </section>
    );
}

export interface DocumentsStepProps {
    documents: DaftarDocument[];
    uploads: Record<number, DaftarUpload>;
    errors: Record<number, string>;
    uploadUrl: string;
    removeUrl: string;
    requirementsUrl: string;
    onUploaded: (upload: DaftarUpload) => void;
    onRemoved: (documentTypeId: number) => void;
}

export function DocumentsStep({
    documents,
    uploads,
    errors,
    uploadUrl,
    removeUrl,
    requirementsUrl,
    onUploaded,
    onRemoved,
}: DocumentsStepProps) {
    const t = useT();

    if (documents.length === 0) {
        return <p className="text-sm text-muted-foreground">{t('Daftar.documents.none')}</p>;
    }

    return (
        <div className="flex flex-col gap-4">
            <p className="text-sm text-muted-foreground">{t('Daftar.documents.intro')}</p>
            {documents.map((document) => (
                <DocumentBlock
                    key={document.id}
                    document={document}
                    upload={uploads[document.id]}
                    error={errors[document.id]}
                    uploadUrl={uploadUrl}
                    removeUrl={removeUrl}
                    onUploaded={onUploaded}
                    onRemoved={onRemoved}
                />
            ))}
            <p className="text-sm text-muted-foreground">{t('Daftar.documents.kept')}</p>
            <a
                href={requirementsUrl}
                target="_blank"
                rel="noopener"
                className="inline-flex items-center gap-1 self-start text-sm font-medium text-primary hover:underline"
            >
                {t('Daftar.documents.requirements')}
                <Icon name="arrow-right-01-round" className="size-4" flipRtl />
            </a>
        </div>
    );
}
