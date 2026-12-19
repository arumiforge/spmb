import { usePage } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';

/**
 * Shared `subscription` prop (D-232), sent by SubscriptionGate through SubscriptionBanner::data() to signed-in staff
 * while the school's subscription is in grace, read_only or suspended. Texts are translated and formatted on the
 * server; `actionUrl` (the Langganan page) is only set for staff who may pay.
 */
export interface SubscriptionBannerData {
    state: 'grace' | 'read_only' | 'suspended';
    endsOn: string;
    title: string;
    message: string;
    actionLabel: string | null;
    actionUrl: string | null;
}

/** Strip under the header telling staff the subscription has lapsed, with a link to pay for the Super Admin. */
export function SubscriptionBanner() {
    const { subscriptionBanner: subscription } = usePage<{ subscriptionBanner?: SubscriptionBannerData | null }>()
        .props;

    if (!subscription) {
        return null;
    }

    const strong = subscription.state !== 'grace';

    return (
        <div
            role="status"
            data-testid="subscription-banner"
            data-state={subscription.state}
            className={
                strong
                    ? 'flex flex-col gap-1 border-b border-red-500/40 bg-red-50 px-4 py-2 text-sm text-red-950 sm:flex-row sm:items-start sm:justify-between sm:gap-3 dark:bg-red-950/60 dark:text-red-100'
                    : 'flex flex-col gap-1 border-b border-amber-500/40 bg-amber-100 px-4 py-2 text-sm text-amber-950 sm:flex-row sm:items-start sm:justify-between sm:gap-3 dark:bg-amber-950/60 dark:text-amber-100'
            }
        >
            <div className="flex min-w-0 items-start gap-3">
                <Icon name="alert-circle" className="mt-0.5 size-4 shrink-0" />
                <p className="min-w-0">
                    <strong>{subscription.title}.</strong> {subscription.message}
                </p>
            </div>
            {subscription.actionUrl && subscription.actionLabel && (
                <a
                    href={subscription.actionUrl}
                    className="ms-7 shrink-0 font-medium underline underline-offset-4 sm:ms-0"
                >
                    {subscription.actionLabel}
                </a>
            )}
        </div>
    );
}
