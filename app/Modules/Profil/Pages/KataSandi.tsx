import { zodResolver } from '@hookform/resolvers/zod';
import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';

import { Notice } from '@/components/admin/Notice';
import { FieldError, PasswordInput } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

type KataSandiProps = PageProps<{ forced: boolean; action: string; cancel: string }>;

type PasswordForm = { current_password: string; password: string; password_confirm: string };

const fields = [
    { name: 'current_password', label: 'Akun.currentPassword', autoComplete: 'current-password' },
    { name: 'password', label: 'Akun.newPassword', autoComplete: 'new-password', help: 'Akun.passwordIntro' },
    { name: 'password_confirm', label: 'Akun.confirmPassword', autoComplete: 'new-password' },
] as const;

/**
 * Change own password; also where a forced change lands (StaffArea filter). The server keeps Shield's
 * strength check; the browser only checks the obvious things first.
 */
export default function KataSandi() {
    const { forced, action, cancel, errors: serverErrors } = usePage<KataSandiProps>().props;
    const t = useT();
    const [processing, setProcessing] = useState(false);

    const schema = z
        .object({
            current_password: z.string().min(1, t('Akun.currentRequired')),
            password: z.string().min(1, t('Akun.newRequired')).min(8, t('Akun.newTooShort')),
            password_confirm: z.string(),
        })
        .refine((data) => data.password === data.password_confirm, {
            path: ['password_confirm'],
            message: t('Akun.passwordMismatch'),
        });

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<PasswordForm>({
        resolver: zodResolver(schema),
        defaultValues: { current_password: '', password: '', password_confirm: '' },
    });

    const onSubmit = (data: PasswordForm) => {
        router.post(action, data, {
            forceFormData: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onError: () => reset(),
        });
    };

    return (
        <div className="flex flex-col gap-4">
            {forced && <Notice tone="warning">{t('Akun.passwordForced')}</Notice>}
            <Card>
                <CardContent>
                    <form className="flex flex-col gap-5" noValidate onSubmit={handleSubmit(onSubmit)}>
                        <div className="grid grid-cols-1 gap-5 xl:grid-cols-3">
                            {fields.map((field) => {
                                const error = serverErrors[field.name] ?? errors[field.name]?.message;
                                const help = 'help' in field ? field.help : null;
                                const describedBy = [error && `${field.name}-error`, help && `${field.name}-help`]
                                    .filter(Boolean)
                                    .join(' ');

                                return (
                                    <div key={field.name} className="flex flex-col gap-2">
                                        <Label htmlFor={field.name}>{t(field.label)}</Label>
                                        <PasswordInput
                                            id={field.name}
                                            autoComplete={field.autoComplete}
                                            showLabel={t('Akun.showPassword')}
                                            hideLabel={t('Akun.hidePassword')}
                                            aria-invalid={error ? true : undefined}
                                            aria-describedby={describedBy || undefined}
                                            {...register(field.name)}
                                        />
                                        <FieldError id={`${field.name}-error`} message={error} />
                                        {help && (
                                            <p id={`${field.name}-help`} className="text-sm text-muted-foreground">
                                                {t(help)}
                                            </p>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Button type="submit" disabled={processing}>
                                {processing ? (
                                    <Icon name="loading" className="animate-spin" />
                                ) : (
                                    <Icon name="lock-key" />
                                )}
                                {t('Akun.passwordSave')}
                            </Button>
                            {!forced && (
                                <Button variant="outline" asChild>
                                    <a href={cancel}>{t('App.cancel')}</a>
                                </Button>
                            )}
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}

KataSandi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
