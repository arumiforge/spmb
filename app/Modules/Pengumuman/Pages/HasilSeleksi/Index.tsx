import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { DataTable, EmptyState, PageLayout, useConfirm, type DataTableFilter } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { AttachDialog } from './AttachDialog';
import { BulkBar } from './BulkBar';
import { resultColumns } from './columns';
import { DecideDialog } from './DecideDialog';
import { chosenCounts, countRows, current, filterKey, isChosen, nothing, target, toggle, withQuery } from './logic';
import { ReopenDialog } from './ReopenDialog';
import type { HasilSeleksiProps, ResultCounts, ResultOptions, ResultRow } from './types';

const UI = 'HasilSeleksi.ui';

type Open = { kind: 'decide'; row: ResultRow | null } | { kind: 'reopen'; row: ResultRow } | { kind: 'attach' } | null;

/**
 * Hasil Seleksi (`pengumuman.kelola`, D-156, D-274): the registrations of the active year with their scores (advice for
 * staff), and for holders of `pengumuman.setujui` the decision, approval and the announcement that shows it. All rules
 * are in ResultDecisions; this page previews who an action reaches.
 */
export default function Index() {
    const { results, options } = usePage<SharedProps & HasilSeleksiProps>().props;
    const t = useT();

    return (
        <PageLayout>
            {results && options ? (
                <Results results={results} options={options} />
            ) : (
                <EmptyState icon="calendar-03" title={t(`${UI}.noYearTitle`)} description={t(`${UI}.noYearText`)} />
            )}
        </PageLayout>
    );
}

function Results({ results, options }: { results: NonNullable<HasilSeleksiProps['results']>; options: ResultOptions }) {
    const page = usePage<SharedProps & HasilSeleksiProps>();
    const { scores, limits, abilities, actions } = page.props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const key = filterKey(results.meta);
    const [held, setHeld] = useState(() => nothing(key));
    const selection = current(held, key);
    const chosen = chosenCounts(selection, results.counts);
    const [open, setOpen] = useState<Open>(null);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const manage = abilities.approve && actions !== null ? actions : null;

    const show = (next: Open) => {
        setErrors({});
        setOpen(next);
    };

    const send = (url: string, data: Parameters<typeof router.post>[1]) => {
        setErrors({});
        router.post(withQuery(url, page.url), data, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setBusy(true),
            onSuccess: () => {
                setOpen(null);
                setHeld(nothing(key));
            },
            onError: setErrors,
            onFinish: () => setBusy(false),
        });
    };

    const approve = async () => {
        if (manage === null) return;

        const visible = chosen.draftVisible > 0 ? ` ${t(`${UI}.approveVisible`, { count: chosen.draftVisible })}` : '';
        const sure = await confirm({
            title: t(`${UI}.approveTitle`, { count: chosen.draft }),
            description: `${t(`${UI}.${chosen.draft > 0 ? 'approveText' : 'approveNothing'}`)}${visible}`,
            confirmLabel: t(`${UI}.approve`),
        });
        if (sure) send(manage.approve, target(selection));
    };

    const columns = resultColumns({
        t,
        scores,
        manage: manage && {
            busy,
            chosen: (row) => isChosen(selection, row),
            onToggle: (row, checked) => setHeld(toggle(selection, [row], checked, results.data)),
            onDecide: (row) => show({ kind: 'decide', row }),
            onReopen: (row) => show({ kind: 'reopen', row }),
        },
    });

    return (
        <div className="flex flex-col gap-4">
            <Counts counts={results.counts} />

            {results.counts.draftVisible > 0 ? (
                <Notice tone="warning">
                    {t(`${UI}.draftVisible`, { count: results.counts.draftVisible })}{' '}
                    <Link href={`${page.url.split('?')[0]}?filter[status]=draft`} className="font-medium underline">
                        {t(`${UI}.showDrafts`)}
                    </Link>
                </Notice>
            ) : null}
            {scores ? <Notice>{t(`${UI}.scoreAdvice`)}</Notice> : null}
            {manage ? null : <Notice>{t(`${UI}.readOnly`)}</Notice>}

            {manage && results.data.length > 0 ? (
                <BulkBar
                    all={selection.all}
                    counts={chosen}
                    matching={results.counts.total}
                    busy={busy}
                    onSelectPage={() => setHeld(toggle(selection, results.data, true))}
                    onSelectAll={() => setHeld({ key, all: true, rows: [] })}
                    onClear={() => setHeld(nothing(key))}
                    onDecide={() => show({ kind: 'decide', row: null })}
                    onApprove={approve}
                    onAttach={() => show({ kind: 'attach' })}
                />
            ) : null}

            <DataTable
                columns={columns}
                result={results}
                prop="results"
                caption={t(`${UI}.tableLabel`)}
                searchPlaceholder={t(`${UI}.search`)}
                filters={filtersOf(options, scores, t)}
                toolbar={
                    manage ? (
                        <Button asChild variant="outline">
                            <Link href={manage.settings}>
                                <Icon name="setting-01" />
                                {t(`${UI}.settingsLink`)}
                            </Link>
                        </Button>
                    ) : undefined
                }
                empty={
                    <EmptyState
                        compact
                        icon="user-search-01"
                        title={t(`${UI}.emptyTitle`)}
                        description={t(`${UI}.emptyText`)}
                    />
                }
                getRowId={(row) => String(row.id)}
            />

            {manage && open?.kind === 'decide' ? (
                <DecideDialog
                    row={open.row}
                    counts={open.row ? countRows([open.row]) : chosen}
                    options={options}
                    noteMax={limits.note}
                    errors={errors}
                    busy={busy}
                    onSubmit={(decision) =>
                        send(manage.decide, { ...(open.row ? { ids: [open.row.id] } : target(selection)), ...decision })
                    }
                    onClose={() => show(null)}
                />
            ) : null}
            {manage && open?.kind === 'attach' ? (
                <AttachDialog
                    counts={chosen}
                    announcements={options.announcements}
                    error={errors.announcement_id}
                    busy={busy}
                    onSubmit={(announcement) =>
                        send(manage.attach, { ...target(selection), announcement_id: announcement })
                    }
                    onClose={() => show(null)}
                />
            ) : null}
            {manage && open?.kind === 'reopen' ? (
                <ReopenDialog
                    row={open.row}
                    limits={limits}
                    error={errors.reason}
                    busy={busy}
                    onSubmit={(reason) => send(manage.reopen, { id: open.row.id, reason })}
                    onClose={() => show(null)}
                />
            ) : null}
            {dialog}
        </div>
    );
}

