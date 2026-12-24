import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';
import { ResponsiveTable } from '@modules/Pengaturan/Pages/Pendaftaran/ResponsiveTable';

import { ApplicantName, ScheduleLink } from './peserta/ApplicantCells';
import { ParticipantFilterForm } from './peserta/ParticipantFilterForm';
import { SessionGroups } from './peserta/SessionGroups';
import type { Pagination, PesertaProps, WaitingApplicant } from './peserta/types';

/**
 * "Peserta Tes" (`tes.kehadiran`, D-059, D-151): the year's participants headed per session, or the applicants who
 * have no seat yet. Read only; each row opens the applicant's schedule page. Attendance follows in R15.
 */
export default function Peserta() {
    const { hasYear, showsWaiting, filters, narrowed, groups, waiting, pagination, options, urls } = usePage<
        SharedProps & PesertaProps
    >().props;
    const t = useT();
    const empty = showsWaiting ? waiting.length === 0 : groups.length === 0;
    const kind = showsWaiting ? 'waiting' : 'seated';

    if (!hasYear || !options) {
        return (
            <p role="status" className="rounded-lg border border-dashed p-4 text-sm">
                {t('TesPeserta.noYear')}
            </p>
        );
    }

    const scheduling = urls.scheduling ? (
        <Button asChild variant="outline">
            <Link href={urls.scheduling}>{t('TesPeserta.list.toScheduling')}</Link>
        </Button>
    ) : undefined;

    return (
        <div className="flex flex-col gap-6">
            <nav aria-label={t('TesPeserta.view.label')} className="flex flex-wrap gap-2">
                <ViewLink href={urls.seated} current={!showsWaiting} label={t('TesPeserta.view.seated')} />
                <ViewLink href={urls.waiting} current={showsWaiting} label={t('TesPeserta.view.waiting')} />
            </nav>

            <ListCard
                title={t(`TesPeserta.list.${kind}Title`)}
                intro={t(`TesPeserta.list.${kind}Intro`)}
                icon="user-multiple"
                action={showsWaiting ? scheduling : undefined}
            >
                <ParticipantFilterForm
                    filters={filters}
                    options={options}
                    showsWaiting={showsWaiting}
                    narrowed={narrowed}
                    indexUrl={urls.index}
                />

                {empty ? (
                    <EmptyState
                        icon="user-multiple:rounded-bulk"
                        title={t(narrowed ? 'TesPeserta.empty.noMatchTitle' : `TesPeserta.empty.${kind}Title`)}
                        description={t(narrowed ? 'TesPeserta.empty.noMatchBody' : `TesPeserta.empty.${kind}Body`)}
                        action={!narrowed && !showsWaiting ? scheduling : undefined}
                        compact
                    />
                ) : (
                    <>
                        {pagination && (
                            <p className="mb-3 text-sm text-muted-foreground">
                                {t(`TesPeserta.list.${kind}Total`, { count: pagination.total })}
                            </p>
                        )}
                        {showsWaiting ? <WaitingTable rows={waiting} /> : <SessionGroups groups={groups} />}
                    </>
                )}

                {pagination && pagination.lastPage > 1 && <Pages pagination={pagination} />}
            </ListCard>
        </div>
    );
}

function ViewLink({ href, current, label }: { href: string; current: boolean; label: string }) {
    return (
        <Button asChild variant={current ? 'default' : 'outline'}>
            <Link href={href} aria-current={current ? 'page' : undefined}>
                {label}
            </Link>
        </Button>
    );
}

function WaitingTable({ rows }: { rows: WaitingApplicant[] }) {
    const t = useT();

    return (
        <ResponsiveTable
            rows={rows}
            getId={(row) => row.id}
            caption={t('TesPeserta.list.waitingTitle')}
            title={{
                key: 'name',
                header: t('TesPeserta.list.name'),
                cell: (row) => <ApplicantName row={row} />,
            }}
            columns={[
                { key: 'class', header: t('TesPeserta.list.classType'), cell: (row) => row.className },
                { key: 'wave', header: t('TesPeserta.list.wave'), cell: (row) => row.waveName },
                {
                    key: 'eligible',
                    header: t('TesPeserta.list.auto'),
                    cell: (row) => (
                        <Badge variant={row.eligible ? 'secondary' : 'outline'}>
                            {t(row.eligible ? 'TesPeserta.list.eligible' : 'TesPeserta.list.notEligible')}
                        </Badge>
                    ),
                },
            ]}
            actions={(row) => <ScheduleLink row={row} seated={false} />}
        />
    );
}

function Pages({ pagination }: { pagination: Pagination }) {
    const t = useT();

    return (
        <nav
            aria-label={t('TesPeserta.list.pages')}
            className="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm"
        >
            <span>{t('TesPeserta.list.page', { page: pagination.page, last: pagination.lastPage })}</span>
            <span className="flex gap-2">
                {pagination.previous && (
                    <Button asChild variant="outline" size="sm">
                        <Link href={pagination.previous}>{t('TesPeserta.list.previous')}</Link>
                    </Button>
                )}
                {pagination.next && (
                    <Button asChild variant="outline" size="sm">
                        <Link href={pagination.next}>{t('TesPeserta.list.next')}</Link>
                    </Button>
                )}
            </span>
        </nav>
    );
}

Peserta.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
