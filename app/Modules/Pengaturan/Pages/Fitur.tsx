import { usePage } from '@inertiajs/react';
import { useRef, type ReactNode } from 'react';
import { useFormContext, useWatch } from 'react-hook-form';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import { EmptyState, SpmbForm, useConfirm, useSpmbForm, useSpmbFormStatus } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { menuIcon } from '@/lib/menu-icons';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

import { fiturSchema, initialOn, joinLabels, missingRequirements, type FeatureModule } from './fitur-form';

type FiturProps = PageProps<{ modules: FeatureModule[]; action: string }>;

/** Fitur (Super Admin): switch optional modules on or off; core modules are always on. */
export default function Fitur() {
    const { modules, action } = usePage<FiturProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema: fiturSchema, defaultValues: { aktif: initialOn(modules) } });
    const formRef = useRef<HTMLFormElement>(null);
    const { confirm, dialog } = useConfirm();
    const optional = modules.filter((module) => !module.core);
    const core = modules.filter((module) => module.core);

    const save = async () => {
        const ok = await confirm({
            title: t('Pengaturan.featuresConfirmTitle'),
            description: t('Pengaturan.featuresConfirmText'),
            confirmLabel: t('Pengaturan.featuresSave'),
        });
        if (ok) {
            formRef.current?.requestSubmit();
        }
    };

    return (
        <SpmbForm ref={formRef} form={form} action={action} visitOptions={{ forceFormData: true }}>
            <SettingsSections>
                <SettingsSection
                    id="fitur-tambahan"
                    title={t('Pengaturan.featuresOptional')}
                    description={t('Pengaturan.featuresIntro')}
                >
                    {optional.length === 0 ? (
                        <EmptyState
                            compact
                            icon="grid-view"
                            title={t('Pengaturan.featuresNone')}
                            description={t('Pengaturan.featuresNoneText')}
                        />
                    ) : (
                        <>
                            <OptionalList modules={modules} optional={optional} />
                            <div className="flex justify-end">
                                <SaveButton onClick={save}>{t('Pengaturan.featuresSave')}</SaveButton>
                            </div>
                        </>
                    )}
                </SettingsSection>
                <SettingsSection
                    id="fitur-dasar"
                    title={t('Pengaturan.featuresCore')}
                    description={t('Pengaturan.featuresCoreHelp')}
                >
                    <ul className="divide-y rounded-md border">
                        {core.map((module) => (
                            <ModuleRow key={module.name} module={module} on>
                                <Badge variant="outline" className="shrink-0">
                                    {t('Pengaturan.featureAlwaysOn')}
                                </Badge>
                            </ModuleRow>
                        ))}
                    </ul>
                </SettingsSection>
            </SettingsSections>
            {dialog}
        </SpmbForm>
    );
}

function SaveButton({ onClick, children }: { onClick: () => void; children: ReactNode }) {
    const { processing } = useSpmbFormStatus();

    return (
        <Button type="button" onClick={onClick} disabled={processing} className="w-full sm:w-auto">
            {processing && <Icon name="loading" className="animate-spin" />}
            {children}
        </Button>
    );
}

function OptionalList({ modules, optional }: { modules: FeatureModule[]; optional: FeatureModule[] }) {
    const t = useT();
    const on = (useWatch({ name: 'aktif' }) as string[] | undefined) ?? [];
    const { setValue } = useFormContext<{ aktif: string[] }>();
    const labelOf = (name: string) => modules.find((module) => module.name === name)?.label ?? name;

    return (
        <ul className="divide-y rounded-md border">
            {optional.map((module) => {
                const checked = on.includes(module.name);
                const missing = missingRequirements(module.name, modules, on);
                const waiting = missing.length > 0;
                const id = `fitur-${module.name.toLowerCase()}`;

                return (
                    <ModuleRow
                        key={module.name}
                        module={module}
                        on={checked && !waiting}
                        note={
                            waiting
                                ? t('Pengaturan.featuresWaiting', [joinLabels(missing.map(labelOf))])
                                : module.requires.length > 0
                                  ? t('Pengaturan.featuresNeeds', [joinLabels(module.requires.map(labelOf))])
                                  : undefined
                        }
                        labelId={`${id}-label`}
                        descriptionId={`${id}-desc`}
                    >
                        <span className="hidden text-sm text-muted-foreground sm:inline" aria-hidden="true">
                            {checked && !waiting ? t('Pengaturan.featureOn') : t('Pengaturan.featureOff')}
                        </span>
                        <Switch
                            name="aktif[]"
                            value={module.name}
                            checked={checked}
                            disabled={waiting}
                            aria-labelledby={`${id}-label`}
                            aria-describedby={`${id}-desc`}
                            onCheckedChange={(next) =>
                                setValue(
                                    'aktif',
                                    next
                                        ? [...on.filter((name) => name !== module.name), module.name]
                                        : on.filter((name) => name !== module.name),
                                    { shouldDirty: true },
                                )
                            }
                        />
                    </ModuleRow>
                );
            })}
        </ul>
    );
}

function ModuleRow({
    module,
    on,
    note,
    labelId,
    descriptionId,
    children,
}: {
    module: FeatureModule;
    on: boolean;
    note?: string;
    labelId?: string;
    descriptionId?: string;
    children: ReactNode;
}) {
    return (
        <li className="flex items-start gap-4 p-4">
            <Icon
                name={menuIcon(module.icon)}
                className={cn('mt-0.5 size-6 shrink-0', on ? 'text-primary' : 'text-muted-foreground')}
            />
            <div className="min-w-0 flex-1">
                <p id={labelId} className="font-medium">
                    {module.label}
                </p>
                <div id={descriptionId} className="text-sm text-muted-foreground">
                    {module.description && <p>{module.description}</p>}
                    {note && <p className="mt-1">{note}</p>}
                </div>
            </div>
            <div className="flex shrink-0 items-center gap-3">{children}</div>
        </li>
    );
}

Fitur.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
