import {
    rowSortingFeature,
    tableFeatures,
    type CellData,
    type ColumnDef,
    type RowData,
    type TableFeatures,
} from '@tanstack/react-table';

/** Table features of DataTable: sorting only; pages, search and filters are done by the server (TableParams). */
export const dataTableFeatures = tableFeatures({ rowSortingFeature });

/**
 * A DataTable column. Its id (`id` or `accessorKey`) is also the sort key: it can be sorted when TableParams
 * lists it in `sortable` (meta.sortable) and the column does not set `enableSorting: false`.
 */
// oxlint-disable-next-line typescript/no-explicit-any
export type DataTableColumn<TData extends RowData> = ColumnDef<typeof dataTableFeatures, TData, any>;

/** Where a column goes in the phone card of a row (DataTable below `md`). */
export type DataTableCardPlace = 'title' | 'field' | 'actions' | 'hidden';

declare module '@tanstack/react-table' {
    interface ColumnMeta<
        in out TFeatures extends TableFeatures,
        in out TData extends RowData,
        TValue extends CellData = CellData,
    > {
        /**
         * Place in the phone card: `title` (heading of the card), `field` ("label: value" line, the default),
         * `actions` (bottom row; the default for a column with the id `actions` or `aksi`) or `hidden`.
         */
        card?: DataTableCardPlace;
        /** Label of the "label: value" line when the header is not plain text. */
        cardLabel?: string;
    }
}

/** Place of a column in the phone card (see ColumnMeta.card). */
export function cardPlace(column: { id: string; columnDef: { meta?: { card?: DataTableCardPlace } } }) {
    return column.columnDef.meta?.card ?? (column.id === 'actions' || column.id === 'aksi' ? 'actions' : 'field');
}
