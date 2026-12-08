import { Head, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

/**
 * "Sedang diperbarui": shown by the pages the new database replaced (overhaul stage 3) until their React
 * page arrives in a later stage (App\Controllers\Diperbarui). Self-contained like the error page.
 */
export default function UpdatingPage() {
    const { auth, urls } = usePage<PageProps>().props;
    const t = useT();
    const staff = auth.user !== null;

    return (
        <main className="flex min-h-svh items-center justify-center bg-background px-4 py-10">
            <Head title={t('App.updatingTitle')} />
            <div className="flex max-w-md flex-col items-center gap-4 text-center">
                <Icon name="wrench-01:rounded-bulk" className="size-16 text-primary" />
                <h1 className="text-2xl font-semibold tracking-tight">{t('App.updatingTitle')}</h1>
                <p className="text-muted-foreground">{t(staff ? 'App.updatingStaff' : 'App.updatingText')}</p>
                <div className="mt-2 flex flex-wrap justify-center gap-2">
                    <Button asChild>
                        <a href={staff ? urls.dashboard : urls.home}>
                            <Icon name="home-01" />
                            {t(staff ? 'App.backDashboard' : 'App.backHome')}
                        </a>
                    </Button>
                </div>
            </div>
        </main>
    );
}
