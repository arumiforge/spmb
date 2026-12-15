import { useImperativeHandle, useState, type Ref } from 'react';

import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { scoreTone } from './format';
import type { HistoryVersion } from './types';

type Load =
    { state: 'idle' } | { state: 'loading' } | { state: 'failed' } | { state: 'done'; versions: HistoryVersion[] };

export interface HistoryButtonHandle {
    open: () => void;
}

/**
 * "Riwayat" of one score: a small button that opens a popover and fetches GET riwayat/<result id> (JSON) each
 * time it opens, so a fresh save always shows.
 */
export function HistoryButton({ url, label, ref }: { url: string; label: string; ref?: Ref<HistoryButtonHandle> }) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const [load, setLoad] = useState<Load>({ state: 'idle' });

    const fetchVersions = () => {
        setLoad({ state: 'loading' });
        fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
            .then((body: { versions?: HistoryVersion[] }) => setLoad({ state: 'done', versions: body.versions ?? [] }))
            .catch(() => setLoad({ state: 'failed' }));
    };

    const change = (next: boolean) => {
        setOpen(next);
        if (next) fetchVersions();
    };

    useImperativeHandle(ref, () => ({ open: () => change(true) }));

    return (
        <Popover open={open} onOpenChange={change}>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="size-7 shrink-0 text-muted-foreground"
                    aria-label={label}
                    title={`${label} (${t('TesNilai.historyShortcut')})`}
                    tabIndex={-1}
                >
                    <Icon name="time-04" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-80 max-w-[calc(100vw-2rem)]">
                <div className="flex flex-col gap-3">
                    <h3 className="text-sm font-semibold">{label}</h3>
                    {load.state === 'loading' && (
                        <p className="text-sm text-muted-foreground">{t('TesNilai.historyLoading')}</p>
                    )}
                    {load.state === 'failed' && (
                        <p className="text-sm text-destructive">{t('TesNilai.historyFailed')}</p>
                    )}
                    {load.state === 'done' && load.versions.length === 0 && (
                        <p className="text-sm text-muted-foreground">{t('TesNilai.historyEmpty')}</p>
                    )}
                    {load.state === 'done' && load.versions.length > 0 && (
                        <ol className="flex max-h-72 flex-col gap-3 overflow-y-auto">
                            {load.versions.map((version) => (
                                <li key={version.version} className="flex flex-col gap-1 border-b pb-2 last:border-0">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-xs text-muted-foreground">
                                            {t('TesNilai.historyVersion', [version.version])}
                                        </span>
                                        <StatusBadge
                                            group="score"
                                            status={version.status}
                                            tone={scoreTone(version.status)}
                                        />
                                    </div>
                                    <span className="text-base font-semibold tabular-nums">
                                        {version.value ?? t('TesNilai.historyCleared')}
                                    </span>
                                    {version.note !== '' && (
                                        <span className="text-sm">{t('TesNilai.historyNote', [version.note])}</span>
                                    )}
                                    {version.reason !== '' && (
                                        <span className="text-sm">{t('TesNilai.historyReason', [version.reason])}</span>
                                    )}
                                    <span className="text-xs text-muted-foreground">
                                        {[version.by && t('TesNilai.historyBy', [version.by]), version.at]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </li>
                            ))}
                        </ol>
                    )}
                </div>
            </PopoverContent>
        </Popover>
    );
}
