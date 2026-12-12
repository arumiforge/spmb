import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/**
 * The private link made a moment ago (D-034): only its hash is stored, so it is shown once. It is copied into
 * this component and wiped from the page props in the browser history, so the back button does not show it.
 */
export function NewPrivateLink({ url, whatsapp }: { url: string; whatsapp: string | null }) {
    const t = useT();
    const [link] = useState({ url, whatsapp });

    useEffect(() => {
        router.replaceProp('privateLink', null);
    }, []);

    const copy = async () => {
        await navigator.clipboard?.writeText(link.url);
        toast.success(t('Pendaftar.privateLink.copied'));
    };

    return (
        <section
            role="status"
            aria-labelledby="tautan-baru-judul"
            className="flex flex-col gap-3 rounded-xl border border-emerald-500/30 bg-emerald-50 p-5 text-emerald-950 dark:bg-emerald-950/40 dark:text-emerald-100"
        >
            <h2 id="tautan-baru-judul" className="flex items-center gap-2 font-semibold">
                <Icon name="link-01" className="size-5" />
                {t('Pendaftar.privateLink.title')}
            </h2>
            <p className="text-sm">{t('Pendaftar.privateLink.text')}</p>
            <code
                data-private-link
                dir="ltr"
                className="rounded-md bg-background px-3 py-2 font-mono text-sm break-all text-foreground"
            >
                {link.url}
            </code>
            <div className="flex flex-wrap gap-2">
                <Button type="button" variant="outline" onClick={copy}>
                    <Icon name="copy-01" />
                    {t('Pendaftar.privateLink.copy')}
                </Button>
                {link.whatsapp && (
                    <Button asChild>
                        <a href={link.whatsapp} target="_blank" rel="noopener noreferrer">
                            <Icon name="whatsapp" />
                            {t('Pendaftar.privateLink.send')}
                        </a>
                    </Button>
                )}
            </div>
        </section>
    );
}
