import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

/**
 * Platform side of support access (D-209): the schools that currently allow the support team in, and a
 * "Masuk" button that hands the admin over to the school's own domain. No children's data on this page.
 */

export interface PlatformSupportGrantRow {
    id: number;
    schoolName: string;
    until: string;
    role: string;
    roleLabel: string;
}

export interface PlatformAksesDukunganProps {
    grants: PlatformSupportGrantRow[];
    timezone: string;
}

export default function PlatformAksesDukungan({ grants, timezone }: PlatformAksesDukunganProps) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    const [entering, setEntering] = useState<number | null>(null);

    const enter = (grant: PlatformSupportGrantRow) => {
        setEntering(grant.id);
        // The server answers with an external redirect to the school's domain (a full page load).
        router.post(`/akses-dukungan/${grant.id}/masuk`, {}, { onFinish: () => setEntering(null) });
    };

    return (
        <Card>
            <CardContent>
                {grants.length === 0 ? (
                    <EmptyState icon="inbox:rounded-bulk" title={t('Dukungan.platform.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('Dukungan.platform.colSchool')}</TableHead>
                                <TableHead>{t('Dukungan.platform.colUntil')}</TableHead>
                                <TableHead>{t('Dukungan.platform.colRole')}</TableHead>
                                <TableHead className="w-0" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {grants.map((grant) => (
                                <TableRow key={grant.id}>
                                    <TableCell className="font-medium">{grant.schoolName}</TableCell>
                                    <TableCell>
                                        {formatDate(grant.until, locale, {
                                            dateStyle: 'long',
                                            timeStyle: 'short',
                                            timeZone: timezone,
                                        })}
                                    </TableCell>
                                    <TableCell>{grant.roleLabel}</TableCell>
                                    <TableCell>
                                        <Button
                                            type="button"
                                            size="sm"
                                            disabled={entering !== null}
                                            onClick={() => enter(grant)}
                                            aria-label={`${t('Dukungan.platform.enter')}: ${grant.schoolName}`}
                                        >
                                            {t('Dukungan.platform.enter')}
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}

PlatformAksesDukungan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
