import { usePage } from '@inertiajs/react';
import { useEffect, useId, useRef, useState, type DragEvent, type KeyboardEvent, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { checkFile, describeAccept, fileKey, formatBytes } from './file-rules';
import { useKitText } from './kit-text';

export interface FileDropProps {
    /** Chosen files (controlled). Single mode keeps at most one. Works as a react-hook-form field value. */
    value?: File[];
    onChange?: (files: File[]) => void;
    onBlur?: () => void;
    multiple?: boolean;
    /** MIME types, `image/*` or extensions: ['image/jpeg', 'image/png', 'application/pdf']. */
    accept?: string[];
    /** Largest size in bytes, e.g. 2 * 1024 * 1024. */
    maxSize?: number;
    /** Most files in multiple mode. */
    maxFiles?: number;
    /** Upload progress 0–100 (Inertia's onProgress percentage); hidden when null or undefined. */
    progress?: number | null;
    disabled?: boolean;
    id?: string;
    name?: string;
    /** Main text inside the drop area. */
    label?: ReactNode;
    /** Extra hint under the generated type and size hint. */
    hint?: ReactNode;
    className?: string;
    'aria-describedby'?: string;
    'aria-invalid'?: boolean | 'true' | 'false';
}

const numberLocales = { id: 'id-ID', en: 'en-GB', ar: 'ar-u-nu-latn' } as const;

function ImagePreview({ file }: { file: File }) {
    const ref = useRef<HTMLImageElement>(null);

    useEffect(() => {
        if (typeof URL.createObjectURL !== 'function' || !ref.current) {
            return;
        }
        const url = URL.createObjectURL(file);
        ref.current.src = url;

        return () => URL.revokeObjectURL(url);
    }, [file]);

    return <img ref={ref} alt="" className="size-10 shrink-0 rounded-md border object-cover" />;
}

/**
 * Drop area plus file picker (no extra library): drag and drop or click / Enter / Space, accept list and size
 * limit with friendly messages, image previews, a list with remove buttons and an optional progress bar.
 */
export function FileDrop({
    value,
    onChange,
    onBlur,
    multiple = false,
    accept = [],
    maxSize,
    maxFiles,
    progress,
    disabled = false,
    id,
    name,
    label,
    hint,
    className,
    'aria-describedby': describedBy,
    'aria-invalid': invalid,
}: FileDropProps) {
    const k = useKitText();
    const { locale } = usePage<SharedProps>().props;
    const numberLocale = numberLocales[locale ?? 'id'] ?? 'id-ID';
    const [inner, setInner] = useState<File[]>([]);
    const [problems, setProblems] = useState<string[]>([]);
    const [dragging, setDragging] = useState(false);
    const inputRef = useRef<HTMLInputElement>(null);
    const autoId = useId();
    const zoneId = id ?? `${autoId}-zone`;
    const hintId = `${autoId}-hint`;
    const errorId = `${autoId}-errors`;
    const files = value ?? inner;
    const types = describeAccept(accept, k('file.or'));
    const size = (bytes: number) => formatBytes(bytes, numberLocale);

    const update = (next: File[]) => {
        if (value === undefined) {
            setInner(next);
        }
        onChange?.(next);
    };

    const add = (picked: File[]) => {
        const messages: string[] = [];
        const valid: File[] = [];

        for (const file of picked) {
            const problem = checkFile(file, accept, maxSize);
            if (problem?.kind === 'type') {
                messages.push(k('file.wrongType', { name: file.name, types }));
            } else if (problem?.kind === 'size') {
                messages.push(k('file.tooBig', { name: file.name, size: size(file.size), max: size(maxSize ?? 0) }));
            } else {
                valid.push(file);
            }
        }

        let next: File[];
        if (!multiple) {
            next = valid.length > 0 ? [valid[0] as File] : files;
        } else {
            const known = new Set(files.map(fileKey));
            const fresh = valid.filter((file) => !known.has(fileKey(file)));
            next = fresh.length > 0 ? [...files, ...fresh] : files;
            if (maxFiles !== undefined && next.length > maxFiles) {
                next = next.slice(0, maxFiles);
                messages.push(k('file.tooMany', { count: maxFiles }));
            }
        }

        setProblems(messages);
        if (next !== files) {
            update(next);
        }
    };

    const remove = (file: File) => {
        setProblems([]);
        update(files.filter((item) => item !== file));
    };

    const open = () => {
        if (!disabled) {
            inputRef.current?.click();
        }
    };

    const onKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            open();
        }
    };

    const onDrop = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault();
        setDragging(false);
        if (!disabled) {
            add(Array.from(event.dataTransfer.files));
        }
    };

    const hints = [
        types && k('file.hintTypes', { types }),
        maxSize !== undefined && k('file.hintSize', { size: size(maxSize) }),
        multiple && maxFiles !== undefined && k('file.hintCount', { count: maxFiles }),
    ].filter(Boolean);

    return (
        <div data-slot="file-drop" className={cn('flex flex-col gap-3', className)}>
            <div
                id={zoneId}
                role="button"
                tabIndex={disabled ? -1 : 0}
                aria-disabled={disabled || undefined}
                aria-invalid={invalid}
                aria-describedby={[describedBy, hintId, problems.length > 0 ? errorId : null].filter(Boolean).join(' ')}
                data-dragging={dragging || undefined}
                onClick={open}
                onKeyDown={onKeyDown}
                onBlur={onBlur}
                onDragOver={(event) => {
                    event.preventDefault();
                    if (!disabled) setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={onDrop}
                className={cn(
                    'flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-input px-4 py-8 text-center transition-colors outline-none hover:bg-accent/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                    'data-[dragging]:border-primary data-[dragging]:bg-primary/5',
                    'aria-disabled:cursor-not-allowed aria-disabled:opacity-50 aria-invalid:border-destructive',
                )}
            >
                <Icon name="cloud-upload:rounded-bulk" className="size-10 text-muted-foreground" />
                <span className="text-sm font-medium">{label ?? k('file.drop')}</span>
                <span id={hintId} className="text-xs text-muted-foreground">
                    {hints.join(' ')}
                    {hint && <> {hint}</>}
                </span>
            </div>
            <input
                ref={inputRef}
                type="file"
                name={name}
                className="sr-only"
                tabIndex={-1}
                aria-hidden="true"
                accept={accept.join(',') || undefined}
                multiple={multiple}
                disabled={disabled}
                onChange={(event) => {
                    add(Array.from(event.target.files ?? []));
                    event.target.value = '';
                }}
            />

            {problems.length > 0 && (
                <ul id={errorId} role="alert" className="flex flex-col gap-1 text-sm text-destructive">
                    {problems.map((problem) => (
                        <li key={problem} className="flex items-start gap-2">
                            <Icon name="alert-circle" className="mt-0.5 size-4" />
                            <span>{problem}</span>
                        </li>
                    ))}
                </ul>
            )}

            {progress !== null && progress !== undefined && (
                <div className="flex flex-col gap-1">
                    <Progress value={progress} aria-label={k('file.uploading', { percent: Math.round(progress) })} />
                    <span className="text-xs text-muted-foreground">
                        {k('file.uploading', { percent: Math.round(progress) })}
                    </span>
                </div>
            )}

            {files.length > 0 && (
                <ul aria-label={k('file.list')} className="flex flex-col gap-2">
                    {files.map((file) => (
                        <li key={fileKey(file)} className="flex items-center gap-3 rounded-md border px-3 py-2">
                            {file.type.startsWith('image/') ? (
                                <ImagePreview file={file} />
                            ) : (
                                <Icon name="file-01" className="size-6 shrink-0 text-muted-foreground" />
                            )}
                            <span className="flex min-w-0 flex-1 flex-col">
                                <span className="truncate text-sm font-medium">{file.name}</span>
                                <span className="text-xs text-muted-foreground">{size(file.size)}</span>
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                disabled={disabled}
                                onClick={() => remove(file)}
                                aria-label={k('file.remove', { name: file.name })}
                            >
                                <Icon name="delete-02" />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
