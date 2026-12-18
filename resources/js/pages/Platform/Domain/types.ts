/**
 * Props of the domain page of a school, written by hand from App\Central\Domains\DomainPresenter and
 * DomainController::index (plain arrays, so `composer types` does not generate them).
 */

export type DomainStatus = 'pending' | 'ok' | 'failed';
export type CheckState = 'ok' | 'failed' | 'skipped';

export interface ChecklistItem {
    key: 'resolves' | 'zone' | 'dns' | 'ingress' | 'https' | 'school';
    label: string;
    /** Null until the domain was checked once. */
    state: CheckState | null;
    hint: string | null;
}

export interface CheckHistory {
    id: number;
    ok: boolean;
    checkedAt: string;
    /** Labels of the items that failed. */
    failed: string[];
}

export interface DomainRow {
    id: number;
    host: string;
    isPrimary: boolean;
    status: DomainStatus;
    checkedAt: string | null;
    items: ChecklistItem[];
    history: CheckHistory[];
}

export interface DomainPageProps {
    school: { slug: string; name: string };
    cloudflare: { configured: boolean; target: string | null };
    proofPath: string;
    domains: DomainRow[];
}
