import type { ReactNode } from 'react';

import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

export interface DasborProps {
    title: string;
    name: string;
}

/**
 * School staff home page after sign-in. A welcome for now; the dashboard module (stage R6 and later) fills it
 * with the school's numbers. The sidebar holds what the staff member's roles allow.
 */
export default function Dasbor({ name }: DasborProps) {
    const t = useT();

    return (
        <Card>
            <CardContent className="flex items-start gap-4">
                <Icon name="dashboard-square-01" className="mt-1 size-8 shrink-0 text-primary" aria-hidden />
                <div className="flex flex-col gap-1">
                    <p className="text-lg font-semibold">{t('Akun.dasborWelcome', [name])}</p>
                    <p className="text-muted-foreground">{t('Akun.dasborIntro')}</p>
                </div>
            </CardContent>
        </Card>
    );
}

Dasbor.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
