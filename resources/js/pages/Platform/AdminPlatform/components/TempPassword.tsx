import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { TemporaryPasswordFlash } from '../types';

/**
 * The temporary password after adding a Platform Admin or making a new password. It comes as a one-time flash
 * (never a page prop, so the browser history does not keep it) and is shown until the person closes it.
 */
export function TempPassword({ value }: { value: TemporaryPasswordFlash }) {
    const t = useT();
    const [open, setOpen] = useState(true);
    const [copied, setCopied] = useState(false);

    if (!open) {
        return null;
    }

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value.password);
            setCopied(true);
        } catch {
            setCopied(false);
        }
    };

    return (
        <section
            role="status"
            aria-labelledby="temporary-password-title"
            className="flex flex-col gap-3 rounded-xl border border-amber-500/30 bg-amber-50 p-5 text-amber-950 dark:bg-amber-950/40 dark:text-amber-100"
        >
            <h2 id="temporary-password-title" className="flex items-center gap-2 font-semibold">
                <Icon name="lock-key" className="size-5" aria-hidden />
                {t('AdminPlatform.temporaryPassword.title', [value.name])}
            </h2>
            <p className="text-sm">{t('AdminPlatform.temporaryPassword.body', [value.name])}</p>
            <div className="flex flex-wrap items-center gap-3">
                <code
                    data-temporary-password
                    className="rounded-md bg-background px-4 py-2 font-mono text-xl tracking-wider text-foreground"
                >
                    {value.password}
                </code>
                <Button type="button" variant="outline" onClick={copy}>
                    <Icon name={copied ? 'tick-02' : 'copy-01'} aria-hidden />
                    {copied ? t('AdminPlatform.temporaryPassword.copied') : t('AdminPlatform.temporaryPassword.copy')}
                </Button>
            </div>
            <div>
                <Button type="button" onClick={() => setOpen(false)}>
                    {t('AdminPlatform.temporaryPassword.done')}
                </Button>
            </div>
        </section>
    );
}
