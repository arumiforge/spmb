import type { ComponentType } from 'react';

import { InterviewTab } from '../wawancara/InterviewTab';
import { PlaceholderTab } from './PlaceholderTab';
import type { WorkspaceTabProps } from './tab-types';

/**
 * Extension tabs of the re-registration workspace (D-160): `component` of a tab sent by the server
 * (Libraries\WorkspaceTab::component()) → React component. Stage 16 adds `pembayaran`, stage 17
 * `perlengkapan`; until then their tabs use `placeholder`. Owned by the coordinator.
 */
// eslint-disable-next-line @typescript-eslint/no-explicit-any
export const WORKSPACE_TABS: Record<string, ComponentType<WorkspaceTabProps<any>>> = {
    placeholder: PlaceholderTab,
    wawancara: InterviewTab,
};
