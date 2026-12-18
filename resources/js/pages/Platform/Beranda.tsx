import type { ReactNode } from 'react';

import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

export interface BerandaProps {
    title: string;
    name: string;
}

/** Platform Admin home page on the portal's own address. Schools, plans and support pages join it later. */
export default function Beranda({ name }: BerandaProps) {
    const t = useT();

    return (
        <Card>
            <CardContent className="flex items-start gap-4">
                <Icon name="user-shield-01" className="mt-1 size-8 shrink-0 text-primary" aria-hidden />
                <div className="flex flex-col gap-1">
                    <p className="text-lg font-semibold">{t('Akun.platformWelcome', [name])}</p>
                    <p className="text-muted-foreground">{t('Akun.platformIntro')}</p>
                </div>
            </CardContent>
        </Card>
    );
}

Beranda.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
