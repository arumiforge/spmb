import { router, usePage } from '@inertiajs/react';
import { useMemo, useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { DataTable, EmptyState, useConfirm, type DataTableColumn, type DataTableFilter } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { changeState, stateFromMeta, tableUrl } from '@/lib/table-query';
import { cn } from '@/lib/utils';

import { Announcements } from './hasil/Announcements';
import { AttachDialog } from './hasil/AttachDialog';
import { DecideDialog, type Decision } from './hasil/DecideDialog';
import { decideCounts, initialClass, listQuery, scopeCounts, scopePayload } from './hasil/logic';
import { ReasonDialog } from './hasil/ReasonDialog';
import { ResultCard } from './hasil/ResultCard';
import { AnnouncementCell, OutcomeCell, ScoreCell, StatusCell } from './hasil/ResultParts';
import { RowActions } from './hasil/RowActions';
import type { HasilSeleksiProps, ResultCounts, ResultRow, Scope } from './hasil/types';

const STATUS_FILTER: Array<[string, string]> = [
    ['belum', 'HasilSeleksi.outcomeNone'],
    ['draf', 'Status.admission.draft'],
    ['disetujui', 'Status.admission.approved'],
    ['diumumkan', 'Status.admission.published'],
];

const tiles: Array<{ key: keyof ResultCounts; label: string; tone?: string }> = [
    { key: 'total', label: 'HasilSeleksi.tileTotal' },
    { key: 'none', label: 'HasilSeleksi.tileNone' },
    { key: 'draft', label: 'HasilSeleksi.tileDraft', tone: 'text-amber-700 dark:text-amber-300' },
    { key: 'approved', label: 'HasilSeleksi.tileApproved', tone: 'text-sky-700 dark:text-sky-300' },
    { key: 'published', label: 'HasilSeleksi.tilePublished', tone: 'text-emerald-700 dark:text-emerald-300' },
];

type Deciding = { scope: Scope; rows: ResultRow[] };

/**
 * Hasil Seleksi (/admin/hasil-seleksi, pengumuman.kelola): the registrations of the current year with their
 * admission result. Filters, search and the score summary (Tes on); counts for the filter; decide one row or
 * several (the picked rows, or every row of the filter when none is picked). Approvers (pengumuman.setujui)
 * also approve, reopen with a reason, and attach approved results to a result announcement.
 */
export default function HasilSeleksi() {
    const page = usePage<HasilSeleksiProps>();
    const { results, year, options, announcements, show, access, limits, links, errors } = page.props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState(false);
    const [selected, setSelected] = useState<Map<number, ResultRow>>(new Map());
    const [deciding, setDeciding] = useState<Deciding | null>(null);
    const [reopening, setReopening] = useState<ResultRow | null>(null);
    const [attaching, setAttaching] = useState<Scope | null>(null);
    const counts = results.counts;
    const rowsOnPage = results.data;
    const bulkScope: Scope = useMemo(
        () => (selected.size > 0 ? { kind: 'selected', rows: [...selected.values()] } : { kind: 'filter', counts }),
        [selected, counts],
    );
    const bulkCounts = scopeCounts(bulkScope);

    const post = (url: string, data: Record<string, unknown>, onSuccess?: () => void) => {
        setBusy(true);
        router.post(url, data as never, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onSuccess?.(),
            onFinish: () => setBusy(false),
        });
    };

    const toggle = (row: ResultRow, checked: boolean) =>
        setSelected((current) => {
            const next = new Map(current);
            if (checked) next.set(row.id, row);
            else next.delete(row.id);
            return next;
        });

    const allOnPage = rowsOnPage.length > 0 && rowsOnPage.every((row) => selected.has(row.id));
    const someOnPage = rowsOnPage.some((row) => selected.has(row.id));
    const toggleAll = (checked: boolean) =>
        setSelected((current) => {
            const next = new Map(current);
            for (const row of rowsOnPage) {
                if (checked) next.set(row.id, row);
                else next.delete(row.id);
            }
            return next;
        });

    const clear = () => setSelected(new Map());

    const decide = (decision: Decision) => {
        if (!deciding) return;
        post(links.decide, { ...scopePayload(deciding.scope, page.url), ...decision }, () => {
            setDeciding(null);
            clear();
        });
    };

    const approve = async () => {
        if (!links.approve || bulkCounts.draft === 0) return;
        const ok = await confirm({
            title: t('HasilSeleksi.approveTitle', [bulkCounts.draft]),
            description: [
                t('HasilSeleksi.approveText'),
                bulkCounts.draftOnVisible > 0
                    ? t('HasilSeleksi.approveVisibleWarning', [bulkCounts.draftOnVisible])
                    : '',
            ]
                .filter(Boolean)
                .join(' '),
            confirmLabel: t('HasilSeleksi.approve'),
        });
        if (ok) {
            post(links.approve, scopePayload(bulkScope, page.url), clear);
        }
    };

    const showAnnouncement = (id: number) =>
        router.get(
            tableUrl(
                page.url,
                changeState(stateFromMeta(results.meta), { filters: { pengumuman: String(id) } }),
                results.meta,
            ),
            {},
            { preserveScroll: true },
        );

    const actions = (row: ResultRow) => (
        <RowActions
            row={row}
            canApprove={access.approve}
            busy={busy}
            onDecide={(target) => setDeciding({ scope: { kind: 'selected', rows: [target] }, rows: [target] })}
            onReopen={setReopening}
        />
    );

    const columns: DataTableColumn<ResultRow>[] = [
        {
            id: 'pilih',
            enableSorting: false,
            header: () => (
                <Checkbox
                    checked={allOnPage ? true : someOnPage ? 'indeterminate' : false}
                    onCheckedChange={(checked) => toggleAll(checked === true)}
                    aria-label={t('HasilSeleksi.selectAll')}
                />
            ),
            cell: ({ row }) => (
                <Checkbox
                    checked={selected.has(row.original.id)}
                    onCheckedChange={(checked) => toggle(row.original, checked === true)}
                    aria-label={t('HasilSeleksi.selectRow', [row.original.name])}
                />
            ),
        },
        {
            id: 'nomor',
            header: t('HasilSeleksi.colNumber'),
            cell: ({ row }) => <span className="font-mono whitespace-nowrap tabular-nums">{row.original.number}</span>,
        },
        {
            id: 'nama',
            header: t('HasilSeleksi.colName'),
            cell: ({ row }) => (
                <div className="flex min-w-40 flex-col gap-0.5">
                    <a
                        href={row.original.url}
                        className="font-medium underline-offset-4 hover:underline focus-visible:underline"
                        aria-label={t('HasilSeleksi.openDetail', [row.original.name])}
                    >
                        {row.original.name}
                    </a>
                    <span className="text-xs text-muted-foreground">
                        {row.original.className} · {row.original.waveName}
                    </span>
                    {row.original.session && (
                        <span className="text-xs text-muted-foreground">{row.original.session}</span>
                    )}
                </div>
            ),
        },
        ...(show.scores
            ? [
                  {
                      id: 'nilai',
                      header: t('HasilSeleksi.colScore'),
                      cell: ({ row }) => <ScoreCell row={row.original} />,
                  } satisfies DataTableColumn<ResultRow>,
              ]
            : []),
        {
            id: 'hasil',
            header: t('HasilSeleksi.colResult'),
            enableSorting: false,
            cell: ({ row }) => <OutcomeCell row={row.original} />,
        },
        {
            id: 'status',
            header: t('HasilSeleksi.colStatus'),
            enableSorting: false,
            cell: ({ row }) => <StatusCell row={row.original} />,
        },
        {
            id: 'pengumuman',
            header: t('HasilSeleksi.colAnnouncement'),
            enableSorting: false,
            cell: ({ row }) => <AnnouncementCell row={row.original} />,
        },
        {
            id: 'aksi',
            header: t('HasilSeleksi.colActions'),
            enableSorting: false,
            cell: ({ row }) => actions(row.original),
        },
    ];

    const filters: DataTableFilter[] = [
        {
            key: 'gelombang',
            label: t('HasilSeleksi.filterWave'),
            allLabel: t('HasilSeleksi.allWaves'),
            options: options.waves,
        },
        {
            key: 'kelas',
            label: t('HasilSeleksi.filterClass'),
            allLabel: t('HasilSeleksi.allClasses'),
            options: options.classes,
        },
        ...(show.scores && options.sessions.length > 0
            ? [
                  {
                      key: 'sesi',
                      label: t('HasilSeleksi.filterSession'),
                      allLabel: t('HasilSeleksi.allSessions'),
                      options: options.sessions,
                  },
              ]
            : []),
        {
            key: 'hasil',
            label: t('HasilSeleksi.filterOutcome'),
            allLabel: t('HasilSeleksi.allOutcomes'),
            options: [{ value: 'belum', label: t('HasilSeleksi.outcomeNone') }, ...options.outcomes],
        },
        {
            key: 'status',
            label: t('HasilSeleksi.filterStatus'),
            allLabel: t('HasilSeleksi.allStatus'),
            options: STATUS_FILTER.map(([value, key]) => ({ value, label: t(key) })),
        },
        ...(announcements.length > 0
            ? [
                  {
                      key: 'pengumuman',
                      label: t('HasilSeleksi.filterAnnouncement'),
                      allLabel: t('HasilSeleksi.allAnnouncements'),
                      options: [
                          { value: 'tanpa', label: t('HasilSeleksi.notAttached') },
                          ...announcements.map((item) => ({ value: String(item.id), label: item.title })),
                      ],
                  },
              ]
            : []),
    ];

    const deciderCounts = deciding ? decideCounts(deciding.scope) : null;
    const reopenAnnouncement = reopening?.result?.announcement ?? null;

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <Card className="gap-4 py-4">
                <CardContent className="flex flex-col gap-4 px-4">
                    <dl className="grid grid-cols-2 gap-2 sm:grid-cols-5">
                        {tiles.map((tile) => (
                            <div key={tile.key} className="rounded-md border bg-muted/30 p-2 text-center">
                                <dt className="text-xs text-muted-foreground">{t(tile.label)}</dt>
                                <dd
                                    className={cn('text-2xl font-semibold tabular-nums', tile.tone)}
                                    data-count={tile.key}
                                >
                                    {counts[tile.key]}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    <p className="text-sm text-muted-foreground" aria-live="polite" data-testid="hasil-scope">
                        {selected.size > 0
                            ? t('HasilSeleksi.scopeSelected', [selected.size])
                            : t('HasilSeleksi.scopeFilter', [counts.total])}
                    </p>
                    <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                        <Button
                            type="button"
                            className="h-11 sm:h-9"
                            disabled={busy || bulkCounts.total === 0}
                            onClick={() =>
                                setDeciding({
                                    scope: bulkScope,
                                    rows: bulkScope.kind === 'selected' ? bulkScope.rows : [],
                                })
                            }
                            data-testid="hasil-decide-bulk"
                        >
                            <Icon name="checkmark-badge-01" />
                            {t('HasilSeleksi.decideBulk')} ({decideCounts(bulkScope).saved})
                        </Button>
                        {access.approve && (
                            <>
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-11 sm:h-9"
                                    disabled={busy || bulkCounts.draft === 0}
                                    onClick={() => void approve()}
                                    data-testid="hasil-approve-bulk"
                                >
                                    <Icon name="validation-approval" />
                                    {t('HasilSeleksi.approveBulk')} ({bulkCounts.draft})
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-11 sm:h-9"
                                    disabled={busy || bulkCounts.attachable === 0}
                                    onClick={() => setAttaching(bulkScope)}
                                    data-testid="hasil-attach-bulk"
                                >
                                    <Icon name="megaphone-01" />
                                    {t('HasilSeleksi.attachBulk')} ({bulkCounts.attachable})
                                </Button>
                            </>
                        )}
                        {selected.size > 0 && (
                            <Button type="button" variant="ghost" className="h-11 sm:h-9" onClick={clear}>
                                <Icon name="cancel-01" />
                                {t('HasilSeleksi.clearSelection')}
                            </Button>
                        )}
                        {links.settings && (
                            <Button asChild variant="ghost" className="h-11 sm:ms-auto sm:h-9">
                                <a href={links.settings}>
                                    <Icon name="setting-01" />
                                    {t('HasilSeleksi.settingsLink')}
                                </a>
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>

            {access.approve && (
                <Announcements
                    announcements={announcements}
                    writeUrl={links.announcements}
                    onShow={(item) => showAnnouncement(item.id)}
                />
            )}

            {year === null && <Notice tone="warning">{t('HasilSeleksi.noYear')}</Notice>}

            <DataTable
                columns={columns}
                result={results}
                prop="results"
                caption={t('HasilSeleksi.tableLabel')}
                searchPlaceholder={t('HasilSeleksi.search')}
                getRowId={(row) => String(row.id)}
                filters={filters}
                card={(row) => (
                    <ResultCard
                        row={row}
                        showScores={show.scores}
                        selected={selected.has(row.id)}
                        onToggle={toggle}
                        actions={actions(row)}
                    />
                )}
                empty={
                    <EmptyState
                        compact
                        icon="user-multiple:rounded-bulk"
                        title={t('HasilSeleksi.emptyTitle')}
                        description={t('HasilSeleksi.emptyText')}
                    />
                }
            />

            {deciding && deciderCounts && (
                <DecideDialog
                    key={`decide-${deciding.rows.map((row) => row.id).join('-') || 'filter'}`}
                    open
                    onOpenChange={(open) => !open && setDeciding(null)}
                    title={
                        deciding.rows.length === 1 && deciding.rows[0]
                            ? t('HasilSeleksi.decideTitle', [deciding.rows[0].name])
                            : t('HasilSeleksi.decideTitleBulk', [deciderCounts.saved])
                    }
                    preview={
                        deciding.rows.length === 1 ? undefined : (
                            <div
                                className="flex flex-col gap-1 text-sm"
                                aria-live="polite"
                                data-testid="hasil-decide-preview"
                            >
                                <p className="font-medium">{t('HasilSeleksi.decidePreview', [deciderCounts.saved])}</p>
                                {deciderCounts.locked > 0 && (
                                    <p className="text-muted-foreground">
                                        {t('HasilSeleksi.decidePreviewLocked', [deciderCounts.locked])}
                                    </p>
                                )}
                            </div>
                        )
                    }
                    outcomes={options.outcomes}
                    classes={options.classes}
                    allowOwnClass={deciding.rows.length !== 1}
                    initial={{
                        hasil: deciding.rows.length === 1 ? (deciding.rows[0]?.result?.outcome ?? '') : '',
                        kelas: initialClass(deciding.rows),
                        catatan: deciding.rows.length === 1 ? (deciding.rows[0]?.result?.note ?? '') : '',
                    }}
                    noteMax={limits.note}
                    errors={errors ?? {}}
                    busy={busy}
                    disabled={deciderCounts.saved === 0}
                    onSubmit={decide}
                />
            )}

            {reopening && links.reopen && (
                <ReasonDialog
                    key={`reopen-${reopening.id}`}
                    open
                    onOpenChange={(open) => !open && setReopening(null)}
                    title={t('HasilSeleksi.reopenTitle', [reopening.name])}
                    notice={
                        reopenAnnouncement ? (
                            <Notice tone={reopenAnnouncement.visible ? 'warning' : 'info'}>
                                {t(
                                    reopenAnnouncement.visible
                                        ? 'HasilSeleksi.reopenVisible'
                                        : 'HasilSeleksi.reopenDetach',
                                    [reopenAnnouncement.title],
                                )}
                            </Notice>
                        ) : undefined
                    }
                    minLength={limits.reasonMin}
                    maxLength={limits.reasonMax}
                    error={errors?.alasan ?? null}
                    busy={busy}
                    onSubmit={(reason) =>
                        post(
                            links.reopen as string,
                            { registration_id: reopening.id, alasan: reason, query: listQuery(page.url) },
                            () => setReopening(null),
                        )
                    }
                />
            )}

            {attaching && links.attach && (
                <AttachDialog
                    open
                    onOpenChange={(open) => !open && setAttaching(null)}
                    announcements={announcements}
                    attachable={scopeCounts(attaching).attachable}
                    skipped={scopeCounts(attaching).total - scopeCounts(attaching).attachable}
                    writeUrl={links.announcements}
                    initial={announcements.length === 1 ? (announcements[0]?.id ?? null) : null}
                    error={errors?.pengumuman_id ?? null}
                    busy={busy}
                    onSubmit={(id) =>
                        post(
                            links.attach as string,
                            { ...scopePayload(attaching, page.url), pengumuman_id: id },
                            () => {
                                setAttaching(null);
                                clear();
                            },
                        )
                    }
                />
            )}
            {dialog}
        </div>
    );
}

HasilSeleksi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
