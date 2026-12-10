import { Fragment } from 'react';

import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { useT } from '@/lib/i18n';

export interface Crumb {
    label: string;
    url?: string;
}

/** Breadcrumbs of the registration pages; the last item is the current page (no link). */
export function PublicCrumbs({ items }: { items: Crumb[] }) {
    const t = useT();

    return (
        <Breadcrumb aria-label={t('App.breadcrumb')}>
            <BreadcrumbList>
                {items.map((item, index) => {
                    const last = index === items.length - 1;

                    return (
                        <Fragment key={`${index}-${item.label}`}>
                            {index > 0 && <BreadcrumbSeparator />}
                            <BreadcrumbItem>
                                {last || !item.url ? (
                                    <BreadcrumbPage>{item.label}</BreadcrumbPage>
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
