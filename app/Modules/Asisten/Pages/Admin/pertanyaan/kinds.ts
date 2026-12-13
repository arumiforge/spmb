import type { StatusTone } from '@/components/spmb';

/** Badge colour of each way a question was answered (QuestionLogModel::KINDS). */
export const kindTones: Record<string, StatusTone> = {
    chip: 'info',
    qa: 'success',
    ai: 'info',
    ai_unknown: 'warning',
    none: 'neutral',
    limit: 'warning',
    error: 'danger',
};
