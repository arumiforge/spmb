import { router } from '@inertiajs/react';
import { useRef, useState, type ChangeEvent } from 'react';

import { formatBytes, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { DocumentOptions, DocumentTypeRow } from './types';

/**
 * The example file of one document type: upload, replace, download (staff only) and remove. The browser checks
 * the type and size first for a quick answer; the server checks the content again (ContohDokumenController).
 */
export function TemplateControls({ type, options }: { type: DocumentTypeRow; options: DocumentOptions }) {
    const t = useT();
    const input = useRef<HTMLInputElement>(null);
    const [error, setError] = useState<string | null>(null);
    const [uploading, setUploading] = useState(false);
    const { confirm, dialog } = useConfirm();
    const types = options.templateExtensions.map((extension) => extension.toUpperCase()).join(', ');
    const maxBytes = options.templateMaxKb * 1024;
    const errorId = `contoh-${type.id}-masalah`;

    const choose = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) return;

        const extension = file.name.split('.').pop()?.toLowerCase() ?? '';

        if (!options.templateExtensions.includes(extension)) {
            setError(t('PengaturanNomorDokumen.template.typeClient', { types }));
            return;
        }

        if (file.size > maxBytes) {
            setError(t('PengaturanNomorDokumen.template.sizeClient', { size: formatBytes(maxBytes) }));
            return;
        }

        setError(null);
        router.post(
            type.urls.templateUpload,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setUploading(true),
                onFinish: () => setUploading(false),
                onError: (errors) => setError(errors.file ?? Object.values(errors)[0] ?? null),
            },
        );
    };

    const remove = async () => {
        const sure = await confirm({
            title: t('PengaturanNomorDokumen.template.removeTitle', { name: type.name }),
            description: t('PengaturanNomorDokumen.template.removeBody'),
            confirmLabel: t('PengaturanNomorDokumen.template.remove'),
            tone: 'destructive',
        });

        if (sure) {
            router.delete(type.urls.templateRemove, { preserveScroll: true });
        }
    };

    return (
        <div className="flex flex-col gap-2">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                <Icon name="file-attachment" className="size-4 shrink-0 text-muted-foreground" />
                <span className="text-muted-foreground">{t('PengaturanNomorDokumen.template.label')}:</span>
                {type.templatePath ? (
                    <>
                        <span className="min-w-0 font-medium break-all">{type.templateName ?? type.templatePath}</span>
                        <span className="text-muted-foreground">
                            (
                            {t(
                                type.templateEnabled
                                    ? 'PengaturanNomorDokumen.template.shown'
                                    : 'PengaturanNomorDokumen.template.hidden',
                            )}
                            )
                        </span>
                    </>
                ) : (
                    <span>{t('PengaturanNomorDokumen.template.none')}</span>
                )}
            </div>
            <div className="flex flex-wrap gap-2">
                <input
                    ref={input}
                    type="file"
                    className="sr-only"
                    tabIndex={-1}
                    aria-hidden="true"
                    accept={options.templateExtensions.map((extension) => `.${extension}`).join(',')}
                    onChange={choose}
                />
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={uploading}
                    aria-describedby={error ? errorId : undefined}
                    onClick={() => input.current?.click()}
                >
                    <Icon
                        name={uploading ? 'loading' : 'upload-04'}
                        className={uploading ? 'animate-spin' : undefined}
                    />
                    {uploading
                        ? t('PengaturanNomorDokumen.template.uploading')
                        : t(
                              type.templatePath
                                  ? 'PengaturanNomorDokumen.template.replace'
                                  : 'PengaturanNomorDokumen.template.upload',
                          )}
                    <span className="sr-only">: {type.name}</span>
                </Button>
                {type.urls.templateDownload ? (
                    <Button asChild size="sm" variant="ghost">
                        <a href={type.urls.templateDownload} download>
                            <Icon name="download-04" />
                            {t('PengaturanNomorDokumen.template.download')}
                            <span className="sr-only">: {type.name}</span>
                        </a>
                    </Button>
                ) : null}
                {type.templatePath ? (
                    <Button type="button" size="sm" variant="ghost" className="text-destructive" onClick={remove}>
                        <Icon name="delete-02" />
                        {t('PengaturanNomorDokumen.template.remove')}
                        <span className="sr-only">: {type.name}</span>
                    </Button>
                ) : null}
            </div>
            <p className="text-xs text-muted-foreground">
                {t('PengaturanNomorDokumen.template.hint', { types, size: formatBytes(maxBytes) })}
            </p>
            {error ? (
                <p id={errorId} role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            ) : null}
            {dialog}
        </div>
    );
}
