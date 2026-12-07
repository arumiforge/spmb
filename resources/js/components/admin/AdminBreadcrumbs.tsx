import { Fragment } from 'react';

import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import type { Breadcrumb as Crumb } from '@/types';

import { shellText } from './text';

/** Breadcrumbs from the page prop; the last one is the current page (no link). Phones show only that one. */
export function AdminBreadcrumbs({ items }: { items: Crumb[] }) {
    if (items.length === 0) {
        return null;
    }

    return (
        <Breadcrumb aria-label={shellText.breadcrumb} className="min-w-0">
            <BreadcrumbList className="flex-nowrap">
                {items.map((item, index) => {
                    const last = index === items.length - 1;

                    return (
                        <Fragment key={`${index}-${item.label}`}>
                            {index > 0 && <BreadcrumbSeparator className="hidden sm:block" />}
                            <BreadcrumbItem className={last ? 'min-w-0' : 'hidden sm:inline-flex'}>
                                {last || !item.url ? (
                                    <BreadcrumbPage className={last ? 'truncate' : undefined}>
                                        {item.label}
                                    </BreadcrumbPage>
                                ) : (
                                    <BreadcrumbLink href={item.url}>{item.label}</BreadcrumbLink>
                                )}
                            </BreadcrumbItem>
                        </Fragment>
                    );
                })}
            </BreadcrumbList>
        </Breadcrumb>
    );
}
