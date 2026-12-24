import { Link, router } from '@inertiajs/react';
import { z } from 'zod';

import { InputField, SelectField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Form } from '@/components/ui/form';
import { useT } from '@/lib/i18n';

import type { Option, PesertaFilters, PesertaOptions } from './types';

/** Select value for "all" (a select item cannot be empty). */
const ALL = 'semua';
/** The server drops what it cannot read, so there is nothing to check here. */
const schema = z.looseObject({});

export interface ParticipantFilterFormProps {
    filters: PesertaFilters;
    options: PesertaOptions;
    /** The seat filters (session, date, room, status) are left out for applicants without a seat. */
    showsWaiting: boolean;
    narrowed: boolean;
    indexUrl: string;
}

/** Search and filters of "Peserta Tes", kept in the query string so a filtered list can be shared or reloaded. */
export function ParticipantFilterForm({
    filters,
    options,
    showsWaiting,
    narrowed,
    indexUrl,
}: ParticipantFilterFormProps) {
    const t = useT();
    const choice = (value: string) => (value === '' ? ALL : value);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            cari: filters.search,
            sesi: choice(filters.session),
            tanggal: choice(filters.date),
            ruang: choice(filters.room),
            gelombang: choice(filters.wave),
            kelas: choice(filters.classType),
            status: choice(filters.status),
        },
    });
    const withAll = (items: Option[]) => [{ value: ALL, label: t('TesPeserta.filter.all') }, ...items];
    const view: Record<string, string> = showsWaiting ? { jadwal: 'belum' } : {};
    const submit = (values: Record<string, unknown>) => {
        const chosen = Object.entries(values).filter(
            (entry): entry is [string, string] =>
                typeof entry[1] === 'string' && entry[1].trim() !== '' && entry[1] !== ALL,
        );
        router.get(indexUrl, { ...view, ...Object.fromEntries(chosen) }, { preserveScroll: true });
    };

    return (
        <Form {...form}>
            <form
                onSubmit={form.handleSubmit(submit)}
                className="mb-4 grid gap-3 rounded-lg border p-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end"
                aria-label={t('TesPeserta.filter.title')}
            >
                <InputField name="cari" type="search" label={t('TesPeserta.filter.search')} autoComplete="off" />
                {!showsWaiting && (
                    <>
                        <SelectField
                            name="sesi"
                            label={t('TesPeserta.filter.session')}
                            options={withAll(options.sessions)}
                            className="min-w-0"
                        />
                        <SelectField
                            name="tanggal"
                            label={t('TesPeserta.filter.date')}
                            options={withAll(options.dates)}
                            className="min-w-0"
                        />
                        <SelectField
                            name="ruang"
                            label={t('TesPeserta.filter.room')}
                            options={withAll(options.rooms)}
                            className="min-w-0"
                        />
                    </>
                )}
                <SelectField
                    name="gelombang"
                    label={t('TesPeserta.filter.wave')}
                    options={withAll(options.waves)}
                    className="min-w-0"
                />
                <SelectField
                    name="kelas"
                    label={t('TesPeserta.filter.classType')}
                    options={withAll(options.classes)}
                    className="min-w-0"
                />
                {!showsWaiting && (
                    <SelectField
                        name="status"
                        label={t('TesPeserta.filter.status')}
                        options={withAll(options.statuses)}
                        className="min-w-0"
                    />
                )}
                <div className="flex flex-wrap gap-2">
                    <Button type="submit">{t('TesPeserta.filter.apply')}</Button>
                    {narrowed && (
                        <Button asChild variant="ghost">
                            <Link href={indexUrl} data={view} preserveScroll>
                                {t('TesPeserta.filter.reset')}
                            </Link>
                        </Button>
                    )}
                </div>
            </form>
        </Form>
    );
}
