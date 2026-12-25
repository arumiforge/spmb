import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { ResultCounts } from './types';

const UI = 'HasilSeleksi.ui';

export interface BulkBarProps {
    all: boolean;
    counts: ResultCounts;
    /** Everyone the search and filters match. */
    matching: number;
    busy: boolean;
    onSelectPage: () => void;
    onSelectAll: () => void;
    onClear: () => void;
    onDecide: () => void;
    onApprove: () => void;
    onAttach: () => void;
}

/** Who is chosen, and what can be done with them. */
export function BulkBar(props: BulkBarProps) {
    const { all, counts, matching, busy } = props;
    const t = useT();
    const empty = counts.total === 0;
    const size = 'h-11 sm:h-9';

    return (
        <section
            aria-label={t(`${UI}.${empty ? 'scopeNone' : all ? 'scopeAll' : 'scopeSelected'}`, { count: counts.total })}
            className="flex flex-col gap-3 rounded-lg border p-4"
            data-testid="hasil-bulk"
        >
            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                <p className="text-sm font-medium" aria-live="polite">
                    {t(`${UI}.${empty ? 'scopeNone' : all ? 'scopeAll' : 'scopeSelected'}`, { count: counts.total })}
                </p>
                <div className="flex flex-wrap gap-2">
                    {all ? null : (
                        <>
                            <Button
                                type="button"
                                variant="ghost"
                                className={size}
                                disabled={busy}
                                onClick={props.onSelectPage}
                            >
                                {t(`${UI}.selectPage`)}
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                className={size}
                                disabled={busy}
                                onClick={props.onSelectAll}
                            >
                                {t(`${UI}.selectAllFilter`, { count: matching })}
                            </Button>
                        </>
                    )}
                    {empty ? null : (
                        <Button type="button" variant="ghost" className={size} disabled={busy} onClick={props.onClear}>
                            {t(`${UI}.clearSelection`)}
                        </Button>
                    )}
                </div>
            </div>
            <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <Button type="button" className={size} disabled={busy || empty} onClick={props.onDecide}>
                    <Icon name="edit-02" />
                    {t(`${UI}.decideBulk`)}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    className={size}
                    disabled={busy || empty}
                    onClick={props.onApprove}
                >
                    <Icon name="checkmark-circle-02" />
                    {t(`${UI}.approveBulk`)}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    className={size}
                    disabled={busy || empty}
                    onClick={props.onAttach}
                >
                    <Icon name="megaphone-01" />
                    {t(`${UI}.attachBulk`)}
                </Button>
            </div>
        </section>
    );
}
