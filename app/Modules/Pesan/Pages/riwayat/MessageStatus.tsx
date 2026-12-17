import { StatusBadge, type StatusTone } from '@/components/spmb';

import type { MessageStatus as Status } from './types';

/** Tone of each delivery state: waiting is blue, delivered is green, failed is red. */
const messageTones: Record<Status, StatusTone> = {
    queued: 'neutral',
    sending: 'info',
    sent: 'info',
    delivered: 'success',
    read: 'success',
    failed: 'danger',
};

/** The delivery state of one message, labelled by the server (PesanStatus.status.*). */
export function MessageStatus({ status, label }: { status: Status; label: string }) {
    return <StatusBadge group="message" status={status} label={label} tone={messageTones[status]} />;
}
