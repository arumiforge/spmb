import { usePage } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import type { SiteChrome } from './types';

/** School logo + short name (white label); the landscape logo replaces both when the school set one. */
export function SchoolBrand({
    site,
    className,
    wide = true,
}: {
    site: SiteChrome;
    className?: string;
    wide?: boolean;
}) {
    const { school, urls } = usePage<SharedProps>().props;

    return (
        <a href={urls.home} className={cn('flex min-w-0 items-center gap-2.5', className)}>
            {wide && site.logoWide ? (
                <>
                    <img
                        src={site.logoWide.light}
                        alt={school.name}
                        className="h-10 w-auto max-w-[60vw] object-contain sm:h-12 dark:hidden"
                    />
                    <img
                        src={site.logoWide.dark}
                        alt={school.name}
                        className="hidden h-10 w-auto max-w-[60vw] object-contain sm:h-12 dark:block"
                    />
                </>
            ) : (
                <>
                    {school.logo ? (
                        <img src={school.logo} alt="" className="size-10 shrink-0 object-contain" />
                    ) : (
                        <Icon name="school" className="size-9 shrink-0 text-primary" />
                    )}
                    <span className="truncate text-lg font-semibold">{school.shortName || school.name}</span>
                </>
            )}
        </a>
    );
}
