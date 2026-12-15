import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { isLocked } from './logic';
import type { ResultRow } from './types';

/** "Tetapkan"/"Ubah" while a result can change; "Buka lagi" (approvers only) once it is approved or announced. */
export function RowActions({
    row,
    canApprove,
    busy,
    onDecide,
    onReopen,
}: {
    row: ResultRow;
    canApprove: boolean;
    busy: boolean;
    onDecide: (row: ResultRow) => void;
    onReopen: (row: ResultRow) => void;
}) {
    const t = useT();

    if (isLocked(row)) {
        return canApprove ? (
            <Button
                type="button"
                variant="outline"
                size="sm"
                className="h-11 sm:h-8"
                disabled={busy}
                onClick={() => onReopen(row)}
                aria-label={t('HasilSeleksi.reopenFor', [row.name])}
                data-testid={`hasil-reopen-${row.id}`}
            >
                <Icon name="square-unlock-02" />
                {t('HasilSeleksi.reopen')}
            </Button>
        ) : null;
    }

    return (
        <Button
            type="button"
            variant={row.result ? 'outline' : 'default'}
            size="sm"
            className="h-11 sm:h-8"
            disabled={busy}
            onClick={() => onDecide(row)}
            aria-label={t(row.result ? 'HasilSeleksi.changeFor' : 'HasilSeleksi.decideFor', [row.name])}
            data-testid={`hasil-decide-${row.id}`}
        >
            <Icon name={row.result ? 'edit-02' : 'checkmark-badge-01'} />
            {t(row.result ? 'HasilSeleksi.change' : 'HasilSeleksi.decide')}
        </Button>
    );
}