function Counts({ counts }: { counts: ResultCounts }) {
    const t = useT();
    const tiles = [
        ['countTotal', counts.total],
        ['countNone', counts.none],
        ['countDraft', counts.draft],
        ['countApproved', counts.approved],
        ['countPublished', counts.published],
    ] as const;

    return (
        <dl aria-label={t(`${UI}.counts`)} className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            {tiles.map(([label, count]) => (
                <div key={label} className="flex flex-col-reverse justify-end rounded-lg border px-4 py-3">
                    <dt className="text-sm text-muted-foreground">{t(`${UI}.${label}`)}</dt>
                    <dd className="text-2xl font-semibold tabular-nums">{count}</dd>
                </div>
            ))}
        </dl>
    );
}

function filtersOf(options: ResultOptions, scores: boolean, t: ReturnType<typeof useT>): DataTableFilter[] {
    return [
        { key: 'gelombang', label: t(`${UI}.filterWave`), allLabel: t(`${UI}.allWaves`), options: options.waves },
        { key: 'kelas', label: t(`${UI}.filterClass`), allLabel: t(`${UI}.allClasses`), options: options.classes },
        {
            key: 'hasil',
            label: t(`${UI}.filterOutcome`),
            allLabel: t(`${UI}.allOutcomes`),
            options: [{ value: 'belum', label: t(`${UI}.noResult`) }, ...options.outcomes],
        },
        {
            key: 'status',
            label: t(`${UI}.filterStatus`),
            allLabel: t(`${UI}.allStatus`),
            options: ['draft', 'approved', 'published'].map((value) => ({
                value,
                label: t(`Status.admission.${value}`),
            })),
        },
        {
            key: 'pengumuman',
            label: t(`${UI}.filterAnnouncement`),
            allLabel: t(`${UI}.allAnnouncements`),
            options: [
                { value: 'tanpa', label: t(`${UI}.notAttached`) },
                ...options.announcements.map(({ id, title }) => ({ value: String(id), label: title })),
            ],
        },
        ...(scores
            ? [
                  {
                      key: 'sesi',
                      label: t(`${UI}.filterSession`),
                      allLabel: t(`${UI}.allSessions`),
                      options: options.sessions,
                  },
              ]
            : []),
    ];
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
