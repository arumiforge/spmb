import type { TableResult } from '@/lib/table-query';
import type { Breadcrumb } from '@/types';

/**
 * Props of the "Admin platform" pages, written by hand from App\Central\Admins\AdminPresenter and the controllers
 * (plain arrays, not laravel-data classes, so `composer types` does not generate them).
 */

export interface AdminRow {
    id: number;
    name: string;
    email: string;
    active: boolean;
    twoFactor: boolean;
    /** Number of passkeys (no passkey data is sent). */
    passkeys: number;
    lastLoginAt: string | null;
    isSelf: boolean;
}

export interface Ability {
    allowed: boolean;
    /** Why not, in plain Indonesian, when not allowed. */
    reason: string | null;
}

export interface AdminAbilities {
    deactivate: Ability;
    activate: Ability;
    resetPassword: Ability;
    disableTwoFactor: Ability;
}

export interface AdminAccount extends AdminRow {
    abilities: AdminAbilities;
}

export interface IndexProps {
    admins: TableResult<AdminRow>;
    breadcrumbs: Breadcrumb[];
}

export interface FormProps {
    account: AdminAccount | null;
    breadcrumbs: Breadcrumb[];
}

/** One-time flash after adding an admin or making a new password. */
export interface TemporaryPasswordFlash {
    name: string;
    password: string;
}
