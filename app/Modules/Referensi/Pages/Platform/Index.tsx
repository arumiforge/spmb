import { router, usePage } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatDate, formatNumber } from '@/lib/locale';
import type { SharedProps } from '@/types';

/**
 * Platform Admin page of the shared reference database (`/referensi` on the central hosts): dataset versions, counts
 * per level, a search over regions and national schools, and how to update the data. Read-only; Indonesian only.
 * Props: App\Modules\Referensi\Http\Controllers\Platform\ReferenceOverviewController.
 */

export interface DatasetVersion {
    dataset: string;
    version: string;
    importedAt: string | null;
}

export interface LevelCount {
    level: string;
    label: string;
    count: number;
}

export interface RegionResult {
    code: string;
    name: string;
    level: number;
    path: string;
}

export interface SchoolResult {
    id: number;
    npsn: string | null;
    name: string;
    level: string;
    status: string | null;
    active: boolean;
    village: string | null;
    district: string | null;
    regency: string | null;
    province: string | null;
}

export interface ReferensiPlatformProps {
    versions: DatasetVersion[];
    counts: { regions: LevelCount[]; schools: LevelCount[]; inactiveSchools: number };
    importCommand: string;
    minLength: number;
    search: { query: string; regions: RegionResult[]; schools: SchoolResult[] } | null;
}

/** Locale of the numbers and dates: Platform Admin screens are Indonesian only. */
const LOCALE = 'id';

