import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { InputField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { adminDefaults, adminPayload, adminSchema } from './admin-form';
import { AccountActions } from './components/AccountActions';
import { TempPassword } from './components/TempPassword';
import { temporaryPasswordFrom } from './temporary-password';
import type { FormProps } from './types';

/**
 * Add a Platform Admin or change one (name and email), with the account actions below. After adding an admin, or
 * making a new password, the temporary password shows once at the top; the new admin must change it and switch on
 * two-step verification at the first sign-in.
 */
export default function Form() {
    const page = usePage<SharedProps & FormProps>();
    const { account } = page.props;
    const t = useT();
    const creating = account === null;
    const temporaryPassword = temporaryPasswordFrom(page.flash);

    const form = useSpmbForm({ schema: adminSchema(t), defaultValues: adminDefaults(account) });

    return (
        <div className="flex flex-col gap-6">
            {temporaryPassword && <TempPassword key={temporaryPassword.password} value={temporaryPassword} />}

            <SpmbForm
                form={form}
                action={creating ? '/admin-platform' : `/admin-platform/${account.id}`}
                method={creating ? 'post' : 'put'}
                transform={adminPayload}
                className="flex flex-col gap-6"
            >
                <Card>
                    <CardHeader>
                        <CardTitle>{t('AdminPlatform.form.account')}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-5">
                        <InputField
                            name="name"
                            label={t('AdminPlatform.fields.name')}
                            description={t('AdminPlatform.hints.name')}
                            autoComplete="off"
                            required
                        />
                        <InputField
                            name="email"
                            type="email"
                            label={t('AdminPlatform.fields.email')}
                            description={t('AdminPlatform.hints.email')}
                            autoComplete="off"
                            required
                        />
                    </CardContent>
                </Card>

                <div className="flex flex-wrap gap-2">
                    <SubmitButton>
                        {creating ? t('AdminPlatform.form.create') : t('AdminPlatform.form.save')}
                    </SubmitButton>
                    <Button variant="outline" asChild>
                        <Link href="/admin-platform">{t('AdminPlatform.form.cancel')}</Link>
                    </Button>
                </div>
            </SpmbForm>

            {account && <AccountActions account={account} />}
        </div>
    );
}

Form.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
