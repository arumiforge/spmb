import { router, usePage } from '@inertiajs/react';
import { useState, type MouseEvent, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

type MatchStatus = 'full' | 'partial' | 'none';

export interface AddressPreviewRow {
    number: string;
    name: string;
    typed: string;
    result: string;
    status: MatchStatus;
    /** Levels that did not match, already as words ("kecamatan"). */
    unmatched: string[];
}

export interface AddressPreview {
    checked: number;
    full: number;
    partial: number;
    none: number;
    changed: number;
    rows: AddressPreviewRow[];
    limited: boolean;
}

export interface AlamatProps extends SharedProps {
    available: boolean;
    version: string;
    manifest: { provinces: number; regencies: number; districts: number; villages: number } | null;
    pending: number;
    counts: { total: number; coded: number };
    preview: AddressPreview | null;
    regionSet: boolean;
    reportMax: number;
    links: { index: string; preview: string; run: string; identity: string };
}

const TONES = { full: 'success', partial: 'warning', none: 'danger' } as const;

/** An Inertia visit for a plain link (the preview runs on GET and only reads). */
const visit = (event: MouseEvent<HTMLAnchorElement>) => {
    event.preventDefault();
    router.get(event.currentTarget.href, {}, { preserveScroll: true });
};

/**
 * Alamat Pendaftar (D-111): the state of the national region list, how many applicants still have a typed
 * address, a dry-run preview of the matching (nothing saved) and the save step after a confirmation.
 */
export default function Alamat() {
    const { available, version, manifest, pending, counts, preview, regionSet, reportMax, links, locale } =
        usePage<AlamatProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [saving, setSaving] = useState(false);
    const n = (value: number) => new Intl.NumberFormat(locale === 'en' ? 'en-GB' : 'id-ID').format(value);

    const save = async () => {
        const ok = await confirm({
            title: t('Referensi.addressSave'),
            description: t('Referensi.addressSaveConfirm'),
            confirmLabel: t('Referensi.addressSave'),
            cancelLabel: t('Referensi.cancel'),
        });
        if (ok) {
            router.post(links.run, {}, { onStart: () => setSaving(true), onFinish: () => setSaving(false) });
        }
    };

    return (
        <div className="flex max-w-5xl flex-col gap-6">
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Icon name="location-01" className="size-5 text-primary" />
                        {t('Referensi.addressListTitle')}
                    </CardTitle>
                </CardHeader>
                <CardContent className="flex flex-col gap-3 text-sm">
                    {available && manifest ? (
                        <>
                            <p>
                                {t('Referensi.addressListLoaded', [
                                    version,
                                    n(manifest.provinces),
                                    n(manifest.regencies),
                                    n(manifest.districts),
                                    n(manifest.villages),
                                ])}
                            </p>
                            <p className="text-muted-foreground">{t('Referensi.addressListSource')}</p>
                            {!regionSet && (
                                <Notice>
                                    {t('Referensi.addressRegionHint')}{' '}
                                    <a href={links.identity} className="font-medium underline underline-offset-4">
                                        {t('Referensi.addressRegionLink')}
                                    </a>
                                </Notice>
                            )}
                        </>
                    ) : (
                        <Notice tone="warning">{t('Referensi.addressNoList')}</Notice>
                    )}
                </CardContent>
            </Card>

            {available && (
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Icon name="map-pin" className="size-5 text-primary" />
                            {t('Referensi.addressCountTitle')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-3 text-sm">
                        <p>{t('Referensi.addressCounts', [n(counts.coded), n(counts.total)])}</p>
                        {pending > 0 ? (
                            <>
                                <p>{t('Referensi.addressPending', [n(pending)])}</p>
                                <div>
                                    <Button asChild variant={preview ? 'outline' : 'default'}>
                                        <a href={links.preview} onClick={visit}>
                                            <Icon name={preview ? 'refresh' : 'search'} />
                                            {preview
                                                ? t('Referensi.addressPreviewAgain')
                                                : t('Referensi.addressPreview')}
                                        </a>
                                    </Button>
                                </div>
                            </>
                        ) : (
                            <p className="text-muted-foreground">{t('Referensi.addressNothingPending')}</p>
                        )}
                    </CardContent>
                </Card>
            )}

            {preview && preview.checked > 0 && (
                <Card id="hasil">
                    <CardHeader>
                        <CardTitle>{t('Referensi.addressPreviewTitle')}</CardTitle>
                        <CardDescription>
                            {t('Referensi.addressPreviewSummary', [
                                n(preview.checked),
                                n(preview.full),
                                n(preview.partial),
                                n(preview.none),
                                n(preview.changed),
                            ])}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <p className="text-sm text-muted-foreground">{t('Referensi.addressPreviewNote')}</p>

                        {preview.rows.length > 0 && (
                            <div className="max-h-[32rem] overflow-auto rounded-md border">
                                <Table aria-label={t('Referensi.addressTableLabel')}>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="bg-muted/40">
                                                {t('Referensi.addressColName')}
                                            </TableHead>
                                            <TableHead className="bg-muted/40">
                                                {t('Referensi.addressColTyped')}
                                            </TableHead>
                                            <TableHead className="bg-muted/40">
                                                {t('Referensi.addressColResult')}
                                            </TableHead>
                                            <TableHead className="bg-muted/40">
                                                {t('Referensi.addressColStatus')}
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {preview.rows.map((row, index) => (
                                            <TableRow key={`${row.number}-${index}`} className="align-top">
                                                <TableCell className="min-w-40 whitespace-normal">
                                                    <span className="block font-medium">{row.name}</span>
                                                    <span className="font-mono text-xs text-muted-foreground">
                                                        {row.number}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="min-w-48 whitespace-normal">
                                                    {row.typed}
                                                </TableCell>
                                                <TableCell className="min-w-48 whitespace-normal">
                                                    {row.result || '-'}
                                                </TableCell>
                                                <TableCell className="min-w-36 whitespace-normal">
                                                    <StatusBadge
                                                        group="address"
                                                        status={row.status}
                                                        label={t(`Referensi.addressStatus.${row.status}`)}
                                                        tone={TONES[row.status]}
                                                    />
                                                    {row.unmatched.length > 0 && (
                                                        <span className="mt-1 block text-xs text-muted-foreground">
                                                            {t('Referensi.addressMissing', [row.unmatched.join(', ')])}
                                                        </span>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        )}
                        {preview.limited && (
                            <p className="text-sm text-muted-foreground">
                                {t('Referensi.addressPreviewMore', [reportMax])}
                            </p>
                        )}

                        {preview.changed > 0 && (
                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <a href={links.index} onClick={visit}>
                                        {t('Referensi.cancel')}
                                    </a>
                                </Button>
                                <Button
                                    type="button"
                                    disabled={saving}
                                    aria-busy={saving || undefined}
                                    onClick={() => void save()}
                                >
                                    <Icon
                                        name={saving ? 'loading' : 'tick-02'}
                                        className={saving ? 'animate-spin' : undefined}
                                    />
                                    {t('Referensi.addressSave')}
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}
            {dialog}
        </div>
    );
}

Alamat.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
