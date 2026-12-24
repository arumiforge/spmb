import { router, usePage } from '@inertiajs/react';
import { useId, type ChangeEvent } from 'react';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import { changeState, stateFromMeta, tableUrl, type TableMeta } from '@/lib/table-query';

const COMPLETE = /^2\d{3}-\d{2}-\d{2}$/;

/** The date filters `filter[dari]` and `filter[sampai]` of both lists, next to the select filters of the DataTable. */
export function DateRange({ meta }: { meta: TableMeta }) {
    const t = useT();
    const { url } = usePage();
    const id = useId();

    function change(key: 'dari' | 'sampai', event: ChangeEvent<HTMLInputElement>) {
        const value = event.target.value;

        // While a year is being typed the browser reports years like 0002; wait for a complete one.
        if (value !== '' && !COMPLETE.test(value)) return;

        router.get(
            tableUrl(url, changeState(stateFromMeta(meta), { filters: { [key]: value } }), meta),
            {},
            { only: ['entries'], preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return (['dari', 'sampai'] as const).map((key) => (
        <div key={key} className="flex min-w-0 flex-1 basis-36 flex-col gap-1.5 sm:flex-none">
            <Label htmlFor={`${id}-${key}`} className="text-xs text-muted-foreground">
                {t(key === 'dari' ? 'Riwayat.filters.from' : 'Riwayat.filters.until')}
            </Label>
            <Input
                // A cleared filter also clears the field.
                key={meta.filters[key] ?? ''}
                id={`${id}-${key}`}
                type="date"
                defaultValue={meta.filters[key] ?? ''}
                min={key === 'sampai' ? meta.filters['dari'] : undefined}
                max={key === 'dari' ? meta.filters['sampai'] : undefined}
                onChange={(event) => change(key, event)}
            />
        </div>
    ));
}
