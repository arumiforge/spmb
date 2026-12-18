import type { ReactNode } from 'react';

import { Icon, type IconName } from '@/icons/Icon';
import { cn } from '@/lib/utils';

type Tone = 'error' | 'warning' | 'success' | 'info';

const tones: Record<Tone, { icon: IconName; className: string }> = {
    error: { icon: 'alert-circle', className: 'border-destructive/30 bg-destructive/5 text-destructive' },
    warning: {
        icon: 'alert-02',
        className: 'border-amber-500/30 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200',
    },
    success: {
        icon: 'checkmark-circle-02',
        className: 'border-emerald-500/30 bg-emerald-50 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200',
    },
    info: { icon: 'information-circle', className: 'border-border bg-muted/50 text-foreground' },
};

/**
 * A message inside a form or card (wrong password, expired step). One-time page messages go to the Toaster
 * instead. Plain border all round and the icon in the text colour (D-070).
 */
export function Notice({
    tone = 'info',
    children,
    className,
}: {
    tone?: Tone;
    children: ReactNode;
    className?: string;
}) {
    const { icon, className: toneClass } = tones[tone];

    return (
        <div
            role={tone === 'error' || tone === 'warning' ? 'alert' : 'status'}
            className={cn('flex items-start gap-3 rounded-md border px-3 py-2.5 text-sm', toneClass, className)}
        >
            <Icon name={icon} className="mt-0.5 size-4" />
            <div className="min-w-0 flex-1">{children}</div>
        </div>
    );
}
