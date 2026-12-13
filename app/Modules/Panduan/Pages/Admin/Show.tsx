import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { GuideReader } from '../panduan/GuideReader';
import type { PanduanAdminShowProps } from './types';

/**
 * Dashboard → Panduan → <peran> (D-097): one staff guide with its contents list and an in-page search, shared with
 * the public guide page (panduan/GuideReader), plus links to the other guides this user may read. The title,
 * description and breadcrumbs come from the layout.
 */
export default function Show() {
    const { guide, others, links } = usePage<PanduanAdminShowProps>().props;
    const t = useT();

    const aside = (
        <nav aria-labelledby="panduan-lain" data-testid="guide-others">
            <h2 id="panduan-lain" className="mb-2 px-3 text-sm font-semibold text-muted-foreground">
                {t('Panduan.otherGuides')}
            </h2>
            <ul className="flex flex-col gap-0.5">
                {others.map((other) => (
                    <li key={other.slug}>
                        <Link
                            href={other.url}
                            className="flex min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-primary outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            <Icon name="book-open-01" className="size-4 shrink-0" />
                            <bdi>{other.title}</bdi>
                        </Link>
                    </li>
                ))}
                <li>
                    <Link
                        href={links.index}
                        className="flex min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-sm text-muted-foreground outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <Icon name="menu-01" className="size-4 shrink-0" />
                        {t('Panduan.allGuides')}
                    </Link>
                </li>
            </ul>
        </nav>
    );

    return (
        <GuideReader
            sections={guide.sections}
            intro={guide.intro}
            aside={aside}
            stickyClassName="lg:top-20 lg:max-h-[calc(100dvh-6rem)]"
        />
    );
}

Show.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
