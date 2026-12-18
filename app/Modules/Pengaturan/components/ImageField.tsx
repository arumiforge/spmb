import { router } from '@inertiajs/react';
import { useId, useRef, useState, type ReactNode } from 'react';

import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export interface ImageFieldProps {
    label: ReactNode;
    description?: ReactNode;
    /** Current picture address, or null when none is stored. */
    url: string | null;
    /** POST address taking the picture as `file` (multipart). */
    uploadUrl: string;
    /** DELETE address; leave out to hide the remove button. */
    removeUrl?: string;
    /** Size limit in KB (the server checks it too). */
    maxKb: number;
    /** Allowed MIME types (the server checks them too). Default: PNG, JPEG, WebP. */
    accept?: string[];
    /** Preview shape: `square` (logos, icons), `wide` (landscape logo, share image, photos). */
    shape?: 'square' | 'wide';
    /** Hides the preview's own empty state, e.g. for an "add one more" slot. */
    addOnly?: boolean;
    /** Shows the upload button next to a stored picture (false for one photo of a list: only remove). */
    replaceable?: boolean;
    className?: string;
}

const DEFAULT_ACCEPT = ['image/png', 'image/jpeg', 'image/webp'];

/**
 * One picture saved on its own (D-224): picking a file uploads it at once and the page refreshes with the new
 * address; removing asks first. The surrounding form keeps its unsaved input (preserveState). SVG is never
 * offered: pictures are PNG, JPG or WebP.
 */
export function ImageField({
    label,
    description,
    url,
    uploadUrl,
    removeUrl,
    maxKb,
    accept = DEFAULT_ACCEPT,
    shape = 'square',
    addOnly = false,
    replaceable = true,
    className,
}: ImageFieldProps) {
    const t = useT();
    const id = useId();
    const input = useRef<HTMLInputElement>(null);
    const { confirm, dialog } = useConfirm();
    const [progress, setProgress] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const sizeMb = Math.round(maxKb / 102.4) / 10;

    const upload = (file: File) => {
        if (!accept.includes(file.type)) {
            setError(t('Pengaturan.image.type'));
            return;
        }
        if (file.size > maxKb * 1024) {
            setError(t('Pengaturan.image.size').replace(':size', String(sizeMb)));
            return;
        }
        setError(null);
        router.post(
            uploadUrl,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                onStart: () => setBusy(true),
                onProgress: (event) => setProgress(event?.percentage ?? null),
                onError: (errors) => setError(Object.values(errors)[0] ?? null),
                onFinish: () => {
                    setBusy(false);
                    setProgress(null);
                    if (input.current) {
                        input.current.value = '';
                    }
                },
            },
        );
    };

    const remove = async () => {
        if (!removeUrl) {
            return;
        }
        const ok = await confirm({
            title: t('Pengaturan.image.removeTitle'),
            description: t('Pengaturan.image.removeBody'),
            confirmLabel: t('Pengaturan.image.remove'),
            tone: 'destructive',
        });
        if (ok) {
            router.delete(removeUrl, { preserveScroll: true, preserveState: true });
        }
    };

    return (
        <div className={cn('grid content-start gap-2', className)} data-slot="image-field">
            <p id={`${id}-label`} className="text-sm font-medium">
                {label}
            </p>
            {!addOnly && (
                <div
                    className={cn(
                        'flex items-center justify-center overflow-hidden rounded-lg border bg-muted/40',
                        shape === 'square' ? 'aspect-square max-w-40' : 'aspect-video w-full',
                    )}
                >
                    {url ? (
                        <img src={url} alt="" className="size-full object-contain p-2" />
                    ) : (
                        <span className="flex flex-col items-center gap-1 p-3 text-center text-xs text-muted-foreground">
                            <Icon name="image-01" className="size-6" />
                            {t('Pengaturan.image.empty')}
                        </span>
                    )}
                </div>
            )}
            <div className="flex flex-wrap gap-2">
                <input
                    ref={input}
                    id={`${id}-file`}
                    type="file"
                    accept={accept.join(',')}
                    className="sr-only"
                    aria-labelledby={`${id}-label`}
                    aria-describedby={`${id}-hint${error ? ` ${id}-error` : ''}`}
                    disabled={busy}
                    onChange={(event) => {
                        const file = event.target.files?.[0];
                        if (file) {
                            upload(file);
                        }
                    }}
                />
                {(replaceable || !url) && (
                    <Button type="button" variant="outline" size="sm" disabled={busy} onClick={() => input.current?.click()}>
                        <Icon name="upload-04" />
                        {busy
                            ? t('Pengaturan.image.uploading')
                            : url && !addOnly
                              ? t('Pengaturan.image.replace')
                              : t('Pengaturan.image.upload')}
                    </Button>
                )}
                {url && removeUrl && (
                    <Button type="button" variant="ghost" size="sm" disabled={busy} onClick={() => void remove()}>
                        <Icon name="delete-02" />
                        {t('Pengaturan.image.remove')}
                    </Button>
                )}
            </div>
            {progress !== null && <Progress value={progress} className="h-1.5" />}
            <p id={`${id}-hint`} className={cn('text-xs text-muted-foreground', !replaceable && url && 'sr-only')}>
                {description ? <>{description} </> : null}
                {t('Pengaturan.image.hint', { size: sizeMb })}
            </p>
            {error && (
                <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
            {dialog}
        </div>
    );
}
