/** Shared kits (stages 2 and 3). Import from '@/components/spmb' or the file itself. */
export { Art, type ArtProps, type ArtSize } from './Art';
export { isSafeSvg, placeholderSvg } from './art-svg';
export { ConfirmDialog, type ConfirmDialogProps, type ConfirmOptions } from './ConfirmDialog';
export { cardPlace, dataTableFeatures, type DataTableCardPlace, type DataTableColumn } from './data-table-features';
export { DataTable, type DataTableFilter, type DataTableProps } from './DataTable';
export { EmptyState, type EmptyStateProps } from './EmptyState';
export { FileDrop, type FileDropProps } from './FileDrop';
export { describeAccept, formatBytes, matchesAccept } from './file-rules';
export { showFlash } from './flash';
export {
    FoldingCard,
    FoldingControls,
    SettingsSection,
    type FoldingCardProps,
    type FoldingControlsProps,
} from './FoldingCard';
export { SortableList, type SortableControls, type SortableListProps, type SortableListTexts } from './SortableList';
export * from './form';
export { kitDefaults, kitText, useKitText, type KitKey } from './kit-text';
export { PageLayout, type PageLayoutProps, type PageSection } from './PageLayout';
export { statusTone, statusTones, type StatusTone } from './status';
export { StatusBadge, type StatusBadgeProps } from './StatusBadge';
export { Stepper, type StepperProps, type StepperStep } from './Stepper';
export { Timeline, type TimelineItem, type TimelineProps } from './Timeline';
export { Toaster } from './Toaster';
export { useConfirm } from './useConfirm';
