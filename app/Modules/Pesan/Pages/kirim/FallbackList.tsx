import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { Fallback } from './types';

/**
 * Without a WhatsApp provider (D-125 step 1, D-139): every recipient, twenty a page, each with a button that opens
 * WhatsApp with the message already filled in.
 */
export function FallbackList({ fallback, onPage }: { fallback: Fallback; onPage: (page: number) => void }) {
    const t = useT();

    return (
        <section className="flex flex-col gap-3" aria-labelledby="pesan-siap-kirim">
            <div className="flex flex-col gap-1">
                <h3 id="pesan-siap-kirim" className="font-medium">
                    {t('Pesan.fallbackTitle')}
                </h3>
                <p className="text-sm text-muted-foreground">{t('Pesan.fallbackIntro')}</p>
            </div>
            <ul className="flex flex-col divide-y rounded-md border" data-slot="fallback">
                {fallback.data.map((row) => (
                    <li key={row.id} className="flex flex-wrap items-center justify-between gap-2 p-3">
                        <span className="flex min-w-0 flex-col gap-0.5">
                            <span className="font-medium break-words">{row.name}</span>
                            <span className="text-sm text-muted-foreground">
                                {row.number}
                                {row.phone ? ` · ${row.phone}` : ''}
                            </span>
                        </span>
                        {row.url ? (
                            <Button asChild size="sm" variant="outline">
                                <a
                                    href={row.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label={t('Pesan.openWhatsAppFor', [row.name])}
                                >
                                    <Icon name="whatsapp" />
                                    {t('Pesan.openWhatsApp')}
                                </a>
                            </Button>
                        ) : (
                            <span className="text-sm text-amber-800 dark:text-amber-200">{t('Pesan.noNumber')}</span>
                        )}
                    </li>
                ))}
            </ul>
            {fallback.lastPage > 1 && (
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={fallback.page <= 1}
                        onClick={() => onPage(fallback.page - 1)}
                    >
                        {t('Pesan.prevPage')}
                    </Button>
                    <span className="text-sm text-muted-foreground">
                        {t('Pesan.page', [fallback.page, fallback.lastPage])}
                    </span>
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={fallback.page >= fallback.lastPage}
                        onClick={() => onPage(fallback.page + 1)}
                    >
                        {t('Pesan.nextPage')}
                    </Button>
                </div>
            )}
        </section>
    );
}
