import { Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { ConfirmDialog } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

export interface WaveResult {
    id: number;
    name: string;
    eligible: number;
    placed: number;
    left_over: number;
    free_seats: number;
}

export interface LastRunData {
    state: 'running' | 'done' | 'failed';
    placed: number;
    left_over: number;
    wave: string | null;
    from: string;
    started_at: string;
    finished_at: string | null;
}

export interface PenjadwalanProps {
    title: string;
    description: string;
    breadcrumbs: { label: string; url?: string }[];
    hasYear: boolean;
    waves: { id: number; name: string }[];
    filters: { gelombang: number | null; mulai: string };
    preview: { waves: WaveResult[]; placed: number; leftOver: number } | null;
    rules: { statuses: string[]; completeDocuments: boolean };
    lastRun: LastRunData | null;
    sessionsUrl: string;
    generatorUrl: string;
    indexUrl: string;
    runUrl: string;
}

const selectClass =
    'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm';

const number = (value: number) => value.toLocaleString('id-ID');

/**
 * "Penjadwalan Otomatis" (D-059, D-060): pick a wave (or all) and a start date, see per wave how many applicants
 * without a seat would be placed and how many are left over, then run it. The run is a queued job that checks every
 * seat again (D-151) and never moves anyone who already has a seat; its counts show under "Penjadwalan terakhir".
 */
export default function Penjadwalan() {
    const { hasYear, waves, filters, preview, rules, lastRun, sessionsUrl, generatorUrl, indexUrl, runUrl } = usePage<
        SharedProps & PenjadwalanProps
    >().props;
    const t = useT();
    const [wave, setWave] = useState<string>(filters.gelombang === null ? '' : String(filters.gelombang));
    const [from, setFrom] = useState(filters.mulai);

    if (!hasYear) {
        return (
            <Notice tone="warning">{t.or('TesPenjadwalan.alloc.noYear', 'Belum ada tahun ajaran yang aktif.')}</Notice>
        );
    }

    const choice = { ...(wave === '' ? {} : { gelombang: wave }), mulai: from };
    const look = (event: FormEvent) => {
        event.preventDefault();
        router.get(indexUrl, { ...choice, lihat: 1 }, { preserveState: true, preserveScroll: true });
    };
    const run = () =>
        new Promise((resolve, reject) => {
            router.post(runUrl, choice, { preserveScroll: true, onSuccess: resolve, onError: reject });
        });
    const shownChoice =
        preview !== null &&
        (filters.gelombang === null ? '' : String(filters.gelombang)) === wave &&
        filters.mulai === from;

    return (
        <div className="flex flex-col gap-6">
            {lastRun !== null && <LastRun run={lastRun} sessionsUrl={sessionsUrl} />}

            <Card>
                <CardHeader>
                    <CardTitle>{t.or('TesPenjadwalan.alloc.rulesTitle', 'Aturan penjadwalan')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <ul className="list-disc space-y-1 ps-5 text-sm">
                        <li>
                            {t.or('TesPenjadwalan.alloc.ruleStatuses', 'Hanya pendaftar dengan status: {statuses}.', {
                                statuses: rules.statuses.join(', '),
                            })}
                        </li>
                        {rules.completeDocuments && (
                            <li>
                                {t.or(
                                    'TesPenjadwalan.alloc.ruleDocuments',
                                    'Hanya pendaftar yang berkasnya sudah lengkap.',
                                )}
                            </li>
                        )}
                        <li>
                            {t.or(
                                'TesPenjadwalan.alloc.ruleOrder',
                                'Urutan: gelombang lebih awal dulu, lalu yang lebih dulu mendaftar.',
                            )}
                        </li>
                        <li>
                            {t.or(
                                'TesPenjadwalan.alloc.ruleSessions',
                                'Sesi yang dipakai: aktif dan bukan hari libur tes.',
                            )}
                        </li>
                        <li>
                            {t.or(
                                'TesPenjadwalan.alloc.ruleNoMove',
                                'Pendaftar yang sudah punya jadwal tidak dipindah.',
                            )}
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardContent>
                    <form onSubmit={look} className="grid items-end gap-4 sm:grid-cols-[1fr_1fr_auto]" noValidate>
                        <div className="grid gap-2">
                            <Label htmlFor="gelombang">{t.or('TesPenjadwalan.alloc.wave', 'Gelombang')}</Label>
                            <select
                                id="gelombang"
                                className={selectClass}
                                value={wave}
                                onChange={(event) => setWave(event.target.value)}
                            >
                                <option value="">{t.or('TesPenjadwalan.alloc.allWaves', 'Semua gelombang')}</option>
                                {waves.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="mulai">{t.or('TesPenjadwalan.alloc.from', 'Mulai dari tanggal')}</Label>
                            <Input
                                id="mulai"
                                type="date"
                                value={from}
                                onChange={(event) => setFrom(event.target.value)}
                                aria-describedby="mulai-hint"
                            />
                        </div>
                        <Button type="submit">
                            <Icon name="view" />
                            {t.or('TesPenjadwalan.alloc.previewButton', 'Lihat Hasilnya')}
                        </Button>
                        <p id="mulai-hint" className="text-sm text-muted-foreground sm:col-span-3">
                            {t.or(
                                'TesPenjadwalan.alloc.fromHint',
                                'Hanya sesi pada tanggal ini dan sesudahnya yang dipakai.',
                            )}
                        </p>
                    </form>
                </CardContent>
            </Card>

            {preview !== null && (
                <Result preview={preview} canRun={shownChoice} onRun={run} generatorUrl={generatorUrl} />
            )}
        </div>
    );
}

function Result({
    preview,
    canRun,
    onRun,
    generatorUrl,
}: {
    preview: NonNullable<PenjadwalanProps['preview']>;
    canRun: boolean;
    onRun: () => Promise<unknown>;
    generatorUrl: string;
}) {
    const t = useT();
    const eligible = preview.waves.reduce((sum, wave) => sum + wave.eligible, 0);

    return (
        <section id="hasil" aria-labelledby="hasil-judul">
            <Card>
                <CardHeader>
                    <CardTitle id="hasil-judul">
                        {t.or('TesPenjadwalan.alloc.resultTitle', 'Hasil yang akan terjadi')}
                    </CardTitle>
                    <CardDescription>
                        {t.or('TesPenjadwalan.alloc.freeHint', 'Kursi kosong bisa terhitung lebih dari sekali.')}
                    </CardDescription>
                </CardHeader>
                <CardContent className="flex flex-col gap-4">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t.or('TesPenjadwalan.alloc.colWave', 'Gelombang')}</TableHead>
                                    <TableHead className="text-right">
                                        {t.or('TesPenjadwalan.alloc.colEligible', 'Belum punya jadwal')}
                                    </TableHead>
                                    <TableHead className="text-right">
                                        {t.or('TesPenjadwalan.alloc.colPlaced', 'Akan dijadwalkan')}
                                    </TableHead>
                                    <TableHead className="text-right">
                                        {t.or('TesPenjadwalan.alloc.colLeftOver', 'Tidak kebagian kursi')}
                                    </TableHead>
                                    <TableHead className="text-right">
                                        {t.or('TesPenjadwalan.alloc.colFree', 'Kursi kosong')}
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {preview.waves.map((wave) => (
                                    <TableRow key={wave.id}>
                                        <TableCell>{wave.name}</TableCell>
                                        <TableCell className="text-right">{number(wave.eligible)}</TableCell>
                                        <TableCell className="text-right">{number(wave.placed)}</TableCell>
                                        <TableCell className="text-right">{number(wave.left_over)}</TableCell>
                                        <TableCell className="text-right">{number(wave.free_seats)}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                            {preview.waves.length > 1 && (
                                <TableFooter>
                                    <TableRow>
                                        <TableCell>{t.or('TesPenjadwalan.alloc.total', 'Jumlah')}</TableCell>
                                        <TableCell className="text-right">{number(eligible)}</TableCell>
                                        <TableCell className="text-right">{number(preview.placed)}</TableCell>
                                        <TableCell className="text-right">{number(preview.leftOver)}</TableCell>
                                        <TableCell />
                                    </TableRow>
                                </TableFooter>
                            )}
                        </Table>
                    </div>

                    {eligible === 0 && (
                        <Notice tone="info">
                            {t.or(
                                'TesPenjadwalan.alloc.nothing',
                                'Tidak ada pendaftar yang perlu dijadwalkan saat ini.',
                            )}
                        </Notice>
                    )}
                    {preview.leftOver > 0 && (
                        <Notice tone="warning">
                            <span>
                                {t.or('TesPenjadwalan.alloc.leftOverHint', '{count} pendaftar belum kebagian kursi.', {
                                    count: number(preview.leftOver),
                                })}{' '}
                                <Link href={generatorUrl} className="font-medium underline">
                                    {t.or('TesPenjadwalan.alloc.makeSessions', 'Buat Banyak Sesi')}
                                </Link>
                            </span>
                        </Notice>
                    )}

                    {preview.placed > 0 && (
                        <div>
                            <ConfirmDialog
                                title={t.or(
                                    'TesPenjadwalan.alloc.confirmTitle',
                                    'Jadwalkan {count} pendaftar sekarang?',
                                    {
                                        count: number(preview.placed),
                                    },
                                )}
                                description={t.or(
                                    'TesPenjadwalan.alloc.confirmText',
                                    'Mereka langsung mendapat sesi dan nomor kursi. Pendaftar yang sudah punya jadwal tidak akan dipindah.',
                                )}
                                confirmLabel={t.or('TesPenjadwalan.alloc.runButton', 'Jadwalkan Sekarang')}
                                cancelLabel={t.or('TesPenjadwalan.cancel', 'Batal')}
                                onConfirm={onRun}
                                trigger={
                                    <Button type="button" disabled={!canRun}>
                                        <Icon name="time-schedule" />
                                        {t.or('TesPenjadwalan.alloc.runButton', 'Jadwalkan Sekarang')}
                                    </Button>
                                }
                            />
                        </div>
                    )}
                </CardContent>
            </Card>
        </section>
    );
}

function LastRun({ run, sessionsUrl }: { run: LastRunData; sessionsUrl: string }) {
    const t = useT();
    const when = run.finished_at
        ? new Date(run.finished_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
        : null;

    return (
        <Card id="terakhir">
            <CardHeader>
                <CardTitle>{t.or('TesPenjadwalan.alloc.lastRunTitle', 'Penjadwalan terakhir')}</CardTitle>
                {when !== null && (
                    <CardDescription>
                        {t.or('TesPenjadwalan.alloc.lastRunWhen', 'Selesai {when}', { when })}
                    </CardDescription>
                )}
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                {run.state === 'running' && (
                    <Notice tone="info">
                        {t.or('TesPenjadwalan.alloc.lastRunRunning', 'Penjadwalan sedang berjalan.')}
                    </Notice>
                )}
                {run.state === 'done' && (
                    <Notice tone={run.left_over > 0 ? 'warning' : 'success'}>
                        {t.or(
                            'TesPenjadwalan.alloc.lastRunDone',
                            '{placed} pendaftar dijadwalkan, {leftOver} belum kebagian kursi.',
                            {
                                placed: number(run.placed),
                                leftOver: number(run.left_over),
                            },
                        )}
                    </Notice>
                )}
                {run.state === 'failed' && (
                    <Notice tone="error">
                        {t.or('TesPenjadwalan.alloc.lastRunFailed', 'Penjadwalan terakhir gagal.')}
                    </Notice>
                )}
                <div className="flex flex-wrap gap-3">
                    {run.state === 'running' ? (
                        <Button type="button" variant="outline" onClick={() => router.reload()}>
                            <Icon name="refresh" />
                            {t.or('TesPenjadwalan.alloc.reload', 'Muat Ulang')}
                        </Button>
                    ) : (
                        <Button variant="outline" asChild>
                            <Link href={sessionsUrl}>{t.or('TesPenjadwalan.alloc.seeSessions', 'Lihat Sesi Tes')}</Link>
                        </Button>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

Penjadwalan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
