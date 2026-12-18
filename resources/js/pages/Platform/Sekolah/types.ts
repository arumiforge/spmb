import type { TableResult } from '@/lib/table-query';
import type { Breadcrumb } from '@/types';

/**
 * Props of the "Sekolah" pages, written by hand from App\Central\Schools\SchoolPresenter and the controllers
 * (plain arrays, not laravel-data classes, so `composer types` does not generate them).
 */

export type SchoolStatus = 'provisioning' | 'active' | 'suspended' | 'archived';
export type RunStatus = 'pending' | 'running' | 'failed' | 'done';
export type StepStatus = RunStatus;
export type ChecklistState = 'done' | 'pending' | 'failed';

export interface SchoolRow {
    id: string;
    slug: string;
    name: string;
    status: SchoolStatus;
    /** Primary host, if the school has one. */
    domain: string | null;
    /** Plan name, null for the default limits. */
    plan: string | null;
    createdAt: string | null;
}

export interface SchoolDomain {
    host: string;
    primary: boolean;
    status: 'pending' | 'ok' | 'failed';
}

export interface SchoolDetail extends SchoolRow {
    database: string;
    domains: SchoolDomain[];
}

export interface ChecklistItem {
    key: 'database' | 'preset' | 'domain' | 'superAdmin' | 'subscription';
    state: ChecklistState;
    /** Key under `PlatformSekolah.checklist.detail`. */
    detail: string | null;
    detailArgs: string[];
}

export interface RunStep {
    key: string;
    label: string;
    status: StepStatus;
    startedAt: string | null;
    finishedAt: string | null;
    message: string | null;
    error: string | null;
}

export interface ProvisioningRun {
    status: RunStatus;
    /** True while the run waits or runs: the page polls every 2 s. */
    open: boolean;
    currentStep: string | null;
    /** Name of the Platform Admin who started it, null when started from the server console. */
    startedBy: string | null;
    startedAt: string | null;
    finishedAt: string | null;
    canRetry: boolean;
    /** Only the starting Platform Admin, once, while the password is still stored. */
    canRevealPassword: boolean;
    adminName: string | null;
    steps: RunStep[];
}

export interface SchoolAbilities {
    suspend: boolean;
    activate: boolean;
    archive: boolean;
}

export interface IndexProps {
    schools: TableResult<SchoolRow>;
    statuses: SchoolStatus[];
    breadcrumbs: Breadcrumb[];
}

export interface CreateProps {
    presets: string[];
    plans: { id: string; name: string }[];
    breadcrumbs: Breadcrumb[];
}

export interface ShowProps {
    school: SchoolDetail;
    checklist: ChecklistItem[];
    run: ProvisioningRun | null;
    abilities: SchoolAbilities;
    breadcrumbs: Breadcrumb[];
}

/** One-time flash after the starting Platform Admin reveals the Super Admin's temporary password. */
export interface TemporaryPasswordFlash {
    name: string;
    password: string;
}
