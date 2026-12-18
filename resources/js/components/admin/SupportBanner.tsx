import { usePage } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';

/**
 * Shared `support` prop of a support session (D-209), sent by EnsureSupportSession through SupportBanner::data().
 * The message is already translated and formatted on the server.
 */
export interface SupportBannerData {
    title: string;
    message: string;
    platformUserName: string;
    role: string;
    roleLabel: string;
    grantUntil: string;
    sessionId: string;
}

/** "Mode bantuan" strip shown on every page while the platform's support team is signed in at a school. */
export function SupportBanner() {
    const { support } = usePage<{ support?: SupportBannerData | null }>().props;

    if (!support) {
        return null;
    }

    return (
        <div
            role="status"
            data-testid="support-banner"
            className="flex items-start gap-3 border-b border-amber-500/40 bg-amber-100 px-4 py-2 text-sm text-amber-950 dark:bg-amber-950/60 dark:text-amber-100"
        >
            <Icon name="information-circle" className="mt-0.5 size-4 shrink-0" />
            <p>
                <strong>{support.title}.</strong> {support.message}
            </p>
        </div>
    );
}
