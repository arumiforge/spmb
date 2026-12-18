import type { TableResult } from '@/lib/table-query';
import type { Breadcrumb } from '@/types';

/**
 * Props of the Pengguna pages, written by hand from App\Modules\Pengguna\Support\UserPresenter and the
 * controllers (they are plain arrays, not laravel-data classes, so `composer types` does not generate them).
 */

/** Interview access given directly to a person (D-161, D-208), never through a role. */
export type InterviewLevel = 'none' | 'view' | 'edit';

export interface UserRow {
    id: number;
    name: string;
    username: string | null;
    email: string | null;
    /** Role labels, e.g. "Panitia". */
    roles: string[];
    active: boolean;
    twoFactor: boolean;
    interview: InterviewLevel;
    lastLoginAt: string | null;
    isSelf: boolean;
    canEdit: boolean;
}

export interface Ability {
    allowed: boolean;
    /** Why not, in plain Indonesian, when not allowed. */
    reason: string | null;
}

export interface AccountAbilities {
    update: Ability;
    roles: Ability;
    interview: Ability;
    deactivate: Ability;
    activate: Ability;
    resetPassword: Ability;
    disableTwoFactor: Ability;
}

export interface Account {
    id: number;
    name: string;
    username: string | null;
    email: string | null;
    /** Role values, e.g. "panitia". */
    roles: string[];
    roleLabels: string[];
    active: boolean;
    twoFactor: boolean;
    interview: InterviewLevel;
    lastLoginAt: string | null;
    isSelf: boolean;
    abilities: AccountAbilities;
}

export interface RoleOption {
    value: string;
    label: string;
    description?: string;
    /** Shown but cannot be changed (Super Admin without `pengguna.kelola-admin`, or always on). */
    locked?: boolean;
}

export interface IndexProps {
    users: TableResult<UserRow>;
    roleOptions: RoleOption[];
    canCreate: boolean;
    limitReached: boolean;
    canManageSecurity: boolean;
    breadcrumbs: Breadcrumb[];
}

export interface FormProps {
    account: Account | null;
    roleOptions: RoleOption[];
    canSetInterview: boolean;
    limitReached: boolean;
    limitMessage: string | null;
    breadcrumbs: Breadcrumb[];
}

export interface KeamananProps {
    roles: RoleOption[];
    /** Role values that must use two-step verification. */
    required: string[];
    breadcrumbs: Breadcrumb[];
}

/** One-time flash after creating an account or making a new password: shown once, never stored. */
export interface TemporaryPasswordFlash {
    name: string;
    password: string;
}
