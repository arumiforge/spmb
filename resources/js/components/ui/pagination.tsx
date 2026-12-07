import type { ComponentProps } from 'react';

import { buttonVariants, type Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

/** shadcn/ui pagination (MIT) with Hugeicons arrows mirrored in RTL and labels passed in by the caller. */
function Pagination({ className, ...props }: ComponentProps<'nav'>) {
    return <nav data-slot="pagination" className={cn('flex', className)} {...props} />;
}

function PaginationContent({ className, ...props }: ComponentProps<'ul'>) {
    return (
        <ul data-slot="pagination-content" className={cn('flex flex-row items-center gap-1', className)} {...props} />
    );
}

function PaginationItem(props: ComponentProps<'li'>) {
    return <li data-slot="pagination-item" {...props} />;
}

type PaginationLinkProps = {
    isActive?: boolean;
    disabled?: boolean;
} & Pick<ComponentProps<typeof Button>, 'size'> &
    ComponentProps<'a'>;

function PaginationLink({ className, isActive, disabled, size = 'icon', href, ...props }: PaginationLinkProps) {
    return (
        <a
            aria-current={isActive ? 'page' : undefined}
            aria-disabled={disabled || undefined}
            href={disabled ? undefined : href}
            data-slot="pagination-link"
            data-active={isActive}
            className={cn(
                buttonVariants({ variant: isActive ? 'outline' : 'ghost', size }),
                disabled && 'pointer-events-none opacity-50',
                className,
            )}
            {...props}
        />
    );
}

function PaginationPrevious({ className, label, ...props }: ComponentProps<typeof PaginationLink> & { label: string }) {
    return (
        <PaginationLink
            aria-label={label}
            size="default"
            className={cn('gap-1 px-2.5 sm:ps-2.5', className)}
            {...props}
        >
            <Icon name="arrow-left-01-round" flipRtl />
            <span className="hidden sm:block">{label}</span>
        </PaginationLink>
    );
}

function PaginationNext({ className, label, ...props }: ComponentProps<typeof PaginationLink> & { label: string }) {
    return (
        <PaginationLink
            aria-label={label}
            size="default"
            className={cn('gap-1 px-2.5 sm:pe-2.5', className)}
            {...props}
        >
            <span className="hidden sm:block">{label}</span>
            <Icon name="arrow-right-01-round" flipRtl />
        </PaginationLink>
    );
}

function PaginationEllipsis({ className, ...props }: ComponentProps<'span'>) {
    return (
        <span
            aria-hidden
            data-slot="pagination-ellipsis"
            className={cn('flex size-9 items-center justify-center', className)}
            {...props}
        >
            <Icon name="more-horizontal" className="size-4" />
        </span>
    );
}

export {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
};
