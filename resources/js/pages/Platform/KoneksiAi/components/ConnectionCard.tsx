import type { ReactNode } from 'react';

import { StatusBadge, type SortableControls } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';

import type { AiConnectionRow, AiTestFlash } from '../types';

interface ConnectionCardProps {
    connection: AiConnectionRow;
    controls: SortableControls;
    /** Something is being saved or tested: the buttons wait. */
    busy: boolean;
    testing: boolean;
    result: AiTestFlash | null;
    onToggle: () => void;
    onTest: () => void;
    onEdit: () => void;
    onDelete: () => void;
}

/** One connection of the list: what it is, how it is doing, and what can be done with it. */
export function ConnectionCard(props: ConnectionCardProps) {
    const { connection, controls, busy, testing, result, onToggle, onTest, onEdit, onDelete } = props;
    const t = useT();

    return (
        <div className="flex flex-col gap-4 p-4">
            <div className="flex items-start gap-2">
                {controls.handle}
                <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1.5 pt-1">
                    <h3 className="min-w-0 font-medium break-words">{connection.name}</h3>
                    <StatusBadge
                        group="aiConnection"
                        status={connection.active ? 'active' : 'inactive'}
                        tone={connection.active ? 'success' : 'neutral'}
                        label={t(`PlatformAi.list.${connection.active ? 'active' : 'inactive'}`)}
                    />
                    {connection.restedUntil && (
                        <StatusBadge
                            group="aiConnection"
                            status="resting"
                            tone="warning"
                            label={t('PlatformAi.list.resting', [
                                formatDate(connection.restedUntil, 'id', { timeStyle: 'short' }),
                            ])}
                        />
                    )}
                </div>
                <Switch
                    checked={connection.active}
                    onCheckedChange={onToggle}
                    disabled={busy}
                    aria-label={t('PlatformAi.list.activeLabel', [connection.name])}
                    className="mt-1.5"
                />
            </div>

            <dl className="grid gap-x-4 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <Detail label={t('PlatformAi.list.provider')}>{connection.providerLabel}</Detail>
                <Detail label={t('PlatformAi.list.model')} mono>
                    {connection.model}
                </Detail>
                <Detail label={t('PlatformAi.list.key')}>
                    {t(`PlatformAi.list.${connection.keyStored ? 'keyStored' : 'keyMissing'}`)}
                </Detail>
                <Detail label={t('PlatformAi.list.lastUsed')}>
                    {connection.lastUsedAt ? <When value={connection.lastUsedAt} /> : t('PlatformAi.list.neverUsed')}
                </Detail>
                {connection.baseUrl && (
                    <Detail label={t('PlatformAi.list.baseUrl')} mono className="sm:col-span-2 lg:col-span-4">
                        {connection.baseUrl}
                    </Detail>
                )}
                {connection.lastError && connection.lastErrorAt && (
                    <Detail
                        label={t('PlatformAi.list.lastError', [when(connection.lastErrorAt)])}
                        className="sm:col-span-2 lg:col-span-4"
                    >
                        {connection.lastError}
                    </Detail>
                )}
            </dl>

            <div role="status" className="empty:hidden">
                {result && (
                    <div className="flex gap-2 rounded-md border bg-muted/40 p-3 text-sm">
                        <Icon
                            name={result.ok ? 'tick-02' : 'alert-circle'}
                            className={
                                result.ok
                                    ? 'mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400'
                                    : 'mt-0.5 size-4 shrink-0 text-destructive'
                            }
                            aria-hidden
                        />
                        <div className="min-w-0">
                            <p>{result.message}</p>
                            {result.detail && (
                                <p className="mt-1 break-words text-muted-foreground">
                                    {t('PlatformAi.test.detail', [result.detail])}
                                </p>
                            )}
                        </div>
                    </div>
                )}
            </div>

            <div className="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={busy}
                    onClick={onTest}
                    aria-label={testing ? undefined : t('PlatformAi.test.label', [connection.name])}
                >
                    <Icon
                        name={testing ? 'loading' : 'connect'}
                        className={testing ? 'motion-safe:animate-spin' : undefined}
                        aria-hidden
                    />
                    {t(`PlatformAi.test.${testing ? 'running' : 'button'}`)}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={busy}
                    onClick={onEdit}
                    aria-label={t('PlatformAi.list.editLabel', [connection.name])}
                >
                    <Icon name="edit-02" aria-hidden />
                    {t('PlatformAi.list.edit')}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={busy}
                    onClick={onDelete}
                    aria-label={t('PlatformAi.list.deleteLabel', [connection.name])}
                >
                    <Icon name="delete-02" aria-hidden />
                    {t('PlatformAi.list.delete')}
                </Button>
                <span className="ms-auto">{controls.moveButtons}</span>
            </div>
        </div>
    );
}

function when(value: string): string {
    return formatDate(value, 'id', { dateStyle: 'medium', timeStyle: 'short' });
}

function When({ value }: { value: string }) {
    return <time dateTime={value}>{when(value)}</time>;
}

function Detail(props: { label: string; mono?: boolean; className?: string; children: ReactNode }) {
    return (
        <div className={props.className ? `min-w-0 ${props.className}` : 'min-w-0'}>
            <dt className="text-muted-foreground">{props.label}</dt>
            <dd className={props.mono ? 'font-mono break-all' : 'break-words'}>{props.children}</dd>
        </div>
    );
}
