import type { ComponentProps, ReactNode } from 'react';

import { Icon, type IconName } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import { Art, type ArtSize } from './Art';

export interface EmptyStateProps extends Omit<ComponentProps<'div'>, 'title'> {
    title: ReactNode;
    description?: ReactNode;
    /** Hugeicons key; Rounded Bulk reads best here (e.g. "inbox:rounded-bulk"). Ignored when `art` is set. */
    icon?: IconName;
    /** Isometric art as an SVG string imported with `?raw` (see Art). */
    art?: string;
    artSize?: ArtSize;
    /** Buttons or links, e.g. `<Button>Tambah pendaftar</Button>`. */
    action?: ReactNode;
    /** Smaller spacing, e.g. inside a table or card. */
    compact?: boolean;
}

/**
 * "Nothing here yet" block: art or an icon, a title, a short explanation and an action.
 * D-070: the icon sits on the page in the muted text colour, with no tinted circle or square behind it.
 */
export function EmptyState({
    title,
    description,
    icon = 'inbox:rounded-bulk',
    art,
    artSize = 'md',
    action,
    compact = false,
    className,
    ...props
}: EmptyStateProps) {
    return (
        <div
            data-slot="empty-state"
            className={cn(
                'flex flex-col items-center justify-center gap-3 text-center text-balance',
                compact ? 'px-4 py-8' : 'px-4 py-12 sm:py-16',
                className,
            )}
            {...props}
        >
            {art ? (
                <Art svg={art} size={artSize} />
            ) : (
                <Icon name={icon} className={cn('text-muted-foreground', compact ? 'size-10' : 'size-12')} />
            )}
            <div className="flex max-w-md flex-col gap-1">
                <p className="text-base font-semibold text-foreground">{title}</p>
                {description && <div className="text-sm text-muted-foreground">{description}</div>}
            </div>
            {action && <div className="mt-2 flex flex-wrap items-center justify-center gap-2">{action}</div>}
        </div>
    );
}
