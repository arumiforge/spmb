import type { Breadcrumb } from '@/types';

/**
 * Props of the Profil page, written by hand from App\Modules\Profil\Http\Controllers\ProfileController::show()
 * (plain arrays, so `composer types` does not generate them). Name, username, email and roles come from the
 * shared `auth.user`.
 */

export interface PasskeyRow {
    id: number;
    name: string;
    /** ISO 8601. */
    createdAt: string;
    /** ISO 8601, or null when never used. */
    lastUsedAt: string | null;
}

export interface TwoFactorState {
    enabled: boolean;
    /** Required for this account (Platform Admins always; staff by role), so it cannot be turned off. */
    required: boolean;
    /** Unused recovery codes; 0 when two-step verification is off. */
    recoveryLeft: number;
}

export interface ProfilActions {
    update: string;
    password: string;
    twoFactorSetup: string;
    recoveryCodes: string;
    twoFactorDisable: string;
    passkeyOptions: string;
    passkeyStore: string;
    /** Base path; the passkey id is appended. */
    passkeyDestroy: string;
}

export interface ProfilProps {
    title: string;
    description: string;
    breadcrumbs: Breadcrumb[];
    /** False for a support user (D-209): password, two-step verification and passkeys stay as they are. */
    canChangeSecurity: boolean;
    twoFactor: TwoFactorState;
    passkeys: PasskeyRow[];
    actions: ProfilActions;
}
