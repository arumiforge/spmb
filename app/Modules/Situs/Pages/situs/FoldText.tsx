import { useId, useState } from 'react';

import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { isLongText } from './logic';
import { useHydrated } from './text';

/**
 * School-typed text (wave or document description) with its line breaks, folded behind "Lihat selengkapnya"
 * when long (D-088). The server renders it open, so it reads in full without JavaScript; the browser folds it.
 */
export function FoldText({ text, className }: { text: string; className?: string }) {
    const t = useT();
    const id = useId();
    const hydrated = useHydrated();
    const [open, setOpen] = useState(false);
    const long = isLongText(text);
    const folded = hydrated && long && !open;

    return (
        <div className={className}>
            <p id={id} className={cn('text-sm whitespace-pre-line text-muted-foreground', folded && 'line-clamp-3')}>
                <bdi>{text}</bdi>
            </p>
            {hydrated && long && (
                <button
                    type="button"
                    aria-expanded={open}
                    aria-controls={id}
                    onClick={() => setOpen((value) => !value)}
                    className="mt-1 inline-flex items-center gap-1 rounded-sm text-sm font-medium text-primary hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    {open ? t('App.readLess') : t('App.readMore')}
                    <Icon name={open ? 'arrow-up-01-round' : 'arrow-down-01-round'} className="size-4" />
                </button>
            )}
        </div>
    );
}
