import { Head, usePage } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

type DashboardProps = PageProps<{
    greeting: string;
    stats: { label: string; value: number }[];
}>;

/**
 * Placeholder dashboard (overhaul stage 1): proves the Inertia path end to end — props, shared props,
 * translations and icons. Stage 2 wraps it in the AdminLayout; stage 8 fills in the real dashboard.
 */
export default function Dashboard() {
    const { greeting, stats, school, auth } = usePage<DashboardProps>().props;
    const t = useT();

    return (
        <>
            <Head title={t('App.dashboard')} />
            <main className="mx-auto flex min-h-svh w-full max-w-5xl flex-col gap-6 p-4 sm:p-8">
                <header className="flex items-center gap-3">
                    <Icon name="dashboard-square-01:rounded-bulk" className="size-10 text-primary" />
                    <div>
                        <h1 className="text-2xl font-semibold">{t('App.dashboard')}</h1>
                        <p className="text-muted-foreground">{school.name}</p>
                    </div>
                    <Badge variant="secondary" className="ms-auto">
                        Pratinjau
                    </Badge>
                </header>

                <Card>
                    <CardHeader>
                        <CardTitle>{greeting}</CardTitle>
                        <CardDescription>
                            Halaman ini tampilan baru yang sedang disiapkan. Menu lengkap menyusul.
                        </CardDescription>
                    </CardHeader>
                    {auth.user && auth.user.roles.length > 0 && (
                        <CardContent className="flex flex-wrap gap-2">
                            {auth.user.roles.map((role) => (
                                <Badge key={role} variant="outline">
                                    <Icon name="user-group" />
                                    {role}
                                </Badge>
                            ))}
                        </CardContent>
                    )}
                </Card>

                {stats.length > 0 && (
                    <section className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {stats.map((stat) => (
                            <Card key={stat.label} className="gap-2">
                                <CardHeader>
                                    <CardDescription>{stat.label}</CardDescription>
                                    <CardTitle className="text-3xl tabular-nums">{stat.value}</CardTitle>
                                </CardHeader>
                            </Card>
                        ))}
                    </section>
                )}
            </main>
        </>
    );
}
