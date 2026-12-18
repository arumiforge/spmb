import type { StatusTone } from '@/components/spmb';

import type { SubscriptionStatus } from './types';

export const subscriptionTone: Record<SubscriptionStatus, StatusTone> = {
    trial: 'info',
    active: 'success',
    grace: 'warning',
    read_only: 'warning',
    suspended: 'danger',
    archived: 'neutral',
};
