import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import type { Breadcrumb, PageProps } from '@/types';

type DashboardProps = PageProps<{
    title: string;
    breadcrumbs: Breadcrumb[];
    greeting: string;
    stats: { label: string; value: number }[];
}>;

/**
 * Placeholder dashboard (overhaul stage 1–2): proves the Inertia path and the admin shell end to end.
 * Stage 8 fills in the real dashboard.
 */
export default function Dashboard() {
    const { greeting, stats, auth } = usePage<DashboardProps>().props;

    return (
        <>
            <Card>
                <CardHeader>
                    <CardTitle className="flex flex-wrap items-center gap-2">
                        {greeting}
                        <Badge variant="secondary">Pratinjau</Badge>
                    </CardTitle>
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
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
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
        </>
    );
}

Dashboard.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
