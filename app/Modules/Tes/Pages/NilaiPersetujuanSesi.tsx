import { router, usePage } from '@inertiajs/react';
import { useMemo, useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { bulkTargets, filterRows, type BulkAction } from './persetujuan/logic';
import { ScoreTable } from './persetujuan/ScoreTable';
import { TextDialog } from './persetujuan/TextDialog';
import type {
    NilaiPersetujuanSesiProps,
    ScoreCell,
    ScoreComponent,
    ScoreRow,
    SessionScoreCounts,
} from './persetujuan/types';

const REASON_MIN = 5;
const TEXT_MAX = 255;

const tiles: Array<{ key: keyof SessionScoreCounts; label: string; tone?: string }> = [
    { key: 'seated', label: 'TesNilaiPersetujuan.tileSeated' },
    { key: 'complete', label: 'TesNilaiPersetujuan.tileComplete' },
    { key: 'draft', label: 'TesNilaiPersetujuan.tileDraft', tone: 'text-amber-700 dark:text-amber-300' },
    { key: 'approved', label: 'TesNilaiPersetujuan.tileApproved', tone: 'text-sky-700 dark:text-sky-300' },
    { key: 'published', label: 'TesNilaiPersetujuan.tilePublished', tone: 'text-emerald-700 dark:text-emerald-300' },
];

type Reopening = { row: ScoreRow; cell: ScoreCell; component: ScoreComponent };

/**
 * Nilai per sesi for approval (/admin/tes/nilai/persetujuan/sesi/<id>, nilai.setujui): the counts, the read-only
 * roster with every component's value and status, and the actions. "Setujui" takes the chosen complete rows
 * with drafts (or all of them), "Umumkan" the chosen fully approved rows (or all of them); each asks first and
 * names the count. "Buka lagi" asks for a reason; "Catatan" keeps the committee note, never shown to parents.
 */
export default function NilaiPersetujuanSesi() {
    const { components, rows, counts, links, errors } = usePage<NilaiPersetujuanSesiProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState(false);
    const [query, setQuery] = useState('');
    const [selected, setSelected] = useState<Set<number>>(new Set());
    const [reopening, setReopening] = useState<Reopening | null>(null);
    const [noting, setNoting] = useState<ScoreRow | null>(null);
    const visible = useMemo(() => filterRows(rows, query), [rows, query]);

    // Forget chosen rows that are no longer on the page (after a reload).
    const chosen = useMemo(
        () => new Set(rows.filter((row) => selected.has(row.id)).map((row) => row.id)),
        [rows, selected],
    );
    const approveTargets = bulkTargets(rows, chosen, 'approve');
    const publishTargets = bulkTargets(rows, chosen, 'publish');

    const post = (
        url: string,
        data: Record<string, unknown>,
        done?: { onSuccess?: () => void; onError?: () => void },
    ) => {
        setBusy(true);
        router.post(url, data as never, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => done?.onSuccess?.(),
            onError: () => done?.onError?.(),
            onFinish: () => setBusy(false),
        });
    };

    const bulk = async (action: BulkAction) => {
        const targets = action === 'approve' ? approveTargets : publishTargets;
        if (targets.length === 0) {
            return;
        }
        const ok = await confirm({
            title: t(action === 'approve' ? 'TesNilaiPersetujuan.approveTitle' : 'TesNilaiPersetujuan.publishTitle', [
                targets.length,
            ]),
            description: t(
                action === 'approve' ? 'TesNilaiPersetujuan.approveText' : 'TesNilaiPersetujuan.publishText',
            ),
            confirmLabel: t(action === 'approve' ? 'TesNilaiPersetujuan.approve' : 'TesNilaiPersetujuan.publish'),
        });
        if (!ok) {
            return;
        }
        post(
            action === 'approve' ? links.approve : links.publish,
            {
                registration_ids: chosen.size > 0 ? targets.map((row) => row.id) : [],
            },
            { onSuccess: () => setSelected(new Set()) },
        );
    };

    const toggle = (id: number, checked: boolean) =>
        setSelected((current) => {
            const next = new Set(current);
            if (checked) next.add(id);
            else next.delete(id);
            return next;
        });

    const toggleAll = (checked: boolean) =>
        setSelected((current) => {
            const next = new Set(current);
            for (const row of visible) {
                if (checked) next.add(row.id);
                else next.delete(row.id);
            }
            return next;
        });

    const label = (action: BulkAction, count: number) => {
        if (chosen.size > 0) {
            return `${t(action === 'approve' ? 'TesNilaiPersetujuan.approveSelected' : 'TesNilaiPersetujuan.publishSelected')} (${count})`;
        }
        return `${t(action === 'approve' ? 'TesNilaiPersetujuan.approveAll' : 'TesNilaiPersetujuan.publishAll')} (${count})`;
    };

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
                    <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                        <Button
                            type="button"
                            className="h-11 sm:h-9"
                            disabled={busy || approveTargets.length === 0}
                            onClick={() => void bulk('approve')}
                            data-testid="nilai-setujui"
                        >
                            <Icon name="validation-approval" />
                            {label('approve', approveTargets.length)}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 sm:h-9"
                            disabled={busy || publishTargets.length === 0}
                            onClick={() => void bulk('publish')}
                            data-testid="nilai-umumkan"
                        >
                            <Icon name="megaphone-01" />
                            {label('publish', publishTargets.length)}
                        </Button>
                        {chosen.size > 0 && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="h-11 sm:h-9"
                                onClick={() => setSelected(new Set())}
                            >
                                <Icon name="cancel-01" />
                                {t('TesNilaiPersetujuan.clearSelection')}
                            </Button>
                        )}
                        <div className="flex flex-col gap-2 sm:ms-auto sm:flex-row">
                            {links.entry && (
                                <Button asChild variant="outline" className="h-11 sm:h-9">
                                    <a href={links.entry}>
                                        <Icon name="note-edit" />
                                        {t('TesNilaiPersetujuan.entry')}
                                    </a>
                                </Button>
                            )}
                            <Button asChild variant="ghost" className="h-11 sm:h-9">
                                <a href={links.back}>
                                    <Icon name="arrow-left-01-round" />
                                    {t('TesNilaiPersetujuan.back')}
                                </a>
                            </Button>
                        </div>
                    </div>
                    {chosen.size > 0 && (
                        <p className="text-sm text-muted-foreground" aria-live="polite">
                            {t('TesNilaiPersetujuan.selected', [chosen.size])}
                        </p>
                    )}
                </CardContent>
            </Card>

            <Card className="gap-4">
                <CardHeader className="flex min-w-0 flex-col gap-3 px-4 sm:px-6">
                    <CardTitle>
                        <h2>{t('TesNilaiPersetujuan.rosterTitle')}</h2>
                    </CardTitle>
                    <CardDescription>{t('TesNilaiPersetujuan.rosterHelp')}</CardDescription>
                    {rows.length > 0 && (
                        <div className="relative w-full sm:max-w-sm">
                            <Icon
                                name="search"
                                className="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                type="search"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder={t('TesNilaiPersetujuan.searchRoster')}
                                aria-label={t('TesNilaiPersetujuan.searchRoster')}
                                className="h-11 ps-9 text-base sm:h-9 sm:text-sm"
                            />
                        </div>
                    )}
                </CardHeader>
                <CardContent className="px-4 sm:px-6">
                    {components.length === 0 ? (
                        <Notice tone="warning">{t('TesNilaiPersetujuan.noComponents')}</Notice>
                    ) : rows.length === 0 ? (
                        <EmptyState
                            compact
                            icon="user-multiple:rounded-bulk"
                            title={t('TesNilaiPersetujuan.notSeated')}
                            description={t('TesNilaiPersetujuan.notSeatedText')}
                        />
                    ) : (
                        <ScoreTable
                            components={components}
                            rows={visible}
                            selected={chosen}
                            busy={busy}
                            onToggle={toggle}
                            onToggleAll={toggleAll}
                            onReopen={(row, cell, component) => setReopening({ row, cell, component })}
                            onNote={setNoting}
                        />
                    )}
                </CardContent>
            </Card>

            {reopening && (
                <TextDialog
                    key={`reopen-${reopening.cell.resultId}`}
                    open
                    onOpenChange={(open) => !open && setReopening(null)}
                    title={t('TesNilaiPersetujuan.reopenTitle', [reopening.component.name])}
                    description={t('TesNilaiPersetujuan.reopenText', [reopening.component.name, reopening.row.name])}
                    notice={
                        reopening.cell.status === 'published' ? (
                            <Notice tone="warning">{t('TesNilaiPersetujuan.reopenPublished')}</Notice>
                        ) : undefined
                    }
                    label={t('TesNilaiPersetujuan.reason')}
                    help={t('TesNilaiPersetujuan.reasonHelp')}
                    minLength={REASON_MIN}
                    maxLength={TEXT_MAX}
                    tooShort={t('TesNilaiPersetujuan.reasonRequired')}
                    tooLong={t('TesNilaiPersetujuan.reasonTooLong')}
                    submitLabel={t('TesNilaiPersetujuan.reopen')}
                    submitIcon="square-unlock-02"
                    cancelLabel={t('TesNilaiPersetujuan.cancel')}
                    tone="destructive"
                    error={errors?.alasan ?? null}
                    busy={busy}
                    onSubmit={(reason) =>
                        post(
                            links.reopen,
                            { result_id: reopening.cell.resultId, alasan: reason },
                            { onSuccess: () => setReopening(null) },
                        )
                    }
                />
            )}

            {noting && (
                <TextDialog
                    key={`note-${noting.id}`}
                    open
                    onOpenChange={(open) => !open && setNoting(null)}
                    title={t('TesNilaiPersetujuan.noteTitle', [noting.name])}
                    description={t('TesNilaiPersetujuan.noteText')}
                    label={t('TesNilaiPersetujuan.noteLabel')}
                    help={t('TesNilaiPersetujuan.noteHelp')}
                    initial={noting.recommendation ?? ''}
                    maxLength={TEXT_MAX}
                    tooLong={t('TesNilaiPersetujuan.noteTooLong')}
                    submitLabel={t('TesNilaiPersetujuan.noteSave')}
                    submitIcon="floppy-disk"
                    cancelLabel={t('TesNilaiPersetujuan.cancel')}
                    error={errors?.catatan ?? null}
                    busy={busy}
                    onSubmit={(text) =>
                        post(
                            links.note,
                            { registration_id: noting.id, catatan: text },
                            { onSuccess: () => setNoting(null) },
                        )
                    }
                />
            )}
            {dialog}
        </div>
    );
}

NilaiPersetujuanSesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
