import { router, usePage } from '@inertiajs/react';
import { useMemo, type ReactNode } from 'react';
import { useFormContext } from 'react-hook-form';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import {
    ConfirmDialog,
    InputField,
    RadioGroupField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { FormField, FormItem, FormMessage } from '@/components/ui/form';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

import { TempPassword } from './components/TempPassword';
import {
    canToggle,
    penggunaPayload,
    penggunaSchema,
    toInterviewLevel,
    type InterviewLevel,
    type RoleOption,
} from './pengguna-form';

interface EditedUser {
    id: number;
    name: string;
    fullName: string;
    username: string;
    email: string;
    active: boolean;
    twoFactor: boolean;
    self: boolean;
}

type FormProps = PageProps<{
    user: EditedUser | null;
    roleOptions: RoleOption[];
    selected: string[];
    interview: string;
    tempPassword: string | null;
    links: {
        save: string;
        back: string;
        deactivate: string | null;
        activate: string | null;
        resetPassword: string | null;
        resetTwoFactor: string | null;
    };
}>;

/** Add or edit a staff account: data, several roles, the interview access and the account actions. */
export default function Form() {
    const { user, roleOptions, selected, interview, tempPassword, links, urls } = usePage<FormProps>().props;
    const t = useT();
    const own = user?.self ?? false;
    const schema = useMemo(
        () =>
            penggunaSchema(
                { usernameFormat: t('Pengguna.usernameFormat'), rolesRequired: t('Pengguna.rolesRequired') },
                roleOptions,
                own,
            ),
        // eslint-disable-next-line react-hooks/exhaustive-deps -- texts and options do not change on this page
        [roleOptions, own],
    );
    const form = useSpmbForm({
        schema,
        defaultValues: {
            full_name: user?.fullName ?? '',
            username: user?.username ?? '',
            email: user?.email ?? '',
            roles: selected,
            wawancara: toInterviewLevel(interview),
        },
    });

    return (
        <div className="flex flex-col gap-6">
            {tempPassword && <TempPassword password={tempPassword} name={user?.name ?? ''} />}
            <SpmbForm
                form={form}
                action={links.save}
                visitOptions={{ forceFormData: true }}
                transform={(values) => penggunaPayload(values, roleOptions, own)}
            >
                <SettingsSections
                    rail={[
                        { id: 'akun', label: t('Pengguna.sectionAccount') },
                        { id: 'peran', label: t('Pengguna.sectionRoles') },
                        { id: 'wawancara', label: t('Pengguna.sectionInterview') },
                        ...(user && !own ? [{ id: 'tindakan', label: t('Pengguna.accountTitle') }] : []),
                    ]}
                >
                    <SettingsSection
                        id="akun"
                        title={t('Pengguna.sectionAccount')}
                        description={t('Pengguna.sectionAccountIntro')}
                    >
                        {user && (
                            <div className="flex flex-wrap gap-2">
                                <StatusBadge
                                    group="user"
                                    status={user.active ? 'active' : 'inactive'}
                                    label={`${t('Pengguna.statusLabel')}: ${user.active ? t('Pengguna.active') : t('Pengguna.inactive')}`}
                                    tone={user.active ? 'success' : 'danger'}
                                />
                                <StatusBadge
                                    group="twoFactor"
                                    status={user.twoFactor ? 'on' : 'off'}
                                    label={`${t('Pengguna.twoFactorLabel')}: ${user.twoFactor ? t('Pengguna.on') : t('Pengguna.off')}`}
                                    tone={user.twoFactor ? 'success' : 'neutral'}
                                />
                            </div>
                        )}
                        <InputField name="full_name" label={t('Pengguna.fullName')} required autoComplete="off" />
                        <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <InputField
                                name="username"
                                label={t('Pengguna.username')}
                                description={t('Pengguna.usernameHelp')}
                                required
                                autoComplete="off"
                            />
                            <InputField
                                name="email"
                                label={t('Pengguna.email')}
                                type="email"
                                description={t('Pengguna.emailHelp')}
                                required
                                autoComplete="off"
                            />
                        </div>
                        {!user && <p className="text-sm text-muted-foreground">{t('Pengguna.createHelp')}</p>}
                    </SettingsSection>

                    <SettingsSection
                        id="peran"
                        title={t('Pengguna.sectionRoles')}
                        description={own ? t('Pengguna.ownRolesLocked') : t('Pengguna.rolesHelp')}
                    >
                        <RoleChoices roles={roleOptions} own={own} legend={t('Pengguna.roles')} />
                    </SettingsSection>

                    <SettingsSection
                        id="wawancara"
                        title={t('Pengguna.sectionInterview')}
                        description={own ? t('Pengguna.interviewSelf') : t('Pengguna.interviewIntro')}
                    >
                        <RadioGroupField
                            name="wawancara"
                            label={t('Pengguna.interviewLabel')}
                            disabled={own}
                            options={(
                                [
                                    ['none', 'interviewNone'],
                                    ['view', 'interviewView'],
                                    ['edit', 'interviewEdit'],
                                ] as Array<[InterviewLevel, string]>
                            ).map(([value, key]) => ({
                                value,
                                label: t(`Pengguna.${key}`),
                                description: t(`Pengguna.${key}Help`),
                            }))}
                        />
                    </SettingsSection>
                </SettingsSections>

                <div className="mt-2 flex flex-col-reverse gap-3 border-t pt-6 sm:flex-row sm:justify-end">
                    <Button variant="outline" asChild>
                        <a href={links.back}>{t('App.back')}</a>
                    </Button>
                    <SubmitButton>
                        <Icon name="floppy-disk" />
                        {t('Pengguna.save')}
                    </SubmitButton>
                </div>
            </SpmbForm>

            {user && own && (
                <p className="text-sm text-muted-foreground">
                    {t('Pengguna.selfActions')}{' '}
                    <a href={urls.profile} className="font-medium text-primary underline-offset-4 hover:underline">
                        {t('Pengguna.openProfile')}
                    </a>
                </p>
            )}
            {user && !own && <AccountActions user={user} links={links} />}
        </div>
    );
}

function RoleChoices({ roles, own, legend }: { roles: RoleOption[]; own: boolean; legend: string }) {
    const t = useT();
    const { control } = useFormContext<{ roles: string[] }>();

    return (
        <FormField
            control={control}
            name="roles"
            render={({ field }) => {
                const ticked = Array.isArray(field.value) ? field.value : [];

                return (
                    <FormItem>
                        <fieldset>
                            <legend className="sr-only">{legend}</legend>
                            <ul className="grid grid-cols-1 gap-3 md:grid-cols-2">
                                {roles.map((role) => {
                                    const id = `role-${role.key}`;
                                    const enabled = canToggle(role, own);
                                    const checked = ticked.includes(role.key);

                                    return (
                                        <li key={role.key}>
                                            <label
                                                htmlFor={id}
                                                className={cn(
                                                    'flex h-full items-start gap-3 rounded-md border p-3 has-[button[data-state=checked]]:border-primary has-[button[data-state=checked]]:bg-primary/5',
                                                    enabled ? 'cursor-pointer' : 'cursor-not-allowed opacity-70',
                                                )}
                                            >
                                                <Checkbox
                                                    id={id}
                                                    value={role.key}
                                                    checked={checked}
                                                    disabled={!enabled}
                                                    ref={role.key === roles[0]?.key ? field.ref : undefined}
                                                    onCheckedChange={(next) =>
                                                        field.onChange(
                                                            next === true
                                                                ? [
                                                                      ...ticked.filter((key) => key !== role.key),
                                                                      role.key,
                                                                  ]
                                                                : ticked.filter((key) => key !== role.key),
                                                        )
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <span className="grid gap-0.5 text-sm">
                                                    <span className="font-medium">{role.title}</span>
                                                    <span className="text-muted-foreground">
                                                        {role.locked ? t('Pengguna.roleLocked') : role.description}
                                                    </span>
                                                </span>
                                            </label>
                                        </li>
                                    );
                                })}
                            </ul>
                        </fieldset>
                        <FormMessage />
                    </FormItem>
                );
            }}
        />
    );
}

function post(url: string) {
    return new Promise<void>((resolve, reject) =>
        router.post(
            url,
            {},
            { preserveScroll: true, onSuccess: () => resolve(), onError: () => reject(new Error('failed')) },
        ),
    );
}

function AccountActions({ user, links }: { user: EditedUser; links: FormProps['links'] }) {
    const t = useT();
    const actions: Array<{
        key: string;
        url: string | null;
        show: boolean;
        icon: IconName;
        label: string;
        text: string;
        title: string;
        description: string;
        tone: 'default' | 'destructive';
    }> = [
        {
            key: 'reset',
            url: links.resetPassword,
            show: true,
            icon: 'password-validation',
            label: t('Pengguna.resetPassword'),
            text: t('Pengguna.resetPasswordText'),
            title: t('Pengguna.resetConfirmTitle', [user.name]),
            description: t('Pengguna.resetConfirmText', [user.name]),
            tone: 'default',
        },
        {
            key: 'two-factor',
            url: links.resetTwoFactor,
            show: user.twoFactor,
            icon: 'square-unlock-02',
            label: t('Pengguna.resetTwoFactor'),
            text: t('Pengguna.resetTwoFactorText'),
            title: t('Pengguna.resetTwoFactorConfirmTitle', [user.name]),
            description: t('Pengguna.resetTwoFactorConfirmText'),
            tone: 'default',
        },
        user.active
            ? {
                  key: 'deactivate',
                  url: links.deactivate,
                  show: true,
                  icon: 'user-block-01',
                  label: t('Pengguna.deactivate'),
                  text: t('Pengguna.deactivateText'),
                  title: t('Pengguna.deactivateConfirmTitle', [user.name]),
                  description: t('Pengguna.deactivateConfirmText'),
                  tone: 'destructive',
              }
            : {
                  key: 'activate',
                  url: links.activate,
                  show: true,
                  icon: 'user-check-01',
                  label: t('Pengguna.activate'),
                  text: t('Pengguna.activateText'),
                  title: t('Pengguna.activateConfirmTitle', [user.name]),
                  description: t('Pengguna.activateConfirmText'),
                  tone: 'default',
              },
    ];

    return (
        <SettingsSections className="border-t pt-8">
            <SettingsSection id="tindakan" title={t('Pengguna.accountTitle')}>
                <ul className="divide-y rounded-md border">
                    {actions
                        .filter((action) => action.show && action.url)
                        .map((action) => (
                            <li
                                key={action.key}
                                className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <p className="text-sm text-muted-foreground">{action.text}</p>
                                <ConfirmDialog
                                    title={action.title}
                                    description={action.description}
                                    confirmLabel={action.label}
                                    tone={action.tone}
                                    onConfirm={() => post(action.url!)}
                                    trigger={
                                        <Button
                                            type="button"
                                            variant={action.tone === 'destructive' ? 'destructive' : 'outline'}
                                            className="shrink-0"
                                        >
                                            <Icon name={action.icon} />
                                            {action.label}
                                        </Button>
                                    }
                                />
                            </li>
                        ))}
                </ul>
            </SettingsSection>
        </SettingsSections>
    );
}

Form.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
