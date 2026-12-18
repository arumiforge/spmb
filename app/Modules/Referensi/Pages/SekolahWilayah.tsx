import { useEffect, useState } from 'react';

/**
 * Region pickers of the origin-school form: province → regency → district → village, each list loaded from the
 * public lookup `GET /wilayah/daftar?induk=<code>` (`{data: [{code, name, level}]}`; the provinces when `induk` is
 * empty). The server checks the chosen codes again, so this only guides the choice.
 */

/** The public region lookup. Built by a separate task of stage R6; switch to its Wayfinder route once merged. */
export const REGION_LOOKUP = '/wilayah/daftar';

export const REGION_FIELDS = ['province_code', 'regency_code', 'district_code', 'village_code'] as const;

export type RegionField = (typeof REGION_FIELDS)[number];

export interface RegionOption {
    code: string;
    name: string;
    level: number;
}

export function regionLookupUrl(parent: string | null): string {
    return parent ? `${REGION_LOOKUP}?${new URLSearchParams({ induk: parent }).toString()}` : REGION_LOOKUP;
}

/** The fields below a changed one: they no longer fit the new choice and are emptied. */
export function fieldsBelow(field: RegionField): RegionField[] {
    return REGION_FIELDS.slice(REGION_FIELDS.indexOf(field) + 1);
}

/** The parent field of a picker (null for the province, which lists the top level). */
export function parentField(field: RegionField): RegionField | null {
    const index = REGION_FIELDS.indexOf(field);

    return index > 0 ? (REGION_FIELDS[index - 1] ?? null) : null;
}

function isRegionList(value: unknown): value is { data: RegionOption[] } {
    return (
        typeof value === 'object' &&
        value !== null &&
        Array.isArray((value as { data?: unknown }).data) &&
        (value as { data: unknown[] }).data.every(
            (item) =>
                typeof item === 'object' &&
                item !== null &&
                typeof (item as RegionOption).code === 'string' &&
                typeof (item as RegionOption).name === 'string',
        )
    );
}

export async function fetchRegions(parent: string | null, signal?: AbortSignal): Promise<RegionOption[]> {
    const response = await fetch(regionLookupUrl(parent), {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal,
    });

    if (!response.ok) {
        throw new Error(`Region lookup answered ${response.status}`);
    }

    const body: unknown = await response.json();

    if (!isRegionList(body)) {
        throw new Error('Region lookup answered an unexpected shape');
    }

    return body.data;
}

export type RegionListState =
    | { status: 'idle'; options: RegionOption[] }
    | { status: 'loading'; options: RegionOption[] }
    | { status: 'ready'; options: RegionOption[] }
    | { status: 'failed'; options: RegionOption[] };

/**
 * The choices of one picker. `parent` undefined means "wait" (the field above is still empty); null loads the
 * provinces. `retry` loads again after a failure.
 */
export function useRegionOptions(parent: string | null | undefined): RegionListState & { retry: () => void } {
    const [attempt, setAttempt] = useState(0);
    // The last answer, tagged with the request it answers: a newer request shows as loading until it is back.
    const [result, setResult] = useState<{ key: string; state: RegionListState } | null>(null);
    const key = parent === undefined ? null : `${parent ?? ''}#${attempt}`;

    useEffect(() => {
        if (parent === undefined || key === null) {
            return;
        }

        const controller = new AbortController();
        fetchRegions(parent, controller.signal)
            .then((options) => setResult({ key, state: { status: 'ready', options } }))
            .catch(() => {
                if (!controller.signal.aborted) {
                    setResult({ key, state: { status: 'failed', options: [] } });
                }
            });

        return () => controller.abort();
    }, [parent, key]);

    const retry = () => setAttempt((value) => value + 1);

    if (key === null) {
        return { status: 'idle', options: [], retry };
    }

    return result?.key === key ? { ...result.state, retry } : { status: 'loading', options: [], retry };
}
