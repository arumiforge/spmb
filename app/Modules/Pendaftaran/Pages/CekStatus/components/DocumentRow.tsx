import { router } from '@inertiajs/react';
import { useState } from 'react';

import { FileDrop } from '@/components/spmb/FileDrop';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';

import { acceptList, tooBig } from '../../components/format';
import type { DocumentRowProps } from './types';

export interface DocumentRowTexts {
    note: string;
    upload: string;
    uploadAgain: string;
    send: string;
    sending: string;
}

interface Props {
    row: DocumentRowProps;
    locale: string;
    text: DocumentRowTexts;
}

const SENT_BACK = ['ditolak', 'perlu_diperbaiki'];

/**
 * One document still to send on the status page: its state, the committee's note when it was sent back, and the
 * upload (one file, sent with the page's language so the answer comes back in it).
 */
export function DocumentRow({ row, locale, text }: Props) {
    const [open, setOpen] = useState(false);
    const [file, setFile] = useState<File | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [progress, setProgress] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);
    const id = `cek-status-berkas-${row.id}`;

    const choose = (files: File[]) => {
        const next = files[0] ?? null;

        if (next && tooBig(next, row.maxSizeKb)) {
            setFile(null);
            setError(row.tooBig);
            return;
        }

        setError(null);
        setFile(next);
    };

    const send = () => {
        if (!file || !row.uploadUrl) {
            return;
        }

        router.post(
            row.uploadUrl,
            { file, locale },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setBusy(true),
                onProgress: (event) => setProgress(event?.percentage ?? null),
                onError: (errors) => setError(Object.values(errors)[0] ?? null),
                onSuccess: () => {
                    setFile(null);
                    setOpen(false);
                },
                onFinish: () => {
                    setBusy(false);
                    setProgress(null);
                },
            },
        );
    };

    return (
        <li className="flex flex-col gap-3 rounded-lg border p-4" data-testid={`cek-status-document-${row.id}`}>
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <h3 className="font-medium">{row.name}</h3>
                    {row.description && <p className="text-sm text-muted-foreground">{row.description}</p>}
                </div>
                <Badge variant={SENT_BACK.includes(row.status) ? 'destructive' : 'secondary'}>{row.statusLabel}</Badge>
            </div>

            {row.note && (
                <p className="rounded-md bg-muted/50 p-3 text-sm" data-testid={`cek-status-document-note-${row.id}`}>
                    <span className="font-medium">{text.note}: </span>
                    {row.note}
                </p>
            )}

            {row.canUpload && row.uploadUrl && !open && (
                <Button
                    type="button"
                    variant="outline"
                    className="self-start"
                    onClick={() => setOpen(true)}
                    data-testid={`cek-status-upload-${row.id}`}
                >
                    <Icon name="upload-04" />
                    {row.again ? text.uploadAgain : text.upload}
                </Button>
            )}

            {row.canUpload && row.uploadUrl && open && (
                <div className="flex flex-col gap-3">
                    <FileDrop
                        id={id}
                        name="file"
                        value={file ? [file] : []}
                        accept={acceptList(row.extensions)}
                        progress={progress}
                        disabled={busy}
                        label={row.name}
                        hint={row.formats}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={error ? `${id}-error` : undefined}
                        onChange={choose}
                    />
                    {error && (
                        <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <Button
                        type="button"
                        className="self-start"
                        disabled={!file || busy}
                        onClick={send}
                        data-testid={`cek-status-send-${row.id}`}
                    >
                        <Icon name="cloud-upload" />
                        {busy ? text.sending : text.send}
                    </Button>
                </div>
            )}
        </li>
    );
}