export default function Index() {
    const t = useT();
    const page = usePage<SharedProps & ReferensiPlatformProps>();
    const { versions, counts, importCommand, minLength, search } = page.props;
    // This page's own path (one route per central host): the search reloads it with `?q=`.
    const path = new URL(page.url, 'http://localhost').pathname;
    const [query, setQuery] = useState(search?.query ?? '');
    const tooShort = query.trim().length > 0 && query.trim().length < minLength;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const q = query.trim();

        router.get(path, q === '' ? {} : { q }, {
            only: ['search'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <div className="flex flex-col gap-6">
            <div className="grid gap-4 lg:grid-cols-3">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('ReferensiPlatform.versions.title')}</CardTitle>
                        <CardDescription>{t('ReferensiPlatform.versions.description')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {versions.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('ReferensiPlatform.versions.empty')}</p>
                        ) : (
                            <ul className="flex flex-col gap-3">
                                {versions.map((version) => (
                                    <li key={version.dataset} className="flex flex-col gap-0.5">
                                        <span className="font-medium">
                                            {t.or(
                                                `ReferensiPlatform.versions.datasets.${version.dataset}`,
                                                version.dataset,
                                            )}
                                        </span>
                                        <span className="text-sm text-muted-foreground">
                                            <code className="font-mono">{version.version}</code>
                                            {' · '}
                                            {version.importedAt
                                                ? t('ReferensiPlatform.versions.imported', [
                                                      formatDate(version.importedAt, LOCALE, {
                                                          dateStyle: 'long',
                                                          timeStyle: 'short',
                                                      }),
                                                  ])
                                                : t('ReferensiPlatform.versions.notImported')}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <CountCard
                    title={t('ReferensiPlatform.regions.title')}
                    description={t('ReferensiPlatform.regions.description')}
                    rows={counts.regions}
                />

                <CountCard
                    title={t('ReferensiPlatform.schools.title')}
                    description={t('ReferensiPlatform.schools.description')}
                    rows={counts.schools}
                    empty={t('ReferensiPlatform.schools.empty')}
                    extra={
                        counts.inactiveSchools > 0 ? (
                            <CountRow
                                label={t('ReferensiPlatform.schools.inactive')}
                                count={counts.inactiveSchools}
                                muted
                            />
                        ) : null
                    }
                />
            </div>
            <p className="-mt-3 text-sm text-muted-foreground">{t('ReferensiPlatform.cached')}</p>

            <Card>
                <CardHeader>
                    <CardTitle>{t('ReferensiPlatform.search.title')}</CardTitle>
                </CardHeader>
                <CardContent className="flex flex-col gap-6">
                    <form role="search" onSubmit={submit} className="flex flex-col gap-2">
                        <Label htmlFor="referensi-cari">{t('ReferensiPlatform.search.label')}</Label>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <Input
                                id="referensi-cari"
                                type="search"
                                value={query}
                                maxLength={100}
                                placeholder={t('ReferensiPlatform.search.placeholder')}
                                onChange={(event) => setQuery(event.target.value)}
                                aria-describedby="referensi-cari-hint"
                                className="sm:max-w-md"
                            />
                            <Button type="submit" disabled={tooShort}>
                                <Icon name="search" />
                                {t('ReferensiPlatform.search.submit')}
                            </Button>
                        </div>
                        <p id="referensi-cari-hint" className="text-sm text-muted-foreground">
                            {t('ReferensiPlatform.search.minLength', [minLength])}
                        </p>
                    </form>

                    {search && <SearchResults search={search} />}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('ReferensiPlatform.update.title')}</CardTitle>
                    <CardDescription>{t('ReferensiPlatform.update.description')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <ol className="flex list-decimal flex-col gap-3 ps-5 text-sm">
                        <li>{t('ReferensiPlatform.update.step1')}</li>
                        <li>
                            <div className="flex flex-col gap-2">
                                <span>{t('ReferensiPlatform.update.step2')}</span>
                                <pre className="overflow-x-auto rounded-md border bg-muted px-3 py-2" dir="ltr">
                                    <code className="font-mono">{importCommand}</code>
                                </pre>
                            </div>
                        </li>
                        <li>{t('ReferensiPlatform.update.step3')}</li>
                    </ol>
                </CardContent>
            </Card>
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function CountCard({
    title,
    description,
    rows,
    empty,
    extra,
}: {
    title: string;
    description: string;
    rows: LevelCount[];
    empty?: string;
    extra?: ReactNode;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent>
                {rows.length === 0 && empty ? (
                    <p className="text-sm text-muted-foreground">{empty}</p>
                ) : (
                    <dl className="flex flex-col gap-2">
                        {rows.map((row) => (
                            <CountRow key={row.level} label={row.label} count={row.count} />
                        ))}
                        {extra}
                    </dl>
                )}
            </CardContent>
        </Card>
    );
}

function CountRow({ label, count, muted = false }: { label: string; count: number; muted?: boolean }) {
    return (
        <div className="flex items-baseline justify-between gap-4 text-sm">
            <dt className={muted ? 'text-muted-foreground' : undefined}>{label}</dt>
            <dd className="font-medium tabular-nums">{formatNumber(count, LOCALE)}</dd>
        </div>
    );
}

function SearchResults({ search }: { search: NonNullable<ReferensiPlatformProps['search']> }) {
    const t = useT();

    if (search.regions.length === 0 && search.schools.length === 0) {
        return (
            <EmptyState
                compact
                icon="search-remove"
                title={t('ReferensiPlatform.search.emptyTitle')}
                description={t('ReferensiPlatform.search.emptyDescription')}
            />
        );
    }

    return (
        <div className="grid gap-6 lg:grid-cols-2">
            <section aria-labelledby="hasil-wilayah" className="flex flex-col gap-3">
                <h2 id="hasil-wilayah" className="flex items-center gap-2 font-semibold">
                    <Icon name="location-01" className="size-4 text-muted-foreground" />
                    {t('ReferensiPlatform.search.regions')}
                </h2>
                {search.regions.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('ReferensiPlatform.search.noRegions')}</p>
                ) : (
                    <ul className="divide-y rounded-md border">
                        {search.regions.map((region) => (
                            <li key={region.code} className="flex flex-col gap-0.5 px-3 py-2">
                                <span className="font-medium">{region.path}</span>
                                <span className="font-mono text-xs text-muted-foreground">
                                    {t('ReferensiPlatform.search.code', [region.code])}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <section aria-labelledby="hasil-sekolah" className="flex flex-col gap-3">
                <h2 id="hasil-sekolah" className="flex items-center gap-2 font-semibold">
                    <Icon name="school" className="size-4 text-muted-foreground" />
                    {t('ReferensiPlatform.search.schools')}
                </h2>
                {search.schools.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('ReferensiPlatform.search.noSchools')}</p>
                ) : (
                    <ul className="divide-y rounded-md border">
                        {search.schools.map((school) => (
                            <li key={school.id} className="flex flex-col gap-1 px-3 py-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium">{school.name}</span>
                                    <Badge variant="secondary">{school.level}</Badge>
                                    {school.status && <Badge variant="outline">{school.status}</Badge>}
                                    {!school.active && (
                                        <Badge variant="outline">{t('ReferensiPlatform.search.inactive')}</Badge>
                                    )}
                                </div>
                                <span className="text-xs text-muted-foreground">
                                    <span className="font-mono">
                                        {school.npsn
                                            ? t('ReferensiPlatform.search.npsn', [school.npsn])
                                            : t('ReferensiPlatform.search.noNpsn')}
                                    </span>
                                    {' · '}
                                    {[school.village, school.district, school.regency, school.province]
                                        .filter(Boolean)
                                        .join(', ')}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </div>
    );
}
