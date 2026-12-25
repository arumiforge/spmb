import { useImperativeHandle, useState, type Ref } from 'react';

import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { HistoryVersion } from './types';

export interface HistoryButtonHandle {
    open: () => void;
}

/**
 * "Riwayat" of one value: opens a popover with every version, newest first. The versions are fetched each time it
 * opens, so a fresh save shows. Not a Tab stop: the boxes follow each other and Alt+R opens it from the box.
 */
export function HistoryButton({ url, label, ref }: { url: string; label: string; ref?: Ref<HistoryButtonHandle> }) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const [versions, setVersions] = useState<HistoryVersion[] | 'loading' | 'failed'>('loading');

    const change = (next: boolean) => {
        setOpen(next);

        if (next) {
            setVersions('loading');
            fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then((response) => (response.ok ? response.json() : Promise.reject(new Error('history'))))
                .then((body: { versions: HistoryVersion[] }) => setVersions(body.versions))
                .catch(() => setVersions('failed'));
        }
    };

    useImperativeHandle(ref, () => ({ open: () => change(true) }));

    return (
        <Popover open={open} onOpenChange={change}>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="size-9 shrink-0 text-muted-foreground"
                    aria-label={label}
                    title={label}
                    tabIndex={-1}
                >
                    <Icon name="time-04" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" aria-label={label} className="w-80 max-w-[calc(100vw-2rem)]">
                <div className="flex flex-col gap-3">
                    <p className="text-sm font-semibold">{label}</p>
                    {versions === 'loading' ? (
                        <p role="status" className="text-sm text-muted-foreground">
                            {t('NilaiIsi.ui.history.loading')}
                        </p>
                    ) : versions === 'failed' ? (
                        <p role="alert" className="text-sm text-destructive">
                            {t('NilaiIsi.ui.history.failed')}
                        </p>
                    ) : (
                        <ol className="flex max-h-72 flex-col gap-3 overflow-y-auto">
                            {versions.map((version) => (
                                <Version key={version.version} version={version} />
                            ))}
                        </ol>
                    )}
                </div>
            </PopoverContent>
        </Popover>
    );
}

function Version({ version }: { version: HistoryVersion }) {
    const t = useT();
    const by = version.by === null ? null : t('NilaiIsi.ui.history.by', { name: version.by });

    return (
        <li className="flex flex-col gap-1 border-b pb-3 text-sm last:border-0 last:pb-0">
            <div className="flex items-center justify-between gap-2">
                <span className="text-xs text-muted-foreground">
                    {t('NilaiIsi.ui.history.version', { n: version.version })}
                </span>
                <StatusBadge group="score" status={version.status} />
            </div>
            <span className="text-base font-semibold tabular-nums">
                {version.value ?? t('NilaiIsi.ui.history.cleared')}
            </span>
            {version.note ? (
                <span className="break-words">{t('NilaiIsi.ui.history.note', { note: version.note })}</span>
            ) : null}
            {version.reason ? (
                <span className="break-words">{t('NilaiIsi.ui.history.reason', { reason: version.reason })}</span>
            ) : null}
            <span className="text-xs text-muted-foreground">{[version.at, by].filter(Boolean).join(' · ')}</span>
        </li>
    );
}
