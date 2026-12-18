import type { TableResult } from '@/lib/table-query';
import type { Breadcrumb } from '@/types';

/**
 * Props of the "Langganan" pages, written by hand from App\Central\Billing\Http\Subscriptions\SubscriptionPresenter
 * (plain arrays, not laravel-data classes).
 */

export type SubscriptionStatus = 'trial' | 'active' | 'grace' | 'read_only' | 'suspended' | 'archived';

export interface Option {
    value: string;
    label: string;
}

export interface SubscriptionSummary {
    status: SubscriptionStatus;
    statusLabel: string;
    planId: string | null;
    plan: string | null;
    startsOn: string;
    endsOn: string;
    statusSince: string;
    held: boolean;
    heldSince: string | null;
    holdReason: string | null;
}

export interface SubscriptionRow {
    id: string;
    slug: string;
    name: string;
    schoolStatus: 'provisioning' | 'active' | 'suspended' | 'archived';
    subscription: SubscriptionSummary | null;
    plan: string | null;
}

export interface SubscriptionEventRow {
    id: string;
    type: 'started' | 'extended' | 'plan_changed' | 'status_changed' | 'held' | 'hold_released';
    typeLabel: string;
    fromStatus: string | null;
    toStatus: string | null;
    fromEndsOn: string | null;
    toEndsOn: string | null;
    fromPlan: string | null;
    toPlan: string | null;
    reason: string | null;
    actorName: string | null;
    createdAt: string;
}

export interface SubscriptionAbilities {
    start: boolean;
    extend: boolean;
    changePlan: boolean;
    suspend: boolean;
    activate: boolean;
    archive: boolean;
}

export interface PlanChoice {
    id: string;
    name: string;
    period: string;
}

export interface IndexProps {
    schools: TableResult<SubscriptionRow>;
    statuses: Option[];
    breadcrumbs: Breadcrumb[];
}

export interface ShowProps {
    school: { id: string; slug: string; name: string; status: SubscriptionRow['schoolStatus']; plan: string | null };
    subscription: SubscriptionSummary | null;
    events: SubscriptionEventRow[];
    plans: PlanChoice[];
    startStatuses: Option[];
    /** The school's own "today" (BillingClock), Y-m-d. */
    today: string;
    abilities: SubscriptionAbilities;
    breadcrumbs: Breadcrumb[];
}
