import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { InputField, RadioGroupField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { AccountActions } from './components/AccountActions';
import { RoleChecklist } from './components/RoleChecklist';
import { TempPassword } from './components/TempPassword';
import { temporaryPasswordFrom } from './temporary-password';
import { INTERVIEW_LEVELS, penggunaDefaults, penggunaPayload, penggunaSchema } from './pengguna-form';
import type { FormProps } from './types';

/**
 * Add or edit a staff account (pengguna.create / pengguna.edit). Roles and the interview access are separate
 * controls: the interview access is given to the person, never through a role (D-161, D-208). After saving a
 * new account, or making a new password, the temporary password shows once at the top.
 */
export default function Form() {
    const page = usePage<SharedProps & FormProps>();
    const { account, roleOptions, canSetInterview, limitReached, limitMessage } = page.props;
    const t = useT();
    const creating = account === null;
    const temporaryPassword = temporaryPasswordFrom(page.flash);

    const canEdit = creating || account.abilities.update.allowed;
    const canSetRoles = creating || account.abilities.roles.allowed;
    const showInterview = canSetInterview || (account !== null && account.isSelf);
    const blocked = creating && limitReached;

    const form = useSpmbForm({
        schema: penggunaSchema(t, creating),
        defaultValues: penggunaDefaults(account),
    });

    return (
        <div className="flex flex-col gap-6">
            {temporaryPassword && <TempPassword key={temporaryPassword.password} value={temporaryPassword} />}

            {blocked && <Notice tone="warning">{limitMessage ?? t('Pengguna.list.limitReached')}</Notice>}
            {!creating && !account.abilities.update.allowed && account.abilities.update.reason && (
                <Notice tone="info">{account.abilities.update.reason}</Notice>
            )}

            <SpmbForm
                form={form}
                action={creating ? '/pengguna' : `/pengguna/${account.id}`}
                method={creating ? 'post' : 'put'}
                transform={(values) =>
                    penggunaPayload(values, {
                        sendRoles: canSetRoles,
                        sendInterview: canSetInterview && !(account?.isSelf ?? false),
                    })
                }
                className="flex flex-col gap-6"
            >
                <fieldset disabled={!canEdit || blocked} className="contents">
                    <Section title={t('Pengguna.form.account')}>
                        <InputField
                            name="name"
                            label={t('Pengguna.fields.name')}
                            description={t('Pengguna.hints.name')}
                            autoComplete="off"
                            required
                        />
                        <InputField
                            name="username"
                            label={t('Pengguna.fields.username')}
                            description={t('Pengguna.hints.username')}
                            autoComplete="off"
                            required={creating}
                        />
                        <InputField
                            name="email"
                            type="email"
                            label={t('Pengguna.fields.email')}
                            description={t('Pengguna.hints.email')}
                            autoComplete="off"
                        />
                    </Section>

                    <Section title={t('Pengguna.form.roles')}>
                        <RoleChecklist
                            name="roles"
                            label={t('Pengguna.fields.roles')}
                            description={
                                canSetRoles
                                    ? t('Pengguna.hints.roles')
                                    : (account?.abilities.roles.reason ?? t('Pengguna.form.ownRoles'))
                            }
                            options={roleOptions}
                            disabled={!canSetRoles}
                            lockedHint={t('Pengguna.hints.superAdminLocked')}
                        />
                    </Section>

                    {showInterview && (
                        <Section title={t('Pengguna.interview.title')} description={t('Pengguna.interview.intro')}>
                            <RadioGroupField
                                name="interview"
                                label={t('Pengguna.fields.interview')}
                                description={account?.isSelf ? t('Pengguna.interview.ownAccount') : undefined}
                                disabled={!canSetInterview || (account?.isSelf ?? false)}
                                options={INTERVIEW_LEVELS.map((level) => ({
                                    value: level,
                                    label: t(`Pengguna.interview.${level}`),
                                    description: t(`Pengguna.interview.${level}Description`),
                                }))}
                            />
                        </Section>
                    )}

                    <div className="flex flex-wrap gap-2">
                        {canEdit && !blocked && (
                            <SubmitButton>
                                {creating ? t('Pengguna.form.create') : t('Pengguna.form.save')}
                            </SubmitButton>
                        )}
                        <Button variant="outline" asChild>
                            <Link href="/pengguna">{t('Pengguna.form.cancel')}</Link>
                        </Button>
                    </div>
                </fieldset>
            </SpmbForm>

            {account && <AccountActions account={account} />}
        </div>
    );
}

function Section({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                {description && <CardDescription>{description}</CardDescription>}
            </CardHeader>
            <CardContent className="flex flex-col gap-5">{children}</CardContent>
        </Card>
    );
}

Form.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
