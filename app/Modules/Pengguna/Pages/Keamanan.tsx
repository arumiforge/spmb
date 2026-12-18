import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { RoleChecklist } from './components/RoleChecklist';
import type { KeamananProps } from './types';

const schema = z.object({ required: z.array(z.string()) });

/**
 * "Keamanan" (sistem.keamanan): which roles must use two-step verification (`security.two_factor_required_roles`;
 * Super Admin always). The support access section links to its own page (`dukungan.akses`, D-167, D-209).
 */
export default function Keamanan() {
    const { roles, required } = usePage<SharedProps & KeamananProps>().props;
    const t = useT();
    const locked = roles.filter((role) => role.locked).map((role) => role.value);

    const form = useSpmbForm({
        schema,
        defaultValues: { required: [...new Set([...required, ...locked])] },
    });

    return (
        <div className="flex flex-col gap-6">
            <Card>
                <CardHeader>
                    <CardTitle>{t('Pengguna.security.twoFactorTitle')}</CardTitle>
                    <CardDescription>{t('Pengguna.security.twoFactorIntro')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <SpmbForm form={form} action="/pengguna/keamanan" method="put" className="flex flex-col gap-5">
                        <RoleChecklist
                            name="required"
                            label={t('Pengguna.security.rolesLabel')}
                            options={roles}
                            lockedHint={t('Pengguna.security.alwaysOn')}
                        />
                        <div>
                            <SubmitButton>{t('Pengguna.security.save')}</SubmitButton>
                        </div>
                    </SpmbForm>
                </CardContent>
            </Card>

            {/* Support access (Platform Admin support grants) lives on its own page, `dukungan.akses`. */}
            <Card data-slot="support-access">
                <CardHeader>
                    <CardTitle>{t('Pengguna.security.supportTitle')}</CardTitle>
                    <CardDescription>{t('Pengguna.security.supportDescription')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <Button variant="outline" asChild>
                        <Link href="/pengguna/keamanan/akses-dukungan">{t('Pengguna.security.supportOpen')}</Link>
                    </Button>
                </CardContent>
            </Card>
        </div>
    );
}

Keamanan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
