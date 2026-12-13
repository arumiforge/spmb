import { Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { StatCardView } from './statistik/StatCardView';
import type { StatFilter, StatistikProps, StatTile } from './statistik/types';

/** Radix selects cannot hold an empty value: "all waves" uses this stand-in (D-145). */
const ALL = '__semua';

const TILE_ICONS: Record<StatTile['key'], IconName> = {
    total: 'user-group',
    online: 'global',
    offline: 'school',
    complete: 'task-done-02',
};

/**
 * Laporan → Statistik (D-111): filters (year, wave, status), four summary tiles, then five sections of cards
 * (origin, family, student, registration, comparison), each with a CSV download for laporan.export. Charts have a
 * summary and a table behind "Lihat sebagai tabel"; groups of 1–2 show as "< 3". Read only (Pimpinan too).
 */
export default function Index() {
    const { filter, tiles, sections, links } = usePage<StatistikProps>().props;
    const t = useT();

    return (
        <div className="flex flex-col gap-6">
            <FilterForm filter={filter} action={links.index} />

            <section aria-labelledby="statistik-ringkasan">
                <h2 id="statistik-ringkasan" className="sr-only">
                    {t('Statistik.tilesLabel')}
                </h2>
                <div className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                    {tiles.map((tile) => (
                        <Card key={tile.key} className="min-w-0 gap-2 py-4 sm:py-5" data-testid={`tile-${tile.key}`}>
                            <CardContent className="flex flex-col gap-1 px-4 sm:px-5">
                                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Icon name={TILE_ICONS[tile.key]} className="size-4" />
                                    {tile.label}
                                </p>
                                <p className="text-2xl font-semibold sm:text-3xl">{tile.value.text}</p>
                                {tile.note !== '' && <p className="text-xs text-muted-foreground">{tile.note}</p>}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </section>

            {sections.length === 0 ? (
                <EmptyState
                    className="rounded-xl border bg-card"
                    icon="chart-histogram:rounded-bulk"
                    title={filter.filtered ? t('Statistik.emptyFilterTitle') : t('Statistik.emptyTitle')}
                    description={filter.filtered ? t('Statistik.emptyFilterText') : t('Statistik.emptyText')}
                    data-testid="statistik-empty"
                />
            ) : (
                <>
                    <nav aria-label={t('Statistik.jumpLabel')}>
                        <ul className="flex flex-wrap gap-2">
                            {sections.map((section) => (
                                <li key={section.id}>
                                    <a
                                        href={`#${section.id}`}
                                        className="inline-flex min-h-10 items-center rounded-full border bg-card px-4 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    >
                                        {section.title}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </nav>

                    <p className="flex items-start gap-3 rounded-md border bg-muted/50 px-4 py-3 text-sm">
                        <Icon name="security-check" className="mt-0.5 size-5 shrink-0 text-primary" />
                        <span>
                            <span className="font-semibold">{t('Statistik.privacyTitle')}.</span>{' '}
                            {t('Statistik.privacyText')}
                        </span>
                    </p>

                    {sections.map((section) => (
                        <section
                            key={section.id}
                            id={section.id}
                            aria-labelledby={`judul-${section.id}`}
                            className="flex scroll-mt-20 flex-col gap-3"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 id={`judul-${section.id}`} className="text-xl font-semibold">
                                    {section.title}
                                </h2>
                                {section.download && (
                                    <Button variant="outline" asChild>
                                        <a
                                            href={section.download}
                                            download
                                            aria-label={t('Statistik.downloadLabel', [section.title])}
                                            data-testid={`unduh-${section.id}`}
                                        >
                                            <Icon name="download-04" />
                                            {t('Statistik.download')}
                                        </a>
                                    </Button>
                                )}
                            </div>
                            <div className="grid grid-cols-1 items-start gap-4 xl:grid-cols-2 2xl:grid-cols-3">
                                {section.cards.map((card) => (
                                    <StatCardView key={card.id} card={card} />
                                ))}
                            </div>
                        </section>
                    ))}
                </>
            )}
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

/** Year, wave and status; the view switches (drill-down, grouping) stay when these change. */
function FilterForm({ filter, action }: { filter: StatFilter; action: string }) {
    const t = useT();
    const [year, setYear] = useState(filter.year);
    const [wave, setWave] = useState(filter.wave === '' ? ALL : filter.wave);
    const [status, setStatus] = useState(filter.status);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const query: Record<string, string> = { ...filter.keep, tahun: year };
        if (wave !== ALL) {
            query.gelombang = wave;
        }
        if (status !== 'aktif') {
            query.status = status;
        }
        // Another year has other waves and places: start from the top of that year.
        if (year !== filter.year) {
            delete query.gelombang;
            delete query.kab;
            delete query.kec;
        }
        router.get(action, query, { preserveScroll: true });
    };

    const field = (
        id: string,
        label: string,
        value: string,
        onChange: (v: string) => void,
        options: { value: string; label: string }[],
    ) => (
        <div className="flex min-w-0 flex-col gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );

    return (
        <Card className="py-4 sm:py-5">
            <CardContent className="px-4 sm:px-5">
                <form onSubmit={submit} aria-labelledby="statistik-saring" data-testid="statistik-filter">
                    <h2 id="statistik-saring" className="sr-only">
                        {t('Statistik.filterTitle')}
                    </h2>
                    <div className="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-[repeat(3,minmax(0,1fr))_auto]">
                        {field(
                            'tahun',
                            t('Statistik.filterYear'),
                            year,
                            setYear,
                            filter.years.map((value) => ({ value, label: value })),
                        )}
                        {field(
                            'gelombang',
                            t('Statistik.filterWave'),
                            wave,
                            setWave,
                            filter.waves.map((option) => ({
                                value: option.value === '' ? ALL : option.value,
                                label: option.label,
                            })),
                        )}
                        {field('status', t('Statistik.filterStatus'), status, setStatus, filter.statuses)}
                        <div className="flex gap-3">
                            {filter.filtered && (
                                <Button variant="outline" className="flex-1 lg:flex-none" asChild>
                                    <Link href={action}>{t('Statistik.filterReset')}</Link>
                                </Button>
                            )}
                            <Button type="submit" className="flex-1 lg:flex-none">
                                {t('Statistik.filterApply')}
                            </Button>
                        </div>
                    </div>
                    <p className="mt-3 text-sm text-muted-foreground">
                        {t('Statistik.filterNow', [filter.description])}
                    </p>
                </form>
            </CardContent>
        </Card>
    );
}
