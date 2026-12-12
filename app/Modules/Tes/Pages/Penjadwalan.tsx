import { router, usePage } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, useConfirm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { isIsoDate, numberRange, previewQuery } from './penjadwalan/logic';
import type { PenjadwalanProps, Preview } from './penjadwalan/types';

const ALL = '__all';
const RULES = ['order', 'sessions', 'skip', 'keep'] as const;
const numbers = new Intl.NumberFormat('id-ID');

function Tile({ icon, label, value, note }: { icon: IconName; label: string; value: number; note: string }) {
    return (
        <Card className="gap-2 py-5">
            <CardContent className="flex items-start justify-between gap-3">
                <div>
                    <p className="text-sm text-muted-foreground">{label}</p>
                    <p className="mt-1 text-3xl font-semibold tabular-nums">{numbers.format(value)}</p>
                </div>
                <Icon name={icon} className="size-7 shrink-0 text-primary" />
            </CardContent>
            <CardContent>
                <p className="text-xs text-muted-foreground">{note}</p>
            </CardContent>
        </Card>
    );
}

/** Step 2: what the run would do, and the button that runs it after a confirmation. */
function PreviewCard({ preview, runUrl, sessionsUrl }: { preview: Preview; runUrl: string; sessionsUrl: string }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [sending, setSending] = useState(false);

    const run = async () => {
        const ok = await confirm({
            title: t('TesPenjadwalan.confirmTitle', [numbers.format(preview.placed)]),
            description: t('TesPenjadwalan.confirmText'),
            confirmLabel: t('TesPenjadwalan.confirmButton'),
        });
        if (!ok) return;
        router.post(
            runUrl,
            { gelombang: preview.wave, mulai: preview.from },
            { preserveScroll: true, onStart: () => setSending(true), onFinish: () => setSending(false) },
        );
    };

    let body: ReactNode;
    if (preview.eligible === 0) {
        body = (
            <EmptyState
                compact
                icon="task-done-02:rounded-bulk"
                title={t('TesPenjadwalan.previewEmpty')}
                description={t('TesPenjadwalan.previewEmptyText')}
            />
        );
    } else if (preview.placed === 0) {
        body = (
            <EmptyState
                compact
                icon="calendar-block-01:rounded-bulk"
                title={t('TesPenjadwalan.previewNoSeats')}
                description={t('TesPenjadwalan.previewNoSeatsText')}
                action={
                    <Button asChild variant="outline">
                        <a href={sessionsUrl}>
                            <Icon name="clock-01" />
                            {t('TesPenjadwalan.manageSessions')}
                        </a>
                    </Button>
                }
            />
        );
    } else {
        body = (
            <div className="flex flex-col gap-4">
                <p className="text-sm text-muted-foreground">{t('TesPenjadwalan.previewIntro')}</p>
                <div className="flex flex-wrap gap-2">
                    <Badge
                        variant="outline"
                        className="border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200"
                    >
                        <Icon name="checkmark-circle-02" />
                        {t('TesPenjadwalan.previewPlaced', [numbers.format(preview.placed)])}
                    </Badge>
                    {preview.unplaced > 0 && (
                        <Badge
                            variant="outline"
                            className="border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200"
                        >
                            <Icon name="alert-02" />
                            {t('TesPenjadwalan.previewUnplaced', [numbers.format(preview.unplaced)])}
                        </Badge>
                    )}
                </div>
                <div className="hidden overflow-x-auto rounded-md border md:block">
                    <Table aria-label={t('TesPenjadwalan.previewTable')}>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <TableHead>{t('TesPenjadwalan.colSession')}</TableHead>
                                <TableHead className="text-end">{t('TesPenjadwalan.colCount')}</TableHead>
                                <TableHead>{t('TesPenjadwalan.colNumbers')}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {preview.sessions.map((s) => (
                                <TableRow key={s.id}>
                                    <TableCell className="whitespace-normal">
                                        {s.sessionLabel && <span className="font-medium">{s.sessionLabel} · </span>}
                                        {s.label}
                                    </TableCell>
                                    <TableCell className="text-end font-semibold tabular-nums">
                                        {numbers.format(s.count)}
                                    </TableCell>
                                    <TableCell className="font-mono whitespace-nowrap">
                                        {numberRange(s.first, s.last, s.count)}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
                <ul className="divide-y rounded-md border md:hidden" aria-label={t('TesPenjadwalan.previewTable')}>
                    {preview.sessions.map((s) => (
                        <li key={s.id} className="flex flex-col gap-1 p-3 text-sm">
                            <div className="flex items-start justify-between gap-3">
                                <p className="min-w-0">
                                    {s.sessionLabel && <span className="block font-medium">{s.sessionLabel}</span>}
                                    {s.label}
                                </p>
                                <span className="shrink-0 font-semibold tabular-nums">{numbers.format(s.count)}</span>
                            </div>
                            <p className="font-mono break-all text-muted-foreground">
                                {numberRange(s.first, s.last, s.count)}
                            </p>
                        </li>
                    ))}
                </ul>
                {preview.unplaced > 0 && (
                    <Notice tone="warning">
                        <p className="font-medium">{t('TesPenjadwalan.unplacedHint')}</p>
                        <details className="mt-2">
                            <summary className="cursor-pointer font-medium">
                                {t('TesPenjadwalan.unplacedList', [numbers.format(preview.unplaced)])}
                            </summary>
                            <p className="mt-2 font-mono text-xs leading-relaxed break-words">
                                {preview.unplacedNumbers.join(', ')}
                            </p>
                        </details>
                    </Notice>
                )}
            </div>
        );
    }

    return (
        <Card id="hasil" className="scroll-mt-20" aria-labelledby="hasil-judul">
            <CardHeader>
                <CardTitle>
                    <h2 id="hasil-judul">{t('TesPenjadwalan.stepTwo')}</h2>
                </CardTitle>
                <CardDescription>{preview.summary}</CardDescription>
            </CardHeader>
            <CardContent>{body}</CardContent>
            {preview.placed > 0 && (
                <CardFooter className="border-t">
                    <Button type="button" onClick={run} disabled={sending} className="w-full sm:w-auto">
                        <Icon
                            name={sending ? 'loading' : 'calendar-check-in-01'}
                            className={sending ? 'animate-spin' : undefined}
                        />
                        {t('TesPenjadwalan.confirmButton')}
                    </Button>
                </CardFooter>
            )}
            {dialog}
        </Card>
    );
}

/**
 * Penjadwalan Otomatis (/admin/tes/penjadwalan, tes.atur): how many applicants wait for a seat, the options
 * (wave, start date), a preview of the run (dry run on the server: seats per session and who stays without
 * one) and the run itself after a confirmation. The order is fixed: registration order into sessions in time
 * order (D-060).
 */
export default function Penjadwalan() {
    const page = usePage<PenjadwalanProps>();
    const { options, waves, summary, perWave, eligibleNote, preview, links } = page.props;
    const t = useT();
    const [wave, setWave] = useState(options.wave);
    const [from, setFrom] = useState(options.from);
    const [dateError, setDateError] = useState<string | null>(options.dateError);
    const [loading, setLoading] = useState(false);

    const showPreview = (event: FormEvent) => {
        event.preventDefault();
        if (!isIsoDate(from)) {
            setDateError(t('TesPenjadwalan.err.dateInvalid'));
            return;
        }
        setDateError(null);
        router.get(page.url.split('?')[0] ?? page.url, previewQuery(wave, from), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
            onSuccess: () => document.getElementById('hasil')?.scrollIntoView({ block: 'start' }),
        });
    };

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <Tile
                    icon="user-multiple"
                    label={t('TesPenjadwalan.waitingTitle')}
                    value={summary.waiting}
                    note={t('TesPenjadwalan.waitingHelp')}
                />
                <Tile
                    icon="chair-01"
                    label={t('TesPenjadwalan.freeSeatsTitle')}
                    value={summary.freeSeats}
                    note={t('TesPenjadwalan.freeSeatsHelp', [summary.fromLabel])}
                />
                <Tile
                    icon="clock-01"
                    label={t('TesPenjadwalan.sessionsTitle')}
                    value={summary.openSessions}
                    note={t('TesPenjadwalan.sessionsHelp')}
                />
            </div>

            <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <Card className="xl:col-span-2">
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('TesPenjadwalan.stepOne')}</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form noValidate onSubmit={showPreview} className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="gelombang">{t('Tes.wave')}</Label>
                                <Select
                                    value={wave === '' ? ALL : wave}
                                    onValueChange={(v) => setWave(v === ALL ? '' : v)}
                                >
                                    <SelectTrigger
                                        id="gelombang"
                                        className="w-full"
                                        aria-describedby="gelombang-bantuan"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>{t('Tes.allWaves')}</SelectItem>
                                        {waves.map((w) => (
                                            <SelectItem key={w.value} value={w.value}>
                                                {w.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <p id="gelombang-bantuan" className="text-sm text-muted-foreground">
                                    {t('TesPenjadwalan.waveFieldHelp')}
                                </p>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="mulai">{t('TesPenjadwalan.fromDate')}</Label>
                                <Input
                                    id="mulai"
                                    type="date"
                                    value={from}
                                    onChange={(event) => setFrom(event.target.value)}
                                    required
                                    aria-invalid={dateError ? true : undefined}
                                    aria-describedby="mulai-bantuan"
                                />
                                <p
                                    id="mulai-bantuan"
                                    className={dateError ? 'text-sm text-destructive' : 'text-sm text-muted-foreground'}
                                >
                                    {dateError ?? t('TesPenjadwalan.fromDateHelp')}
                                </p>
                            </div>
                            <div className="sm:col-span-2">
                                <Button type="submit" disabled={loading} className="w-full sm:w-auto">
                                    <Icon
                                        name={loading ? 'loading' : 'view'}
                                        className={loading ? 'animate-spin' : undefined}
                                    />
                                    {t('TesPenjadwalan.previewButton')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('TesPenjadwalan.rulesTitle')}</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4 text-sm">
                        <ul className="flex flex-col gap-2">
                            {RULES.map((rule) => (
                                <li key={rule} className="flex gap-2">
                                    <Icon name="tick-02" className="mt-0.5 size-4 shrink-0 text-primary" />
                                    <span>{t(`TesPenjadwalan.rules.${rule}`)}</span>
                                </li>
                            ))}
                        </ul>
                        <p className="text-muted-foreground">{eligibleNote}</p>
                        <div>
                            <h3 className="mb-1 font-semibold">{t('TesPenjadwalan.waitingPerWave')}</h3>
                            {perWave.length === 0 ? (
                                <p className="text-muted-foreground">{t('TesPenjadwalan.noneWaiting')}</p>
                            ) : (
                                <dl className="divide-y">
                                    {perWave.map((row) => (
                                        <div key={row.label} className="flex justify-between gap-3 py-1.5">
                                            <dt className="text-muted-foreground">{row.label}</dt>
                                            <dd className="font-semibold tabular-nums">{numbers.format(row.count)}</dd>
                                        </div>
                                    ))}
                                </dl>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>

            {preview && <PreviewCard preview={preview} runUrl={links.run} sessionsUrl={links.sessions} />}
        </div>
    );
}

/** Links next to the page title. */
function HeaderActions() {
    const { links } = usePage<PenjadwalanProps>().props;
    const t = useT();

    return (
        <>
            <Button asChild variant="outline">
                <a href={links.participants}>
                    <Icon name="user-multiple" />
                    {t('TesPenjadwalan.viewParticipants')}
                </a>
            </Button>
            <Button asChild variant="outline">
                <a href={links.sessions}>
                    <Icon name="clock-01" />
                    {t('TesPenjadwalan.manageSessions')}
                </a>
            </Button>
        </>
    );
}

Penjadwalan.layout = (page: ReactNode) => <AdminLayout actions={<HeaderActions />}>{page}</AdminLayout>;
