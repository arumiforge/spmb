import { useState } from 'react';

import { Icon } from '@/icons/Icon';
import { FileDrop } from '@/components/spmb/FileDrop';
import { useConfirm } from '@/components/spmb/useConfirm';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { contoh, hapus, unggah } from '@/routes/berkas';

import { requestJson, uploadFile, type InvalidBody } from './api';
import { acceptList, tooBig } from './format';
import type { DocumentProps, UploadedFile } from './types';

export interface DocumentUploadProps {
    document: DocumentProps;
    error?: string;
    /** Called with the stored file (or null after removal). */
    onChange: (code: string, file: UploadedFile | null) => void;
    /** The draft ended on the server (409). */
    onExpired: () => void;
}

/** One document of the documents section: upload with progress, preview link, remove (D-244). */
export function DocumentUpload({ document, error, onChange, onExpired }: DocumentUploadProps) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [progress, setProgress] = useState<number | null>(null);
    const [problem, setProblem] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const file = document.file;
    const id = `daftar-upload-${document.code}`;
    const shown = problem ?? error ?? null;

    const status = document.required
        ? document.may_follow
            ? t('Pendaftaran.page.documents.mayFollow')
            : t('Pendaftaran.page.documents.required')
        : t('Pendaftaran.page.documents.optional');

    const upload = async (files: File[]) => {
        const picked = files[0];
        if (!picked || document.id === null) {
            return;
        }
        if (tooBig(picked, document.max_size_kb)) {
            setProblem(t('Pendaftaran.page.documents.tooBig', { size: Math.round(document.max_size_kb / 1024) || 1 }));

            return;
        }

        setProblem(null);
        setBusy(true);
        setProgress(0);
        const result = await uploadFile<UploadedFile & InvalidBody>(unggah.url(document.id), picked, setProgress);
        setBusy(false);
        setProgress(null);

        if (result.status === 201 && result.data) {
            onChange(document.code, result.data);
        } else if (result.status === 409) {
            onExpired();
        } else {
            setProblem(
                result.data?.errors?.file?.[0] ?? result.data?.message ?? t('Pendaftaran.page.documents.failed'),
            );
        }
    };

    const remove = async () => {
        if (!file) {
            return;
        }
        const yes = await confirm({
            title: t('Pendaftaran.page.documents.removeTitle', { name: document.name }),
            description: t('Pendaftaran.page.documents.removeHelp'),
            confirmLabel: t('Pendaftaran.page.documents.remove'),
            tone: 'destructive',
        });
        if (!yes) {
            return;
        }
        setBusy(true);
        const result = await requestJson('DELETE', hapus.url(file.id));
        setBusy(false);
        if (result.status === 204 || result.status === 404) {
            onChange(document.code, null);
        } else if (result.status === 409) {
            onExpired();
        } else {
            setProblem(t('Pendaftaran.page.documents.failed'));
        }
    };

    return (
        <div className="flex flex-col gap-3 rounded-lg border p-4" data-testid={`daftar-document-${document.code}`}>
            <div className="flex flex-col gap-1">
                <p className="font-medium">{document.name}</p>
                <p className="text-sm text-muted-foreground">{status}</p>
                {document.description && <p className="text-sm text-muted-foreground">{document.description}</p>}
                {document.template && document.id !== null && (
                    <a
                        href={contoh.url(document.id)}
                        target="_blank"
                        rel="noopener"
                        className="inline-flex items-center gap-1 text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        <Icon name="file-attachment" className="size-4" aria-hidden="true" />
                        {t('Pendaftaran.page.documents.example')}
                    </a>
                )}
            </div>

            {!document.upload ? (
                <p className="rounded-md bg-muted px-3 py-2 text-sm">{t('Pendaftaran.page.documents.bringToSchool')}</p>
            ) : file ? (
                <div
                    className="flex flex-wrap items-center gap-3 rounded-md bg-muted px-3 py-2"
                    data-testid={`daftar-upload-done-${document.code}`}
                >
                    <Icon name="checkmark-circle-02" className="size-5 text-primary" aria-hidden="true" />
                    <span className="min-w-0 flex-1 truncate text-sm" dir="auto">
                        {file.name}
                    </span>
                    <a
                        href={file.preview_url}
                        target="_blank"
                        rel="noopener"
                        className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                        data-testid={`daftar-upload-view-${document.code}`}
                    >
                        {t('Pendaftaran.page.documents.view')}
                    </a>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        disabled={busy}
                        onClick={() => void remove()}
                        data-testid={`daftar-upload-delete-${document.code}`}
                    >
                        <Icon name="delete-02" className="size-4" aria-hidden="true" />
                        {t('Pendaftaran.page.documents.remove')}
                    </Button>
                </div>
            ) : (
                <div data-testid={id}>
                    <FileDrop
                        id={id}
                        name={`file-${document.code}`}
                        value={[]}
                        accept={acceptList(document.extensions)}
                        progress={progress}
                        disabled={busy || document.id === null}
                        label={busy ? t('Pendaftaran.page.documents.uploading') : t('Pendaftaran.page.documents.pick')}
                        aria-invalid={shown ? true : undefined}
                        aria-describedby={shown ? `${id}-error` : undefined}
                        onChange={(files) => void upload(files)}
                    />
                </div>
            )}

            {shown && (
                <p id={`${id}-error`} className="text-sm text-destructive" role="alert">
                    {shown}
                </p>
            )}
            {dialog}
        </div>
    );
}
