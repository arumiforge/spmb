import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { toast } from 'sonner';

import { EmptyState, SortableList, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { ConnectionCard } from './components/ConnectionCard';
import { ConnectionSheet } from './components/ConnectionSheet';
import { testResultFrom } from './test-flash';
import type { AiConnectionRow, KoneksiAiProps } from './types';

/** The panel: closed, a new connection, or the one being changed. */
type Panel = { connection: AiConnectionRow | null } | null;

/**
 * "Koneksi AI" (`/koneksi-ai`, central hosts only): the AI connections all schools take turns on. Keys are
 * write-only; the page only knows whether one is saved.
 */
export default function Index() {
    const page = usePage<SharedProps & KoneksiAiProps>();
    const { enabled, connections, providers, restMinutes, actions } = page.props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [panel, setPanel] = useState<Panel>(null);
    const [busy, setBusy] = useState(false);
    const [testing, setTesting] = useState<number | null>(null);
    const result = testing === null ? testResultFrom((page as { flash?: unknown }).flash) : null;

    // The list stays on the screen (and keeps the focus) while one thing on it changes.
    const visit = (method: 'put' | 'post', url: string, data: Record<string, unknown> = {}, onFinish?: () => void) =>
        router[method](url, data as Parameters<typeof router.put>[1], {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setBusy(true),
            onError: (errors) => toast.error(Object.values(errors)[0] ?? t('PlatformAi.list.orderFailed')),
            onFinish: () => {
                setBusy(false);
                onFinish?.();
            },
        });

    const test = (connection: AiConnectionRow) => {
        setTesting(connection.id);
        visit('post', connection.actions.test, {}, () => setTesting(null));
    };

    const remove = async (connection: AiConnectionRow) => {
        const ok = await confirm({
            title: t('PlatformAi.delete.title', [connection.name]),
            description: t('PlatformAi.delete.description'),
            confirmLabel: t('PlatformAi.delete.confirm'),
            tone: 'destructive',
        });
        if (ok) {
            router.delete(connection.actions.destroy, { preserveScroll: true });
        }
    };

    const addButton = (
        <Button type="button" onClick={() => setPanel({ connection: null })}>
            <Icon name="add-01" aria-hidden />
            {t('PlatformAi.add')}
        </Button>
    );
    const status = !enabled ? 'off' : connections.some((row) => row.active) ? 'on' : 'noneActive';

    return (
        <div className="flex flex-col gap-6">
            <Card>
                <CardHeader>
                    <CardTitle>
                        <h2>{t('PlatformAi.how.title')}</h2>
                    </CardTitle>
                </CardHeader>
                <CardContent className="flex flex-col gap-4 text-sm">
                    <div className="flex max-w-prose flex-col gap-2 text-muted-foreground">
                        <p>{t('PlatformAi.how.turns')}</p>
                        <p>{t('PlatformAi.how.rest', [String(restMinutes)])}</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-3 border-t pt-4">
                        <p className="flex items-start gap-2">
                            <Icon
                                name={status === 'on' ? 'tick-02' : 'alert-circle'}
                                className={
                                    status === 'on'
                                        ? 'mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400'
                                        : 'mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400'
                                }
                                aria-hidden
                            />
                            {t(`PlatformAi.status.${status}`)}
                        </p>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={actions.settings}>{t('PlatformAi.status.settings')}</Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            {connections.length === 0 ? (
                <EmptyState
                    icon="bot"
                    title={t('PlatformAi.list.emptyTitle')}
                    description={t('PlatformAi.list.emptyDescription')}
                    action={addButton}
                />
            ) : (
                <section aria-labelledby="daftar-koneksi" className="flex flex-col gap-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="daftar-koneksi" className="text-lg font-semibold">
                            {t('PlatformAi.list.label')}
                        </h2>
                        {addButton}
                    </div>
                    <SortableList
                        items={connections}
                        getId={(connection) => connection.id}
                        getLabel={(connection) => connection.name}
                        onReorder={(ids) => visit('put', actions.reorder, { ids })}
                        label={t('PlatformAi.list.label')}
                        disabled={busy}
                        className="flex flex-col gap-3"
                        itemClassName="rounded-lg border bg-card"
                    >
                        {(connection, controls) => (
                            <ConnectionCard
                                connection={connection}
                                controls={controls}
                                busy={busy}
                                testing={testing === connection.id}
                                result={result?.id === connection.id ? result : null}
                                onToggle={() =>
                                    visit('put', connection.actions.update, { is_active: !connection.active })
                                }
                                onTest={() => test(connection)}
                                onEdit={() => setPanel({ connection })}
                                onDelete={() => void remove(connection)}
                            />
                        )}
                    </SortableList>
                </section>
            )}

            {panel && (
                <ConnectionSheet
                    key={panel.connection?.id ?? 'baru'}
                    connection={panel.connection}
                    providers={providers}
                    storeAction={actions.store}
                    onClose={() => setPanel(null)}
                />
            )}
            {dialog}
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
