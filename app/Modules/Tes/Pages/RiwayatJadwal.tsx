import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { EmptyState, InputField, SelectField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Form } from '@/components/ui/form';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';

import { ChangeList } from './riwayat/ChangeList';
import type { RiwayatJadwalProps } from './riwayat/types';

/** Select value for "no choice" (a select item cannot be empty). */
const ALL = 'semua';
/** The server ignores a filter that makes no sense. */
const schema = z.looseObject({});

/** Only the filters that are set. */
function query(values: Record<string, unknown>): Record<string, string> {
    return Object.fromEntries(
        Object.entries(values).flatMap(([key, value]) =>
            typeof value === 'string' && value.trim() !== '' && value !== ALL ? [[key, value.trim()]] : [],
        ),
    );
}

/**
 * "Riwayat Jadwal" (`tes.kehadiran`, D-059): every change of an applicant's test seat, newest first, with the reason
 * and who did it. Read-only.
 */
export default function RiwayatJadwal() {
    const { filters, changes, pagination, kinds, urls } = usePage<SharedProps & RiwayatJadwalProps>().props;
    const t = useT();
    const filtered = Object.values(filters).some((value) => value !== '');
    const nothingYet = changes.length === 0 && !filtered;

    return (
        <ListCard title={t('TesRiwayat.listTitle')} intro={t('TesRiwayat.listIntro')} icon="inbox">
            {!nothingYet && (
                <Filters key={JSON.stringify(filters)} filters={filters} kinds={kinds} indexUrl={urls.index} />
            )}

            {changes.length === 0 ? (
                <EmptyState
                    icon="inbox"
                    title={t(filtered ? 'TesRiwayat.noMatchTitle' : 'TesRiwayat.emptyTitle')}
                    description={t(filtered ? 'TesRiwayat.noMatchBody' : 'TesRiwayat.emptyBody')}
                    compact
                />
            ) : (
                <ChangeList rows={changes} caption={t('TesRiwayat.listTitle')} />
            )}

            {pagination.lastPage > 1 && (
                <nav
                    aria-label={t('TesRiwayat.pages')}
                    className="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm"
                >
                    <span>{t('TesRiwayat.page', { page: pagination.page, last: pagination.lastPage })}</span>
                    <span className="flex gap-2">
                        {pagination.previous && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={pagination.previous}>{t('TesRiwayat.previous')}</Link>
                            </Button>
                        )}
                        {pagination.next && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={pagination.next}>{t('TesRiwayat.next')}</Link>
                            </Button>
                        )}
                    </span>
                </nav>
            )}
        </ListCard>
    );
}

function Filters({
    filters,
    kinds,
    indexUrl,
}: {
    filters: RiwayatJadwalProps['filters'];
    kinds: RiwayatJadwalProps['kinds'];
    indexUrl: string;
}) {
    const t = useT();
    const form = useSpmbForm({
        schema,
        defaultValues: {
            q: filters.q,
            jenis: filters.kind === '' ? ALL : filters.kind,
            dari: filters.from,
            sampai: filters.to,
        },
    });

    return (
        <Form {...form}>
            <form
                onSubmit={form.handleSubmit((values) => router.get(indexUrl, query(values), { preserveScroll: true }))}
                className="mb-4 grid gap-3 rounded-lg border p-3 sm:grid-cols-2 xl:grid-cols-4"
                aria-label={t('TesRiwayat.filterLabel')}
            >
                <InputField name="q" type="search" label={t('TesRiwayat.filterSearch')} />
                <SelectField
                    name="jenis"
                    label={t('TesRiwayat.filterKind')}
                    options={[{ value: ALL, label: t('TesRiwayat.all') }, ...kinds]}
                />
                <InputField name="dari" type="date" label={t('TesRiwayat.filterFrom')} />
                <InputField name="sampai" type="date" label={t('TesRiwayat.filterTo')} />
                <div className="col-span-full flex flex-wrap gap-2">
                    <Button type="submit">{t('TesRiwayat.filter')}</Button>
                    <Button type="button" variant="ghost" onClick={() => router.get(indexUrl)}>
                        {t('TesRiwayat.reset')}
                    </Button>
                </div>
            </form>
        </Form>
    );
}

RiwayatJadwal.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
