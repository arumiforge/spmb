import type { StatusTone } from '@/components/spmb';

import type { ScoreStatus } from './types';

/** Tone of a score status; `statusTones` in the shared kit has no `score` group yet. */
export function scoreTone(status: ScoreStatus): StatusTone {
    return status === 'published' ? 'success' : status === 'approved' ? 'info' : 'neutral';
}
