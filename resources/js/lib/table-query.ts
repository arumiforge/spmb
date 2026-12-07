/**
 * Pure query-string helpers of the server-side DataTable (components/spmb/DataTable.tsx) and its PHP side
 * (app/Libraries/DataTable/TableParams.php): `page`, `per_page`, `sort` (`col` / `-col`), `q`, `filter[key]`.
 */

/** `meta` of a TableParams result. */
export interface TableMeta {
    page: number;
    perPage: number;
    total: number;
    lastPage: number;
    sort: string | null;
    q: string;
    filters: Record<string, string>;
    sortable: string[];
    defaultSort: string | null;
    perPageOptions: number[];
    defaultPerPage: number;
}

/** The Inertia prop TableParams::paginate() returns. */
export interface TableResult<T> {
    data: T[];
    meta: TableMeta;
}

export interface TableState {
    page: number;
    perPage: number;
    sort: string | null;
    q: string;
    filters: Record<string, string>;
}

export function stateFromMeta(meta: TableMeta): TableState {
    return { page: meta.page, perPage: meta.perPage, sort: meta.sort, q: meta.q, filters: { ...meta.filters } };
}

/**
 * Applies a change; anything but a page change goes back to page 1 (the old page may no longer exist).
 * A filter set to null or '' is removed.
 */
export function changeState(
    state: TableState,
    change: Partial<Omit<TableState, 'filters'>> & { filters?: Record<string, string | null> },
): TableState {
    const filters = { ...state.filters };
    for (const [key, value] of Object.entries(change.filters ?? {})) {
        if (value === null || value === '') {
            delete filters[key];
        } else {
            filters[key] = value;
        }
    }
    const resetsPage = Object.keys(change).some((key) => key !== 'page');

    return {
        page: change.page ?? (resetsPage ? 1 : state.page),
        perPage: change.perPage ?? state.perPage,
        sort: change.sort === undefined ? state.sort : change.sort,
        q: change.q ?? state.q,
        filters,
    };
}

/** Query parameters for a state, leaving out values equal to the defaults so addresses stay short. */
export function tableParams(
    state: TableState,
    defaults: Pick<TableMeta, 'defaultPerPage' | 'defaultSort'>,
): Array<[string, string]> {
    const params: Array<[string, string]> = [];
    const q = state.q.trim();

    if (q !== '') params.push(['q', q]);
    for (const key of Object.keys(state.filters).sort()) {
        const value = state.filters[key];
        if (value) params.push([`filter[${key}]`, value]);
    }
    if (state.sort && state.sort !== defaults.defaultSort) params.push(['sort', state.sort]);
    if (state.perPage !== defaults.defaultPerPage) params.push(['per_page', String(state.perPage)]);
    if (state.page > 1) params.push(['page', String(state.page)]);

    return params;
}

const isTableKey = (key: string) => ['page', 'per_page', 'sort', 'q'].includes(key) || /^filter\[[^\]]*\]$/.test(key);

/**
 * The current address with the table parameters replaced; other parameters and the hash stay.
 * `currentUrl` may be relative (Inertia's `page.url`).
 */
export function tableUrl(
    currentUrl: string,
    state: TableState,
    defaults: Pick<TableMeta, 'defaultPerPage' | 'defaultSort'>,
): string {
    const url = new URL(currentUrl, 'http://localhost');
    const kept = [...url.searchParams.entries()].filter(([key]) => !isTableKey(key));
    const search = new URLSearchParams([...kept, ...tableParams(state, defaults)]).toString();
    const absolute = /^[a-z][a-z\d+.-]*:/i.test(currentUrl);

    return `${absolute ? url.origin : ''}${url.pathname}${search ? `?${search}` : ''}${url.hash}`;
}

/** "-nama" → { id: 'nama', desc: true }. */
export function parseSort(sort: string | null | undefined): { id: string; desc: boolean } | null {
    if (!sort) return null;

    return sort.startsWith('-') ? { id: sort.slice(1), desc: true } : { id: sort, desc: false };
}

export function sortParam(id: string, desc: boolean): string {
    return `${desc ? '-' : ''}${id}`;
}

/** Page numbers to show: always the first and last, a window around the current page, gaps as 'ellipsis'. */
export function pageWindow(page: number, lastPage: number, size = 5): Array<number | 'ellipsis'> {
    if (lastPage <= size + 2) {
        return Array.from({ length: lastPage }, (_, index) => index + 1);
    }
    const half = Math.floor(size / 2);
    let start = Math.max(2, page - half);
    let end = Math.min(lastPage - 1, page + half);
    if (page - half < 2) end = Math.min(lastPage - 1, size);
    if (page + half > lastPage - 1) start = Math.max(2, lastPage - size + 1);

    const pages: Array<number | 'ellipsis'> = [1];
    if (start > 2) pages.push('ellipsis');
    for (let n = start; n <= end; n++) pages.push(n);
    if (end < lastPage - 1) pages.push('ellipsis');
    pages.push(lastPage);

    return pages;
}
