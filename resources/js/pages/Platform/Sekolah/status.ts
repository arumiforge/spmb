import type { StatusTone } from '@/components/spmb';

import type { ChecklistState, RunStatus, SchoolStatus } from './types';

export const schoolTone: Record<SchoolStatus, StatusTone> = {
    provisioning: 'info',
    active: 'success',
    suspended: 'warning',
    archived: 'neutral',
};

export const runTone: Record<RunStatus, StatusTone> = {
    pending: 'neutral',
    running: 'info',
    failed: 'danger',
    done: 'success',
};

export const checklistTone: Record<ChecklistState, StatusTone> = {
    done: 'success',
    pending: 'neutral',
    failed: 'danger',
};
