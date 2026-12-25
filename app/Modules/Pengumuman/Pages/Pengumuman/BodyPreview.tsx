import { useState } from 'react';
import { useFormContext } from 'react-hook-form';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { requestJson } from '@modules/Pendaftaran/Pages/components/api';

import { bodyClass } from './body';

type Preview = { state: 'closed' | 'loading' | 'failed' } | { state: 'done'; title: string; html: string };

/** "Lihat pratinjau": the Indonesian text as the website will show it, made by the server's own renderer. */
export function BodyPreview({ url }: { url: string }) {
    const t = useT();
    const { getValues } = useFormContext();
    const [preview, setPreview] = useState<Preview>({ state: 'closed' });

    const load = async () => {
        const title = String(getValues('title.id') ?? '');
        setPreview({ state: 'loading' });
        const { status, data } = await requestJson<{ html: string }>('POST', url, {
            body: String(getValues('body.id') ?? ''),
        });
        setPreview(status === 200 && data ? { state: 'done', title, html: data.html } : { state: 'failed' });
    };

    return (
        <div className="flex flex-col gap-3">
            <Button
                type="button"
                variant="outline"
                className="h-11 self-start sm:h-9"
                disabled={preview.state === 'loading'}
                onClick={() => void load()}
            >
                <Icon name="view" aria-hidden />
                {t(preview.state === 'done' ? 'Pengumuman.preview.update' : 'Pengumuman.preview.show')}
            </Button>
            <div aria-live="polite">
                {preview.state === 'loading' && (
                    <p className="text-sm text-muted-foreground">{t('Pengumuman.preview.loading')}</p>
                )}
                {preview.state === 'failed' && (
                    <p className="text-sm text-destructive">{t('Pengumuman.preview.failed')}</p>
                )}
                {preview.state === 'done' && (
                    <section
                        aria-label={t('Pengumuman.preview.title')}
                        className="flex min-w-0 flex-col gap-3 rounded-lg border p-4 sm:p-6"
                        data-testid="pratinjau"
                    >
                        <p className="text-sm text-muted-foreground">{t('Pengumuman.preview.intro')}</p>
                        {preview.title.trim() !== '' && (
                            <p className="text-xl font-bold tracking-tight wrap-anywhere">{preview.title}</p>
                        )}
                        {preview.html === '' ? (
                            <p className="text-sm text-muted-foreground">{t('Pengumuman.preview.empty')}</p>
                        ) : (
                            <div className={bodyClass} dangerouslySetInnerHTML={{ __html: preview.html }} />
                        )}
                    </section>
                )}
            </div>
        </div>
    );
}
