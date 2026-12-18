import { rowSortingFeature, tableFeatures, type ColumnDef, type RowData } from '@tanstack/react-table';

/** Table features of DataTable: sorting only; pages, search and filters are done by the server (TableParams). */
export const dataTableFeatures = tableFeatures({ rowSortingFeature });

/**
 * A DataTable column. Its id (`id` or `accessorKey`) is also the sort key: it can be sorted when TableParams
 * lists it in `sortable` (meta.sortable) and the column does not set `enableSorting: false`.
 */
// eslint-disable-next-line @typescript-eslint/no-explicit-any
export type DataTableColumn<TData extends RowData> = ColumnDef<typeof dataTableFeatures, TData, any>;
