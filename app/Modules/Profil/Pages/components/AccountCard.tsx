import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { FieldError } from '@/components/admin/PasswordInput';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';

type AuthUser = App.Http.Data.AuthUserData;

/** Name (editable unless a support user), username, email and roles (read-only: set by an admin). */
export function AccountCard({ user, action, canEdit }: { user: AuthUser; action: string; canEdit: boolean }) {
    const t = useT();
    const form = useForm({ name: user.name });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(action, { preserveScroll: true });
    };

    const readOnly = (label: string, value: string | null) => (
        <div className="flex flex-col gap-1">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="font-medium break-all">{value ?? t('Profil.empty')}</dd>
        </div>
    );

    return (
        <Card data-slot="profil-account">
            <CardHeader>
                <CardTitle>{t('Profil.accountTitle')}</CardTitle>
                <CardDescription>{t('Profil.accountIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-6">
                {canEdit ? (
                    <form onSubmit={submit} className="flex flex-col gap-3 sm:max-w-md">
                        <Label htmlFor="profil-name">{t('Profil.name')}</Label>
                        <Input
                            id="profil-name"
                            name="name"
                            autoComplete="name"
                            required
                            maxLength={255}
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                            aria-invalid={form.errors.name ? true : undefined}
                            aria-describedby={form.errors.name ? 'profil-name-error' : undefined}
                        />
                        <FieldError id="profil-name-error" message={form.errors.name} />
                        <div>
                            <Button type="submit" disabled={form.processing || !form.isDirty}>
                                {t('Profil.saveName')}
                            </Button>
                        </div>
                    </form>
                ) : (
                    <dl>{readOnly(t('Profil.name'), user.name)}</dl>
                )}

                <dl className="grid gap-4 sm:grid-cols-2">
                    {readOnly(t('Profil.username'), user.username)}
                    {readOnly(t('Profil.email'), user.email)}
                    {user.roles.length > 0 && (
                        <div className="flex flex-col gap-1">
                            <dt className="text-sm text-muted-foreground">{t('Profil.roles')}</dt>
                            <dd className="flex flex-wrap gap-1.5">
                                {user.roles.map((role) => (
                                    <Badge key={role} variant="secondary">
                                        {role}
                                    </Badge>
                                ))}
                            </dd>
                        </div>
                    )}
                </dl>
                <p className="text-sm text-muted-foreground">
                    {t(user.isPlatform ? 'Profil.loginHintPlatform' : 'Profil.loginHintStaff')}
                </p>
            </CardContent>
        </Card>
    );
}
