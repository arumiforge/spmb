import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { ReopenDialog } from './persetujuan/ReopenDialog';
import { ScoreRoster } from './persetujuan/ScoreRoster';
import { approvedOf, countStatuses, draftsOf, filterRows } from './persetujuan/scores';
import { TextDialog } from './persetujuan/TextDialog';
import type { NilaiPersetujuanSesiProps } from './persetujuan/types';

const UI = 'NilaiPersetujuan.ui';

/**
 * Approval of the values of one session (/admin/tes/nilai/persetujuan/sesi/<id>): the values to read, "Setujui" for
 * the drafts of the ticked applicants, "Umumkan nilai" for every approved value of the session, "Buka lagi" with a
 * reason, and the committee's note. Whether parents see announced scores is the school's choice (D-273).
 */
export default function NilaiPersetujuanSesi() {
    const { components, rows, limits, abilities, actions, parentsSeeScores } = usePage<
        SharedProps & NilaiPersetujuanSesiProps
    >().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState(false);
    const [query, setQuery] = useState('');
    const [ticked, setTicked] = useState<ReadonlySet<number>>(new Set());
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [open, setOpen] = useState<{ kind: 'reopen' | 'note'; id: number } | null>(null);

    const visible = filterRows(rows, query);
    // Rows without a draft left (approved, or changed by somebody else) drop out of the choice by themselves.
    const targets = rows.filter((row) => ticked.has(row.id) && draftsOf(row).length > 0);
    const chosen = new Set(targets.map((row) => row.id));
    const drafts = targets.flatMap(draftsOf);
    const counts = countStatuses(rows);
    const announceable = approvedOf(rows);
    const parentsText = t(`${UI}.${parentsSeeScores ? 'publishParents' : 'publishHidden'}`);
    const shown = open === null ? undefined : rows.find((row) => row.id === open.id);

    const post = (url: string, data: Record<string, string | number | number[]>, onSuccess: () => void) => {
        setBusy(true);
        setErrors({});
        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onSuccess,
            onError: setErrors,
            onFinish: () => setBusy(false),
        });
    };

    const tick = (ids: number[], checked: boolean) =>
        setTicked((current) => {
            const next = new Set(current);
            for (const id of ids) {
                if (checked) next.add(id);
                else next.delete(id);
            }
            return next;
        });

    const approve = async () => {
        const incomplete = targets.filter((row) => row.values.length < components.length).length;
        const ok = await confirm({
            title: t(`${UI}.approveTitle`, { values: drafts.length, people: targets.length }),
            description: [
                t(`${UI}.approveText`),
                incomplete > 0 ? t(`${UI}.approveIncomplete`, { people: incomplete }) : '',
            ]
                .filter(Boolean)
                .join(' '),
            confirmLabel: t(`${UI}.approveConfirm`),
        });
        if (ok) post(actions.approve, { results: drafts.map((value) => value.id) }, () => setTicked(new Set()));
    };

    const publish = async () => {
        const ok = await confirm({
            title: t(`${UI}.publishConfirmTitle`, { count: announceable.length }),
            description: `${parentsText} ${t(`${UI}.publishConfirmText`)}`,
            confirmLabel: t(`${UI}.publishConfirm`),
        });
        if (ok) post(actions.publish, { results: announceable }, () => undefined);
    };

    const close = () => {
        setOpen(null);
        setErrors({});
    };

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <Notice>{t(`${UI}.about`)}</Notice>

            <dl className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                {(
                    [
                        [t(`${UI}.countPeople`), rows.length],
                        [t('Status.score.draft'), counts.draft],
                        [t('Status.score.approved'), counts.approved],
                        [t('Status.score.published'), counts.published],
                    ] as const
                ).map(([label, count]) => (
                    <div key={label} className="rounded-md border bg-card p-3 text-center">
                        <dt className="text-sm text-muted-foreground">{label}</dt>
                        <dd className="text-2xl font-semibold tabular-nums">{count}</dd>
                    </div>
                ))}
            </dl>

            <Card className="gap-4">
                <CardHeader>
                    <CardTitle>
                        <h2>{t(`${UI}.roster`)}</h2>
                    </CardTitle>
                    <CardDescription>{t(`${UI}.rosterHelp`)}</CardDescription>
                </CardHeader>
                <CardContent className="flex min-w-0 flex-col gap-4">
                    {components.length === 0 ? (
                        <Notice tone="warning">{t(`${UI}.noComponents`)}</Notice>
                    ) : rows.length === 0 ? (
                        <EmptyState
                            compact
                            icon="user-multiple:rounded-bulk"
                            title={t(`${UI}.noPeopleTitle`)}
                            description={t(`${UI}.noPeopleText`)}
                        />
                    ) : (
                        <>
                            <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
                                <div className="relative w-full lg:max-w-sm">
                                    <Icon
                                        name="search"
                                        className="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                                    />
                                    <Input
                                        type="search"
                                        value={query}
                                        onChange={(event) => setQuery(event.target.value)}
                                        placeholder={t(`${UI}.search`)}
                                        aria-label={t(`${UI}.search`)}
                                        className="h-11 ps-9 text-base md:text-sm"
                                    />
                                </div>
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center lg:ms-auto lg:flex-row-reverse">
                                    <Button
                                        type="button"
                                        className="h-11"
                                        data-testid="nilai-setujui"
                                        disabled={busy || drafts.length === 0}
                                        onClick={approve}
                                    >
                                        <Icon name="validation-approval" />
                                        {drafts.length > 0
                                            ? t(`${UI}.approveCount`, { count: drafts.length })
                                            : t(`${UI}.approve`)}
                                    </Button>
                                    {targets.length > 0 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            className="h-11"
                                            onClick={() => setTicked(new Set())}
                                        >
                                            <Icon name="cancel-01" />
                                            {t(`${UI}.clear`)}
                                        </Button>
                                    )}
                                    <p className="text-sm text-muted-foreground" aria-live="polite">
                                        {counts.draft === 0
                                            ? t(`${UI}.nothingWaiting`)
                                            : targets.length === 0
                                              ? t(`${UI}.chooseFirst`)
                                              : t(`${UI}.chosen`, { people: targets.length, values: drafts.length })}
                                    </p>
                                </div>
                            </div>
                            {visible.length === 0 ? (
                                <p className="py-6 text-center text-sm text-muted-foreground">{t(`${UI}.noMatch`)}</p>
                            ) : (
                                <ScoreRoster
                                    components={components}
                                    rows={visible}
                                    chosen={chosen}
                                    busy={busy}
                                    onToggle={(id, checked) => tick([id], checked)}
                                    onToggleAll={(checked) =>
                                        tick(
                                            visible.filter((row) => draftsOf(row).length > 0).map((row) => row.id),
                                            checked,
                                        )
                                    }
                                    onReopen={(row) => setOpen({ kind: 'reopen', id: row.id })}
                                    onNote={(row) => setOpen({ kind: 'note', id: row.id })}
                                />
                            )}
                        </>
                    )}
                </CardContent>
            </Card>

            {counts.approved + counts.published > 0 && (
                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle>
                            <h2>{t(`${UI}.publishTitle`)}</h2>
                        </CardTitle>
                        <CardDescription>{parentsText}</CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm" aria-live="polite">
                            {announceable.length > 0
                                ? t(`${UI}.publishReady`, { count: announceable.length })
                                : t(`${UI}.publishNone`)}
                        </p>
                        <Button
                            type="button"
                            className="h-11"
                            data-testid="nilai-umumkan"
                            disabled={busy || announceable.length === 0}
                            onClick={publish}
                        >
                            <Icon name="megaphone-01" />
                            {announceable.length > 0
                                ? t(`${UI}.publishCount`, { count: announceable.length })
                                : t(`${UI}.publish`)}
                        </Button>
                    </CardContent>
                </Card>
            )}

            {abilities.enter && (
                <Button asChild variant="outline" className="h-11 w-full sm:w-auto sm:self-start">
                    <Link href={actions.entry}>
                        <Icon name="note-edit" />
                        {t(`${UI}.toEntry`)}
                    </Link>
                </Button>
            )}

            {open?.kind === 'reopen' && shown && (
                <ReopenDialog
                    row={shown}
                    components={components}
                    limits={limits}
                    error={errors.reason}
                    busy={busy}
                    onSubmit={(results, reason) => post(actions.reopen, { results, reason }, close)}
                    onClose={close}
                />
            )}
            {open?.kind === 'note' && shown && (
                <TextDialog
                    title={t(`${UI}.noteFor`, { name: shown.name })}
                    description={t(`${UI}.noteText`)}
                    label={t(`${UI}.note`)}
                    help={t(`${UI}.noteHelp`, { max: limits.textMax })}
                    initial={shown.recommendation ?? ''}
                    max={limits.textMax}
                    lengthError={t(`${UI}.noteError`, { max: limits.textMax })}
                    submitLabel={t(`${UI}.noteSave`)}
                    submitIcon="floppy-disk"
                    error={errors.recommendation}
                    busy={busy}
                    onSubmit={(recommendation) => post(actions.note, { registration: shown.id, recommendation }, close)}
                    onClose={close}
                />
            )}
            {dialog}
        </div>
    );
}

NilaiPersetujuanSesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
