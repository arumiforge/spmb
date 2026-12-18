import { router, usePage } from '@inertiajs/react';
import {
    flexRender,
    useTable,
    type Header,
    type Row,
    type RowData,
    type SortingState,
    type Updater,
} from '@tanstack/react-table';
import { useEffect, useMemo, useState, type MouseEvent, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import {
    changeState,
    pageWindow,
    parseSort,
    sortParam,
    stateFromMeta,
    tableUrl,
    type TableResult,
    type TableState,
} from '@/lib/table-query';
import { cn } from '@/lib/utils';

import { cardPlace, dataTableFeatures, type DataTableColumn } from './data-table-features';
import { EmptyState } from './EmptyState';
import { useKitText } from './kit-text';

export interface DataTableFilter {
    /** Key of `filter[<key>]`, as configured in TableParams::filter(). */
    key: string;
    label: string;
    options: Array<{ value: string; label: string }>;
    /** Text of the "no filter" choice; default "Semua <label>". */
    allLabel?: string;
}

export interface DataTableProps<TData extends RowData> {
    columns: DataTableColumn<TData>[];
    /** The `{data, meta}` prop from TableParams::paginate(). */
    result: TableResult<TData>;
    /** Name of that prop: only it is reloaded when the table changes. */
    prop: string;
    filters?: DataTableFilter[];
    /** Shows the search box (the server must have searchable columns). Default true. */
    searchable?: boolean;
    searchPlaceholder?: string;
    /** Buttons beside the controls (add, export). */
    toolbar?: ReactNode;
    /** Shown when there is no data at all (no search or filter active). */
    empty?: ReactNode;
    /** Accessible name of the table, e.g. "Daftar pengguna". */
    caption?: string;
    getRowId?: (row: TData, index: number) => string;
    /**
     * Card layout for phones: screens below `md` show one card per row instead of the table, which then only
     * shows from `md` up. By default a card lists the columns as "label: value" lines with the actions at the
     * bottom (column `meta.card` and `meta.cardLabel` tune it); a function renders its own card content;
     * `false` keeps the table on every width (it then scrolls sideways in its border).
     */
    card?: ((row: TData) => ReactNode) | false;
    className?: string;
}

type DataTableHeader<TData extends RowData> = Header<typeof dataTableFeatures, TData, unknown>;

/**
 * The default phone card of a row: `title` columns as its heading, the other columns as "label: value" lines
 * and the actions column at the bottom. Both layouts are in the page and CSS shows one per width, so the server
 * render is right on the first paint; the hidden one is `display: none` and out of the accessibility tree.
 */
function RowCard<TData extends RowData>({
    row,
    headers,
}: {
    row: Row<typeof dataTableFeatures, TData>;
    headers: Map<string, DataTableHeader<TData>>;
}) {
    const cells = row.getAllCells();
    const of = (place: string) => cells.filter((cell) => cardPlace(cell.column) === place);
    const value = (cell: (typeof cells)[number]) => flexRender(cell.column.columnDef.cell, cell.getContext());
    const label = (cell: (typeof cells)[number]) => {
        const def = cell.column.columnDef;
        const header = headers.get(cell.column.id);

        if (def.meta?.cardLabel) {
            return def.meta.cardLabel;
        }

        return header && !header.isPlaceholder ? flexRender(def.header, header.getContext()) : cell.column.id;
    };
    const actions = of('actions');

    return (
        <div className="flex flex-col gap-3">
            {of('title').map((cell) => (
                <div key={cell.id} className="font-medium">
                    {value(cell)}
                </div>
            ))}
            <dl className="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-x-3 gap-y-1.5 text-sm">
                {of('field').map((cell) => (
                    <div key={cell.id} className="col-span-2 grid grid-cols-subgrid">
                        <dt className="text-muted-foreground">{label(cell)}</dt>
                        <dd className="min-w-0 break-words">{value(cell)}</dd>
                    </div>
                ))}
            </dl>
            {actions.length > 0 && (
                <div
                    data-slot="data-table-card-actions"
                    className="flex flex-wrap items-center justify-end gap-2 border-t pt-3"
                >
                    {actions.map((cell) => (
                        <div key={cell.id} className="flex flex-wrap items-center gap-2">
                            {value(cell)}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

const ALL = '__all';
const SEARCH_DELAY = 350;
const numberLocales = { id: 'id-ID', en: 'en-GB', ar: 'ar-u-nu-latn' } as const;

/**
 * Server-side data table (shadcn studio datatable patterns, TanStack Table in manual mode): search box,
 * select filters, sortable headers, page size and pages. Every change is an Inertia visit that replaces the
 * table parameters in the address and reloads only `prop`, keeping scroll and state.
 */
export function DataTable<TData extends RowData>({
    columns,
    result,
    prop,
    filters = [],
    searchable = true,
    searchPlaceholder,
    toolbar,
    empty,
    caption,
    getRowId,
    card,
    className,
}: DataTableProps<TData>) {
    const k = useKitText();
    const page = usePage();
    const { meta, data } = result;
    const locale = (page.props as { locale?: keyof typeof numberLocales }).locale ?? 'id';
    const numbers = new Intl.NumberFormat(numberLocales[locale] ?? 'id-ID');
    const state = stateFromMeta(meta);
    const [loading, setLoading] = useState(false);
    const [search, setSearch] = useState(meta.q);
    const [lastQ, setLastQ] = useState(meta.q);

    // Adopt a new server value (back button, reset) unless the user has typed since the last one.
    if (meta.q !== lastQ) {
        setLastQ(meta.q);
        if (search === lastQ) {
            setSearch(meta.q);
        }
    }

    const urlFor = (next: TableState) => tableUrl(page.url, next, meta);

    const visit = (next: TableState) => {
        router.get(
            urlFor(next),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: [prop],
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    useEffect(() => {
        if (search.trim() === meta.q.trim()) {
            return;
        }
        const timer = window.setTimeout(() => {
            visit(changeState(stateFromMeta(meta), { q: search.trim() }));
        }, SEARCH_DELAY);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps -- runs only when the typed text or the result changes
    }, [search, meta]);

    const sorting = useMemo<SortingState>(() => {
        const sort = parseSort(meta.sort);

        return sort ? [sort] : [];
    }, [meta.sort]);

    const onSortingChange = (updater: Updater<SortingState>) => {
        const next = typeof updater === 'function' ? updater(sorting) : updater;
        const first = next[0];
        visit(changeState(state, { sort: first ? sortParam(first.id, first.desc) : meta.defaultSort }));
    };

    const table = useTable({
        features: dataTableFeatures,
        columns,
        data,
        getRowId,
        state: { sorting },
        onSortingChange,
        manualSorting: true,
        enableSortingRemoval: false,
        enableMultiSort: false,
    });

    const activeSearch = meta.q !== '';
    const activeFilters = Object.keys(meta.filters).length > 0;
    const from = meta.total === 0 ? 0 : (meta.page - 1) * meta.perPage + 1;
    const to = Math.min(meta.page * meta.perPage, meta.total);
    const columnCount = table.getAllLeafColumns().length;
    const showCards = card !== false && data.length > 0;
    const headers = new Map(
        (table.getHeaderGroups().at(-1)?.headers ?? []).map((header) => [header.column.id, header] as const),
    );

    const reset = () => {
        setSearch('');
        visit({ ...state, page: 1, q: '', filters: {} });
    };

    const goTo = (target: number) => (event: MouseEvent<HTMLAnchorElement>) => {
        event.preventDefault();
        visit(changeState(state, { page: target }));
    };

    return (
        <div data-slot="data-table" className={cn('flex w-full min-w-0 flex-col gap-3', className)}>
            <div className="flex flex-wrap items-center gap-2">
                {searchable && (
                    <div className="relative w-full sm:w-64">
                        <Icon
                            name="search"
                            className="pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={searchPlaceholder ?? k('table.search')}
                            aria-label={k('table.searchLabel')}
                            className="ps-8"
                        />
                    </div>
                )}
                {filters.map((filter) => (
                    <Select
                        key={filter.key}
                        value={meta.filters[filter.key] ?? ALL}
                        onValueChange={(value) =>
                            visit(changeState(state, { filters: { [filter.key]: value === ALL ? null : value } }))
                        }
                    >
                        <SelectTrigger aria-label={filter.label} className="w-full sm:w-auto sm:min-w-40">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>
                                {filter.allLabel ?? `${k('table.filterAll')} ${filter.label.toLowerCase()}`}
                            </SelectItem>
                            {filter.options.map((option) => (
                                <SelectItem key={option.value} value={option.value}>
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                ))}
                {(activeSearch || activeFilters) && (
                    <Button type="button" variant="ghost" onClick={reset}>
                        <Icon name="cancel-01" />
                        {k('table.clearFilters')}
                    </Button>
                )}
                {loading && (
                    <span role="status" className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Icon name="loading" className="size-4 animate-spin" />
                        <span className="sr-only">{k('table.loading')}</span>
                    </span>
                )}
                {toolbar && <div className="ms-auto flex flex-wrap items-center gap-2">{toolbar}</div>}
            </div>

            {showCards && (
                <ul
                    aria-label={caption}
                    aria-busy={loading || undefined}
                    data-slot="data-table-cards"
                    className={cn('divide-y rounded-md border transition-opacity md:hidden', loading && 'opacity-60')}
                >
                    {table.getRowModel().rows.map((row) => (
                        <li key={row.id} data-slot="data-table-card" className="px-4 py-3">
                            {card ? card(row.original) : <RowCard row={row} headers={headers} />}
                        </li>
                    ))}
                </ul>
            )}

            <div
                className={cn('overflow-hidden rounded-md border', showCards && 'hidden md:block')}
                aria-busy={loading || undefined}
            >
                <Table aria-label={caption} className={cn('transition-opacity', loading && 'opacity-60')}>
                    <TableHeader>
                        {table.getHeaderGroups().map((group) => (
                            <TableRow key={group.id} className="hover:bg-transparent">
                                {group.headers.map((header) => {
                                    const column = header.column;
                                    const canSort =
                                        !header.isPlaceholder &&
                                        column.getCanSort() &&
                                        meta.sortable.includes(column.id);
                                    const sorted = column.getIsSorted();
                                    const content = header.isPlaceholder
                                        ? null
                                        : flexRender(column.columnDef.header, header.getContext());
                                    const name =
                                        typeof column.columnDef.header === 'string'
                                            ? column.columnDef.header
                                            : column.id;

                                    return (
                                        <TableHead
                                            key={header.id}
                                            colSpan={header.colSpan}
                                            aria-sort={
                                                canSort
                                                    ? sorted === 'asc'
                                                        ? 'ascending'
                                                        : sorted === 'desc'
                                                          ? 'descending'
                                                          : 'none'
                                                    : undefined
                                            }
                                            className="bg-muted/40 whitespace-nowrap"
                                        >
                                            {canSort ? (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    className="-ms-2.5 h-8 gap-1.5"
                                                    onClick={column.getToggleSortingHandler()}
                                                    title={k('table.sortBy', { column: name })}
                                                >
                                                    {content}
                                                    <Icon
                                                        name={
                                                            sorted === 'asc'
                                                                ? 'arrow-up-01-round'
                                                                : sorted === 'desc'
                                                                  ? 'arrow-down-01-round'
                                                                  : 'arrow-up-down-round'
                                                        }
                                                        className={cn('size-3.5', !sorted && 'text-muted-foreground')}
                                                    />
                                                </Button>
                                            ) : (
                                                content
                                            )}
                                        </TableHead>
                                    );
                                })}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {data.length > 0 ? (
                            table.getRowModel().rows.map((row) => (
                                <TableRow key={row.id}>
                                    {row.getAllCells().map((cell) => (
                                        <TableCell key={cell.id}>
                                            {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : (
                            <TableRow className="hover:bg-transparent">
                                <TableCell colSpan={columnCount} className="whitespace-normal">
                                    {activeSearch || activeFilters ? (
                                        <EmptyState
                                            compact
                                            icon="search-remove:rounded-bulk"
                                            title={k('table.noMatchTitle')}
                                            description={k('table.noMatchDescription')}
                                            action={
                                                <Button type="button" variant="outline" onClick={reset}>
                                                    {k('table.clearFilters')}
                                                </Button>
                                            }
                                        />
                                    ) : (
                                        (empty ?? (
                                            <EmptyState
                                                compact
                                                title={k('table.emptyTitle')}
                                                description={k('table.emptyDescription')}
                                            />
                                        ))
                                    )}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                    <span className="whitespace-nowrap">{k('table.perPage')}</span>
                    <Select
                        value={String(meta.perPage)}
                        onValueChange={(value) => visit(changeState(state, { perPage: Number(value) }))}
                    >
                        <SelectTrigger size="sm" aria-label={k('table.perPage')} className="w-20">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {meta.perPageOptions.map((size) => (
                                <SelectItem key={size} value={String(size)}>
                                    {size}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <span className="whitespace-nowrap">
                        {k('table.range', {
                            from: numbers.format(from),
                            to: numbers.format(to),
                            total: numbers.format(meta.total),
                        })}
                    </span>
                </div>

                {meta.lastPage > 1 && (
                    <Pagination aria-label={k('table.pagination')} className="justify-end">
                        <PaginationContent className="flex-wrap">
                            <PaginationItem>
                                <PaginationPrevious
                                    label={k('table.previous')}
                                    disabled={meta.page <= 1}
                                    href={urlFor(changeState(state, { page: meta.page - 1 }))}
                                    onClick={goTo(meta.page - 1)}
                                />
                            </PaginationItem>
                            {pageWindow(meta.page, meta.lastPage).map((item, index) => (
                                <PaginationItem key={`${item}-${index}`} className="hidden sm:block">
                                    {item === 'ellipsis' ? (
                                        <PaginationEllipsis />
                                    ) : (
                                        <PaginationLink
                                            isActive={item === meta.page}
                                            aria-label={k('table.page', { page: item })}
                                            href={urlFor(changeState(state, { page: item }))}
                                            onClick={goTo(item)}
                                        >
                                            {numbers.format(item)}
                                        </PaginationLink>
                                    )}
                                </PaginationItem>
                            ))}
                            <PaginationItem>
                                <PaginationNext
                                    label={k('table.next')}
                                    disabled={meta.page >= meta.lastPage}
                                    href={urlFor(changeState(state, { page: meta.page + 1 }))}
                                    onClick={goTo(meta.page + 1)}
                                />
                            </PaginationItem>
                        </PaginationContent>
                    </Pagination>
                )}
            </div>
        </div>
    );
}
