import { Link } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useT } from '@/lib/i18n';

import type { ProfilActions, TwoFactorState } from '../types';
import { PasswordDialog } from './PasswordDialog';

/**
 * Two-step verification: status, turn on (the existing set-up page), new recovery codes (shown once on the existing
 * "kode cadangan" page, which then returns here) and turn off, unless it is required for this account.
 */
export function TwoFactorCard({ state, actions }: { state: TwoFactorState; actions: ProfilActions }) {
    const t = useT();

    return (
        <Card data-slot="profil-two-factor">
            <CardHeader>
                <CardTitle className="flex flex-wrap items-center gap-2">
                    {t('Profil.twoFactorTitle')}
                    <Badge variant={state.enabled ? 'default' : 'outline'}>
                        {t(state.enabled ? 'Profil.twoFactorOn' : 'Profil.twoFactorOff')}
                    </Badge>
                </CardTitle>
                <CardDescription>{t('Profil.twoFactorIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {state.required && <p className="text-sm text-muted-foreground">{t('Profil.twoFactorRequired')}</p>}

                {state.enabled ? (
                    <>
                        <p className="text-sm">{t('Profil.recoveryLeft', [state.recoveryLeft])}</p>
                        <div className="flex flex-wrap gap-2">
                            <PasswordDialog
                                id="profil-recovery-password"
                                trigger={<Button variant="outline">{t('Profil.recoveryButton')}</Button>}
                                title={t('Profil.recoveryTitle')}
                                text={t('Profil.recoveryText')}
                                confirmLabel={t('Profil.recoveryButton')}
                                action={actions.recoveryCodes}
                                method="post"
                            />
                            {!state.required && (
                                <PasswordDialog
                                    id="profil-disable-password"
                                    trigger={<Button variant="outline">{t('Profil.disableTitle')}</Button>}
                                    title={t('Profil.disableTitle')}
                                    text={t('Profil.disableText')}
                                    confirmLabel={t('Profil.disableButton')}
                                    action={actions.twoFactorDisable}
                                    method="delete"
                                    destructive
                                />
                            )}
                        </div>
                    </>
                ) : (
                    <div>
                        <Button asChild>
                            <Link href={actions.twoFactorSetup}>{t('Profil.twoFactorEnable')}</Link>
                        </Button>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
