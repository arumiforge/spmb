import { usePage } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import {
    CheckboxField,
    InputField,
    SelectField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
    type SelectOption,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import {
    NONE,
    editableFields,
    groupDefaults,
    groupPayload,
    groupSchema,
    type GroupValues,
    type PengaturanProps,
    type PlatformSettingField,
    type PlatformSettingGroup,
} from './pengaturan-form';

const PATH = '/pengaturan-platform';

/**
 * "Pengaturan platform" (`/pengaturan-platform`, central hosts only): every `platform.*` setting of the catalogue,
 * one section and one form per group, built from the props so a new key needs no change here. Secrets are
 * write-only (only "Tersimpan"/"Belum diisi"); keys the server sets are shown read-only with the variable's name.
 */
export default function Pengaturan() {
    const { groups } = usePage<SharedProps & PengaturanProps>().props;
    const t = useT();

    return (
        <SettingsSections
            rail={groups.map((group) => ({ id: sectionId(group), label: group.title }))}
            railLabel={t('PlatformPengaturan.page.railLabel')}
        >
            {groups.map((group) => (
                <SettingsSection
                    key={group.id}
                    id={sectionId(group)}
                    title={group.title}
                    description={group.description ?? undefined}
                >
                    <GroupForm group={group} />
                </SettingsSection>
            ))}
        </SettingsSections>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function sectionId(group: PlatformSettingGroup): string {
    return `pengaturan-${group.id}`;
}

function GroupForm({ group }: { group: PlatformSettingGroup }) {
    const t = useT();
    const form = useSpmbForm({ schema: groupSchema, defaultValues: groupDefaults(group) });
    const locked = group.fields.filter((field) => field.locked !== null);

    if (editableFields(group).length === 0) {
        return (
            <div className="flex flex-col gap-5">
                {locked.map((field) => (
                    <LockedField key={field.key} field={field} />
                ))}
            </div>
        );
    }

    return (
        <SpmbForm
            form={form}
            action={`${PATH}/${group.id}`}
            method="put"
            transform={groupPayload(group)}
            aria-label={group.title}
            className="flex flex-col gap-5"
        >
            {group.fields.map((field) =>
                field.locked === null ? (
                    <EditableField key={field.key} field={field} t={t} />
                ) : (
                    <LockedField key={field.key} field={field} />
                ),
            )}
            <div>
                <SubmitButton>
                    <Icon name="floppy-disk" aria-hidden />
                    {t('PlatformPengaturan.page.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

function EditableField({ field, t }: { field: PlatformSettingField; t: TFunction }) {
    const name = `values.${field.name}` as const;
    const hint = field.hint ?? undefined;

    if (field.secret) {
        return (
            <div className="flex flex-col gap-3">
                {field.type === 'json' ? (
                    <TextareaField<GroupValues>
                        name={name}
                        label={<SecretLabel field={field} />}
                        description={secretHint(field, t)}
                        placeholder={t('PlatformPengaturan.page.secretPlaceholder')}
                        rows={4}
                    />
                ) : (
                    <InputField<GroupValues>
                        name={name}
                        label={<SecretLabel field={field} />}
                        description={secretHint(field, t)}
                        type="password"
                        autoComplete="new-password"
                        placeholder={t('PlatformPengaturan.page.secretPlaceholder')}
                    />
                )}
                {field.filled && (
                    <CheckboxField<GroupValues>
                        name={`clear.${field.name}`}
                        label={t('PlatformPengaturan.page.clear')}
                    />
                )}
            </div>
        );
    }

    switch (field.type) {
        case 'boolean':
            return <SwitchField<GroupValues> name={name} label={field.label} description={hint} />;
        case 'choice': {
            const options: SelectOption[] = [
                ...(field.nullable ? [{ value: NONE, label: t('PlatformPengaturan.page.none') }] : []),
                ...field.choices.map((choice) => ({ value: choice, label: choice })),
            ];

            return (
                <SelectField<GroupValues>
                    name={name}
                    label={field.label}
                    description={hint}
                    options={options}
                    required={!field.nullable}
                />
            );
        }
        case 'text':
        case 'json':
            return (
                <TextareaField<GroupValues>
                    name={name}
                    label={field.label}
                    description={hint}
                    rows={field.type === 'json' ? 5 : 3}
                />
            );
        default:
            return (
                <InputField<GroupValues>
                    name={name}
                    label={field.label}
                    description={hint}
                    required={!field.nullable && field.type !== 'integer_list' && field.type !== 'list'}
                    {...inputProps(field.type)}
                />
            );
    }
}

function inputProps(type: string): Pick<ComponentProps<'input'>, 'type' | 'inputMode' | 'autoComplete'> {
    switch (type) {
        case 'integer':
            return { type: 'number', inputMode: 'numeric' };
        case 'email':
            return { type: 'email', autoComplete: 'off' };
        case 'url':
            return { type: 'url', inputMode: 'url', autoComplete: 'off' };
        case 'phone':
            return { type: 'tel', inputMode: 'tel', autoComplete: 'off' };
        default:
            return { type: 'text', autoComplete: 'off' };
    }
}

function secretHint(field: PlatformSettingField, t: TFunction): string {
    return [field.hint, t('PlatformPengaturan.page.secretHint')].filter(Boolean).join(' ');
}

function FilledBadge({ filled }: { filled: boolean }) {
    const t = useT();

    return (
        <Badge variant={filled ? 'secondary' : 'outline'}>
            {t(filled ? 'PlatformPengaturan.page.filled' : 'PlatformPengaturan.page.empty')}
        </Badge>
    );
}

function SecretLabel({ field }: { field: PlatformSettingField }) {
    return (
        <span className="flex flex-wrap items-center gap-2">
            {field.label}
            <FilledBadge filled={field.filled} />
        </span>
    );
}

/** A key the server sets: its value when it may be shown, else only whether it is set, and the variable's name. */
function LockedField({ field }: { field: PlatformSettingField }) {
    const t = useT();
    const hidden = field.secret || field.locked === 'server';
    const variable = field.env ?? field.key;
    const shown =
        typeof field.value === 'boolean'
            ? t(field.value ? 'PlatformPengaturan.page.yes' : 'PlatformPengaturan.page.no')
            : field.value || t('PlatformPengaturan.page.emptyValue');

    return (
        <div className="flex flex-col gap-1.5" data-setting={field.key}>
            <p className="flex flex-wrap items-center gap-2 text-sm font-medium">
                {field.label}
                {hidden && <FilledBadge filled={field.filled} />}
            </p>
            {!hidden && <p className="text-sm break-words whitespace-pre-wrap">{shown}</p>}
            <p className="flex items-start gap-2 text-sm text-muted-foreground">
                <Icon name="square-lock-02" className="mt-0.5 size-4 shrink-0" aria-hidden />
                <span className="break-words">
                    {t(
                        field.locked === 'server'
                            ? 'PlatformPengaturan.page.lockedServer'
                            : 'PlatformPengaturan.page.lockedEnv',
                        [variable],
                    )}
                </span>
            </p>
        </div>
    );
}
