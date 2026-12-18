import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { AccountCard } from './components/AccountCard';
import { PasskeyCard } from './components/PasskeyCard';
import { PasswordCard } from './components/PasswordCard';
import { TwoFactorCard } from './components/TwoFactorCard';
import type { ProfilProps } from './types';

/**
 * "Profil Saya" (`/profil`): the signed-in account's own page on school hosts (staff) and on the central host
 * (Platform Admins). A support user (D-209) sees the account data only: password, two-step verification and
 * passkeys belong to the Platform Admin's own account.
 */
export default function Index() {
    const { auth, canChangeSecurity, twoFactor, passkeys, actions } = usePage<SharedProps & ProfilProps>().props;
    const t = useT();
    const user = auth.user;

    if (user === null) {
        return null;
    }

    return (
        <div className="flex max-w-3xl flex-col gap-6">
            {!canChangeSecurity && <Notice tone="info">{t('Profil.supportNotice')}</Notice>}
            <AccountCard user={user} action={actions.update} canEdit={canChangeSecurity} />
            {canChangeSecurity && (
                <>
                    <PasswordCard action={actions.password} />
                    <TwoFactorCard state={twoFactor} actions={actions} />
                    <PasskeyCard passkeys={passkeys} actions={actions} />
                </>
            )}
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
