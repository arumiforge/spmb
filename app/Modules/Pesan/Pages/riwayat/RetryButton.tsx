import { router } from '@inertiajs/react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { MessageRow } from './types';

/** "Kirim ulang" on a failed message; `extra` adds fields to the POST (the Pesan tab sends `dari=pendaftar`). */
export function RetryButton({ row, extra = {} }: { row: MessageRow; extra?: Record<string, string> }) {
    const t = useT();
    const [busy, setBusy] = useState(false);

    if (row.retryUrl === null) return null;
    const url = row.retryUrl;

    return (
        <Button
            size="sm"
            variant="outline"
            disabled={busy}
            aria-label={t('Pesan.retryFor', [row.name])}
            onClick={() => {
                setBusy(true);
                router.post(url, extra, { preserveScroll: true, onFinish: () => setBusy(false) });
            }}
        >
            <Icon name={busy ? 'loading' : 'repeat'} className={busy ? 'animate-spin' : undefined} />
            {t('Pesan.retry')}
        </Button>
    );
}
