import type { ReactNode } from 'react';

import { Icon, type IconName } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import type { RegistrationBanner } from './types';

const tones: Record<RegistrationBanner['state'], { icon: IconName; className: string }> = {
    open: {
        icon: 'checkmark-circle-02',
        className:
            'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100',
    },
    offline: {
        icon: 'information-circle',
        className: 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-100',
    },
    upcoming: {
        icon: 'clock-01',
        className:
            'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-100',
    },
    closed: { icon: 'information-circle', className: 'border-border bg-muted/60 text-foreground' },
};

/**
 * The registration state sentence (open, offline, upcoming, closed) as a tinted notice with a plain border all
 * round (no side stripe, D-070); `action` holds a button such as "Daftar Sekarang".
 */
export function RegistrationNotice({
    banner,
    action,
    className,
}: {
    banner: RegistrationBanner;
    action?: ReactNode;
    className?: string;
}) {
    const tone = tones[banner.state] ?? tones.closed;

    return (
        <div
            role="status"
            data-state={banner.state}
            data-testid="registration-notice"
            className={cn(
                'flex flex-col gap-3 rounded-xl border px-4 py-3 sm:flex-row sm:items-center sm:justify-between',
                tone.className,
                className,
            )}
        >
            <p className="flex items-start gap-3 font-medium">
                <Icon name={tone.icon} className="mt-0.5 size-5" />
                <span>{banner.text}</span>
            </p>
            {action && <div className="shrink-0">{action}</div>}
        </div>
    );
}
