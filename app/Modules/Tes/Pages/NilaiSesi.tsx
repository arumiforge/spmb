import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useEffectEvent, useMemo, useRef, useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { useIsMobile } from '@/hooks/use-mobile';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { ScoreCards, ScoreTable } from './nilai/ScoreRows';
import { changes, lostErrors, type Edits } from './nilai/sheet';
import type { NilaiSesiProps } from './nilai/types';

/**
 * The score sheet of one session (`tes.nilai.sesi`, D-123, D-155): a row per applicant, a box per component and one
 * note. Only the changed boxes are sent; a refused save keeps everything that was typed and shows each message at its
 * box.
 */
export default function NilaiSesi() {
    const { otherYear, components, rows, counts, limits, actions, links, errors } = usePage<
        SharedProps & NilaiSesiProps
    >().props;
    const t = useT();
    const phone = useIsMobile();
    const sheet = useRef<HTMLDivElement>(null);
    const [edits, setEdits] = useState<Edits>({});
    // Messages of the last save that staff already answered by typing in the box.
    const [answered, setAnswered] = useState<ReadonlySet<string>>(new Set());
    const [saving, setSaving] = useState(false);
    const [hint, setHint] = useState('');
    const saved = useRef(false);

    const { payload, count } = useMemo(() => changes(rows, components, edits), [rows, components, edits]);
    const messages = useMemo(() => {
        const shown: Record<string, string> = {};

        for (const [key, message] of Object.entries(errors ?? {}) as [string, string][]) {
            const box = key.replace(/^rows\./, '');

            if (!answered.has(box)) shown[box] = message;
        }

        return shown;
    }, [errors, answered]);
    const lost = useMemo(() => lostErrors((errors ?? {}) as Record<string, string>, rows), [errors, rows]);
    const canType = components.length > 0 && rows.some((row) => row.canEnter);

    const goTo = (box: string | null) => {
        const field = box === null ? null : sheet.current?.querySelector<HTMLElement>(`[data-box="${box}"]`);
        field?.focus();
        if (field instanceof HTMLInputElement) field.select();
    };

    const type = (box: string, value: string) => {
        setHint('');
        setEdits((before) => ({ ...before, [box]: value }));
        setAnswered((before) => new Set([...before, box, box.split('.')[0]!]));
    };

    const save = () => {
        if (saving) return;

        if (count === 0) {
            setHint(t('NilaiIsi.ui.nothingToSave'));

            return;
        }

        const sent = edits;
        router.post(
            actions.save,
            { rows: payload },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    saved.current = true;
                    setSaving(true);
                },
                onSuccess: () => {
                    setAnswered(new Set());
                    // What was typed while the save was on its way stays.
                    setEdits((now) =>
                        Object.fromEntries(Object.entries(now).filter(([box, value]) => sent[box] !== value)),
                    );
                },
                onError: () => {
                    setAnswered(new Set());
                    requestAnimationFrame(() =>
                        sheet.current?.querySelector<HTMLElement>('[data-box][aria-invalid="true"]')?.focus(),
                    );
                },
                onFinish: () => {
                    saved.current = false;
                    setSaving(false);
                },
            },
        );
    };

    const onKey = useEffectEvent((event: KeyboardEvent) => {
        if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 's') {
            event.preventDefault();
            if (canType) save();
        }
    });
    const staysHere = useEffectEvent(() => count > 0 && !saved.current && !window.confirm(t('NilaiIsi.ui.leave')));

    useEffect(() => {
        const listener = (event: KeyboardEvent) => onKey(event);
        window.addEventListener('keydown', listener);

        return () => window.removeEventListener('keydown', listener);
    }, []);

    const dirty = count > 0;
    useEffect(() => {
        if (!dirty) return;

        const unload = (event: BeforeUnloadEvent) => event.preventDefault();
        window.addEventListener('beforeunload', unload);
        const stop = router.on('before', (event) => {
            const { prefetch, method } = event.detail.visit;

            if (!prefetch && method === 'get' && staysHere()) return false;
        });

        return () => {
            window.removeEventListener('beforeunload', unload);
            stop();
        };
    }, [dirty]);

    const Rows = phone ? ScoreCards : ScoreTable;

    return (
        <div className="flex flex-col gap-6">
            <Button asChild variant="outline" className="self-start">
                <Link href={links.back}>
                    <Icon name="arrow-left-01-round" flipRtl />
                    {t('NilaiIsi.ui.back')}
                </Link>
            </Button>

            {otherYear === null ? null : <Notice>{t('NilaiIsi.ui.otherYear', { year: otherYear })}</Notice>}

            {rows.length === 0 ? (
                <EmptyState
                    icon="inbox"
                    title={t('NilaiIsi.ui.rosterEmptyTitle')}
                    description={t('NilaiIsi.ui.rosterEmptyText')}
                />
            ) : (
                <>
                    <dl className="grid grid-cols-3 gap-3 sm:max-w-lg">
                        <Count label={t('NilaiIsi.ui.seated')} value={counts.seated} />
                        <Count label={t('NilaiIsi.ui.eligible')} value={counts.eligible} />
                        <Count label={t('NilaiIsi.ui.completeCount')} value={counts.complete} />
                    </dl>

                    {components.length === 0 ? (
                        <Notice tone="warning">
                            {t('NilaiIsi.ui.noComponents')} {t('NilaiIsi.ui.askComponents')}
                        </Notice>
                    ) : (
                        <div className="max-w-prose text-sm text-muted-foreground">
                            <p>{t('NilaiIsi.ui.intro')}</p>
                            {phone ? null : <p>{t('NilaiIsi.ui.keys')}</p>}
                        </div>
                    )}

                    {lost.length > 0 ? (
                        <Notice tone="error">
                            {lost.map((message) => (
                                <p key={message}>{message}</p>
                            ))}
                        </Notice>
                    ) : null}

                    <div ref={sheet}>
                        <Rows
                            rows={rows}
                            components={components}
                            edits={edits}
                            errors={messages}
                            noteMax={limits.note}
                            onType={type}
                            onGoTo={goTo}
                        />
                    </div>

                    {canType ? (
                        <div className="sticky bottom-0 z-10 -mx-1 flex flex-wrap items-center justify-between gap-3 border-t bg-background px-1 py-3">
                            <p role="status" className="text-sm font-medium">
                                {hint ||
                                    (count > 0 ? t('NilaiIsi.ui.unsaved', { n: count }) : t('NilaiIsi.ui.allSaved'))}
                            </p>
                            <Button
                                type="button"
                                size="lg"
                                className="h-11 max-sm:w-full"
                                disabled={saving}
                                onClick={save}
                            >
                                <Icon name="floppy-disk" />
                                {t(saving ? 'NilaiIsi.ui.saving' : 'NilaiIsi.ui.save')}
                            </Button>
                        </div>
                    ) : null}
                </>
            )}
        </div>
    );
}

function Count({ label, value }: { label: string; value: number }) {
    return (
        <div className="flex flex-col-reverse justify-end gap-0.5 rounded-lg border p-3">
            <dt className="text-xs text-muted-foreground sm:text-sm">{label}</dt>
            <dd className="text-xl font-semibold tabular-nums">{value}</dd>
        </div>
    );
}

NilaiSesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
