import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/**
 * The temporary password, shown once: it is copied into this component and wiped from the page props in the
 * browser history, so the back button does not show it again.
 */
export function TempPassword({ password, name }: { password: string; name: string }) {
    const t = useT();
    const [value] = useState(password);

    useEffect(() => {
        router.replaceProp('tempPassword', null);
    }, []);

    const copy = async () => {
        await navigator.clipboard?.writeText(value);
        toast.success(t('Pengguna.tempCopied'));
    };

    return (
        <div
            role="status"
            className="flex flex-col gap-3 rounded-xl border border-amber-500/30 bg-amber-50 p-5 text-amber-950 dark:bg-amber-950/40 dark:text-amber-100"
        >
            <h2 className="flex items-center gap-2 font-semibold">
                <Icon name="lock-key" className="size-5" />
                {t('Pengguna.tempTitle')}
            </h2>
            <p className="text-sm">{t('Pengguna.tempText', [name])}</p>
            <div className="flex flex-wrap items-center gap-3">
                <code
                    data-temp-password
                    className="rounded-md bg-background px-4 py-2 font-mono text-xl tracking-wider text-foreground"
                >
                    {value}
                </code>
                <Button type="button" variant="outline" onClick={copy}>
                    <Icon name="copy-01" />
                    {t('App.copy')}
                </Button>
            </div>
        </div>
    );
}
