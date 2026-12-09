import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge } from '@/components/spmb';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { startsOpen, statusTones, worstStatus, type ServerSection } from './server-status';

type ServerProps = PageProps<{ sections: ServerSection[]; overall: 'ok' | 'warn' | 'bad'; maxUpload: string }>;

const banner = {
    ok: { tone: 'success', text: 'Pengaturan.serverOk' },
    warn: { tone: 'warning', text: 'Pengaturan.serverWarn' },
    bad: { tone: 'error', text: 'Pengaturan.serverBad' },
} as const;

/** Kondisi server (Super Admin, D-101): read-only checks of upload limits, PHP, disk, database and app. */
export default function Server() {
    const { sections, overall, maxUpload } = usePage<ServerProps>().props;
    const t = useT();
    const status = (code: string) => t(`Pengaturan.serverStatus.${code}`);

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <Notice tone={banner[overall].tone} className="lg:col-span-2">
                    <p className="font-semibold">{t(banner[overall].text)}</p>
                    <p className="mt-1">{t('Pengaturan.serverHowToFix')}</p>
                </Notice>
                <Card className="py-4">
                    <CardContent className="px-4">
                        <p className="text-sm text-muted-foreground">{t('Pengaturan.serverMaxUpload')}</p>
                        <p className="mt-1 text-3xl font-bold" data-max-upload>
                            {maxUpload}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div className="gap-6 xl:columns-2">
                {sections.map((section) => {
                    const worst = worstStatus(section.rows);

                    return (
                        <details
                            key={section.key}
                            id={`server-${section.key}`}
                            open={startsOpen(section) || undefined}
                            className="group mb-6 break-inside-avoid rounded-xl border bg-card"
                        >
                            <summary className="flex cursor-pointer list-none items-center gap-3 px-4 py-3 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                                <h2 className="font-semibold">{t(`Pengaturan.serverSections.${section.key}`)}</h2>
                                <StatusBadge
                                    group="server"
                                    status={worst}
                                    label={status(worst)}
                                    tone={statusTones[worst]}
                                />
                                <Icon
                                    name="arrow-down-01-round"
                                    className="ms-auto size-4 text-muted-foreground transition-transform group-open:rotate-180"
                                />
                            </summary>
                            <div className="overflow-x-auto border-t px-4 pb-2">
                                <table className="w-full text-start text-sm">
                                    <thead className="sr-only">
                                        <tr>
                                            <th scope="col">{t('Pengaturan.serverColItem')}</th>
                                            <th scope="col">{t('Pengaturan.serverColValue')}</th>
                                            <th scope="col">{t('Pengaturan.serverColStatus')}</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {section.rows.map((row) => (
                                            <tr key={row.label} className="align-top">
                                                <th scope="row" className="py-2.5 pe-3 text-start font-medium">
                                                    {row.label}
                                                    {row.hint && (
                                                        <span className="mt-0.5 block text-xs font-normal text-muted-foreground">
                                                            {row.hint}
                                                        </span>
                                                    )}
                                                </th>
                                                <td className="py-2.5 pe-3 font-mono text-xs break-words sm:text-sm">
                                                    {row.value}
                                                </td>
                                                <td className="py-2.5 text-end">
                                                    <StatusBadge
                                                        group="server"
                                                        status={row.status}
                                                        label={status(row.status)}
                                                        tone={statusTones[row.status] ?? 'neutral'}
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    );
                })}
            </div>
        </div>
    );
}

Server.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
