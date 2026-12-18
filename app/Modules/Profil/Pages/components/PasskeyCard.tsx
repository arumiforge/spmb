import { router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { toast } from 'sonner';

import { Notice } from '@/components/admin/Notice';
import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import { PasskeyError, registerPasskey } from '@/lib/passkey';

import type { PasskeyRow, ProfilActions } from '../types';

const when = (iso: string) => formatDate(iso, 'id', { dateStyle: 'medium', timeStyle: 'short' });

/**
 * Passkeys of the account: list, add (through the existing `profil/passkey/opsi` and `profil/passkey` endpoints and
 * `lib/passkey.ts`) and remove. The server answers an add with JSON, so the list is reloaded afterwards.
 */
export function PasskeyCard({ passkeys, actions }: { passkeys: PasskeyRow[]; actions: ProfilActions }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [name, setName] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const add = async (event: FormEvent) => {
        event.preventDefault();
        setBusy(true);
        setError(null);

        try {
            const result = await registerPasskey(
                { options: actions.passkeyOptions, store: actions.passkeyStore },
                name.trim(),
            );
            setName('');
            if (typeof result.message === 'string' && result.message !== '') {
                toast.success(result.message);
            }
            router.reload({ only: ['passkeys'] });
        } catch (caught) {
            if (caught instanceof PasskeyError && caught.kind === 'cancelled') {
                setError(t('Profil.passkeyCancelled'));
            } else if (caught instanceof PasskeyError && caught.kind === 'unsupported') {
                setError(t('Profil.passkeyUnsupported'));
            } else if (caught instanceof PasskeyError && caught.message !== '') {
                setError(caught.message);
            } else {
                setError(t('Profil.passkeyFailed'));
            }
        } finally {
            setBusy(false);
        }
    };

    const remove = async (passkey: PasskeyRow) => {
        const confirmed = await confirm({
            title: t('Profil.passkeyRemoveTitle', [passkey.name]),
            description: t('Profil.passkeyRemoveText'),
            confirmLabel: t('Profil.passkeyRemove'),
            cancelLabel: t('Profil.cancel'),
            tone: 'destructive',
        });

        if (confirmed) {
            router.delete(`${actions.passkeyDestroy}/${passkey.id}`, { preserveScroll: true });
        }
    };

    return (
        <Card data-slot="profil-passkeys">
            <CardHeader>
                <CardTitle>{t('Profil.passkeyTitle')}</CardTitle>
                <CardDescription>{t('Profil.passkeyIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-5">
                {passkeys.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('Profil.passkeyEmpty')}</p>
                ) : (
                    <ul className="flex flex-col divide-y rounded-md border">
                        {passkeys.map((passkey) => (
                            <li key={passkey.id} className="flex items-center gap-3 p-3">
                                <Icon name="lock-key" className="size-5 shrink-0 text-muted-foreground" />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate font-medium">{passkey.name}</p>
                                    <p className="text-sm text-muted-foreground">
                                        {t('Profil.passkeyCreated', [when(passkey.createdAt)])}
                                        {' · '}
                                        {passkey.lastUsedAt
                                            ? t('Profil.passkeyLastUsed', [when(passkey.lastUsedAt)])
                                            : t('Profil.passkeyNeverUsed')}
                                    </p>
                                </div>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => void remove(passkey)}
                                    aria-label={t('Profil.passkeyRemoveLabel', [passkey.name])}
                                >
                                    <Icon name="delete-02" />
                                    <span className="max-sm:sr-only">{t('Profil.passkeyRemove')}</span>
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}

                <form onSubmit={(event) => void add(event)} className="flex flex-col gap-2 sm:max-w-md">
                    <Label htmlFor="profil-passkey-name">{t('Profil.passkeyName')}</Label>
                    <Input
                        id="profil-passkey-name"
                        name="name"
                        required
                        maxLength={100}
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                        aria-describedby="profil-passkey-hint"
                    />
                    <p id="profil-passkey-hint" className="text-sm text-muted-foreground">
                        {busy ? t('Profil.passkeyWaiting') : t('Profil.passkeyNameHint')}
                    </p>
                    {error && <Notice tone="error">{error}</Notice>}
                    <div>
                        <Button type="submit" disabled={busy || name.trim() === ''}>
                            <Icon name="add-01" />
                            {t('Profil.passkeyAdd')}
                        </Button>
                    </div>
                </form>
            </CardContent>
            {dialog}
        </Card>
    );
}
