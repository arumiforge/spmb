import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { SetupChecklist } from '@/components/dasbor/SetupChecklist';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

export interface DasborProps {
    title: string;
    name: string;
    /** Setup checklist (D-227), only for staff who may set up the school. */
    checklist: App.Modules.Pengaturan.Data.ChecklistData | null;
    /** Summary of this year's registrations (D-250), only for staff with pendaftar.view. */
    registrations: RegistrationSummary | null;
}

/** A count with the link to the Data Pendaftar list filtered the same way. */
export interface SummaryLink {
    count: number;
    url: string;
}

export interface SummaryGroup extends SummaryLink {
    label: string;
}

/** RegistrationSummary::for(): counts only, never names or interview data (D-126). */
export interface RegistrationSummary {
    year: string | null;
    listUrl: string;
    total: number;
    today: number;
    documentsPending: SummaryLink;
    duplicates: SummaryLink;
    waves: SummaryGroup[];
    classes: SummaryGroup[];
    statuses: Array<SummaryGroup & { value: string }>;
}

/**
 * School staff home page after sign-in: a welcome, the setup checklist for staff who set up the school (D-227) and,
 * for staff who may see Data Pendaftar, this year's registration numbers with links to the filtered list (D-250).
 * The sidebar holds what the staff member's roles allow.
 */
export default function Dasbor({ name, checklist, registrations }: DasborProps) {
    const t = useT();

    return (
        <div className="flex flex-col gap-4">
            <Card>
                <CardContent className="flex items-start gap-4">
                    <Icon name="dashboard-square-01" className="mt-1 size-8 shrink-0 text-primary" aria-hidden />
                    <div className="flex flex-col gap-1">
                        <p className="text-lg font-semibold">{t('Akun.dasborWelcome', [name])}</p>
                        <p className="text-muted-foreground">{t('Akun.dasborIntro')}</p>
                    </div>
                </CardContent>
            </Card>
            {registrations !== null && <RegistrationCards summary={registrations} />}
            {checklist !== null && <SetupChecklist checklist={checklist} />}
        </div>
    );
}

function Tile({ icon, label, note, count, url }: { icon: IconName; label: string; note?: string } & SummaryLink) {
    return (
        <Link
            href={url}
            className="flex items-start gap-3 rounded-xl border bg-card p-4 transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <Icon name={icon} className="mt-0.5 size-6 shrink-0 text-primary" aria-hidden />
            <span className="flex min-w-0 flex-col">
                <span className="text-sm text-muted-foreground">{label}</span>
                <span className="text-2xl font-semibold tabular-nums">{count}</span>
                {note && <span className="text-xs text-muted-foreground">{note}</span>}
            </span>
        </Link>
    );
}

function GroupCard({ title, empty, groups }: { title: string; empty: string; groups: SummaryGroup[] }) {
    const t = useT();

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{title}</CardTitle>
            </CardHeader>
            <CardContent>
                {groups.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{empty}</p>
                ) : (
                    <ul className="flex flex-col divide-y">
                        {groups.map((group) => (
                            <li key={group.url}>
                                <Link
                                    href={group.url}
                                    className="flex items-center justify-between gap-3 py-2 hover:underline"
                                >
                                    <span className="min-w-0 truncate">{group.label}</span>
                                    <Badge variant="secondary" className="tabular-nums">
                                        {t('Dasbor.waveCount', [group.count])}
                                    </Badge>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

/** This year's registration numbers; every number opens Data Pendaftar with the matching filter (D-250). */
function RegistrationCards({ summary }: { summary: RegistrationSummary }) {
    const t = useT();

    return (
        <section aria-labelledby="dasbor-pendaftar" className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id="dasbor-pendaftar" className="text-lg font-semibold">
                    {t('Dasbor.registrationsTitle')}
                    {summary.year !== null && (
                        <span className="ms-2 text-sm font-normal text-muted-foreground">
                            {t('Dasbor.year', [summary.year])}
                        </span>
                    )}
                </h2>
                <Button variant="outline" size="sm" asChild>
                    <Link href={summary.listUrl}>
                        <Icon name="user-multiple" aria-hidden />
                        {t('Dasbor.openList')}
                    </Link>
                </Button>
            </div>
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Tile
                    icon="user-multiple"
                    label={t('Dasbor.tiles.total')}
                    note={t('Dasbor.tiles.totalNote')}
                    count={summary.total}
                    url={summary.listUrl}
                />
                <Tile
                    icon="calendar-check-in-01"
                    label={t('Dasbor.tiles.today')}
                    count={summary.today}
                    url={summary.listUrl}
                />
                <Tile
                    icon="file-search"
                    label={t('Dasbor.queueTitle')}
                    count={summary.documentsPending.count}
                    url={summary.documentsPending.url}
                />
                <Tile
                    icon="copy-01"
                    label={t('Dasbor.tiles.duplicates')}
                    note={t('Dasbor.tiles.duplicatesNote')}
                    count={summary.duplicates.count}
                    url={summary.duplicates.url}
                />
            </div>
            <div className="grid gap-4 lg:grid-cols-3">
                <GroupCard title={t('Dasbor.waves')} empty={t('Dasbor.wavesEmpty')} groups={summary.waves} />
                <GroupCard title={t('Dasbor.classes')} empty={t('Dasbor.classesEmpty')} groups={summary.classes} />
                <GroupCard title={t('Dasbor.areas')} empty={t('Dasbor.tiles.none')} groups={summary.statuses} />
            </div>
        </section>
    );
}

Dasbor.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
