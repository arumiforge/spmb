import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AdminBreadcrumbs } from '@/components/admin/AdminBreadcrumbs';
import { AppSidebar } from '@/components/admin/AppSidebar';
import { SupportBanner } from '@/components/admin/SupportBanner';
import { shellText } from '@/components/admin/text';
import { ThemeToggle } from '@/components/admin/ThemeToggle';
import { UserMenu } from '@/components/admin/UserMenu';
import { SubscriptionBanner } from '@/components/billing/SubscriptionBanner';
import { Separator } from '@/components/ui/separator';
import { Toaster } from '@/components/spmb/Toaster';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import { useDocumentLanguage } from '@/lib/locale';
import type { Breadcrumb, SharedProps } from '@/types';

/** Page props the shell reads, like the old PHP admin layout: title, subtitle and breadcrumbs. */
export type AdminPageProps = SharedProps & {
    title?: string;
    description?: string;
    breadcrumbs?: Breadcrumb[];
};

type AdminLayoutProps = {
    children: ReactNode;
    /** Overrides the `title` page prop. */
    title?: string;
    /** Overrides the `description` page prop. */
    description?: string;
    /** Buttons next to the page title. */
    actions?: ReactNode;
};

/**
 * Admin shell (shadcn studio dashboard-shell + dashboard-sidebar + dashboard-header): sidebar from the
 * `menu` prop that collapses to icons on desktop and becomes a sheet on phones (D-137), header with
 * breadcrumbs, theme toggle and account menu, full-width content with the page title.
 *
 * Convention: pages use it as a persistent layout, so the sidebar keeps its state between visits:
 *
 *   Page.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
 *
 * The title, description and breadcrumbs come from the page props the controller sends
 * (`title`, `description`, `breadcrumbs`; the last breadcrumb is the current page).
 */
export default function AdminLayout({ children, title, description, actions }: AdminLayoutProps) {
    const props = usePage<AdminPageProps>().props;
    useDocumentLanguage();
    const pageTitle = title ?? props.title;
    const pageDescription = description ?? props.description;
    const breadcrumbs = props.breadcrumbs ?? (pageTitle ? [{ label: pageTitle }] : []);

    return (
        <SidebarProvider>
            {pageTitle && <Head title={pageTitle} />}
            <a
                href="#isi"
                className="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-background focus:px-4 focus:py-2 focus:shadow"
            >
                {shellText.skipToContent}
            </a>
            <AppSidebar />
            <SidebarInset>
                <header className="sticky top-0 z-40 border-b bg-card">
                    <SupportBanner />
                    {/* R9 subscription banner (D-232) */}
                    <SubscriptionBanner />
                    {/* R9 subscription banner end */}
                    <div className="flex h-14 items-center justify-between gap-3 px-3 sm:px-6">
                        <div className="flex min-w-0 items-center gap-2 sm:gap-3">
                            <SidebarTrigger label={shellText.toggleMenu} />
                            <Separator orientation="vertical" className="hidden h-4! sm:block" />
                            <AdminBreadcrumbs items={breadcrumbs} />
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <ThemeToggle />
                            <UserMenu />
                        </div>
                    </div>
                </header>
                <main id="isi" className="flex w-full flex-1 flex-col gap-6 p-4 sm:p-6">
                    {(pageTitle || actions) && (
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div className="min-w-0">
                                {pageTitle && <h1 className="text-2xl font-semibold tracking-tight">{pageTitle}</h1>}
                                {pageDescription && <p className="mt-1 text-muted-foreground">{pageDescription}</p>}
                            </div>
                            {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
                        </div>
                    )}
                    {children}
                </main>
                <footer className="px-4 pb-4 text-xs text-muted-foreground sm:px-6">{shellText.developedBy}</footer>
            </SidebarInset>
            <Toaster />
        </SidebarProvider>
    );
}
