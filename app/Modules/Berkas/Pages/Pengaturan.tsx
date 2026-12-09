import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import {
    EmptyState,
    InputField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    useConfirm,
    useSpmbForm,
    type StatusTone,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { dueKeys, type Due, type Kind } from './document-type-schema';
import { berkasSettingsSchema } from './settings-schema';

export interface DocumentTypeItem {
    id: number;
    code: string;
    name: string;
    description: string;
    kind: Kind;
    inForm: boolean;
    dueSelf: Due;
    dueAssisted: Due;
    showOnCard: boolean;
    required: boolean;
    mayFollow: boolean;
    active: boolean;
    /** "JPG, PNG, atau PDF, maksimal 2 MB" for uploads, null for paper. */
    rules: string | null;
    template: { enabled: boolean } | null;
    urls: { edit: string; move: string; delete: string };
}

export type BerkasPengaturanProps = PageProps<{
    settings: { imageMaxEdge: number; imageQuality: number; deadline: string };
    types: DocumentTypeItem[];
    links: { settings: string; add: string };
}>;

function Badge({ label, tone }: { label: string; tone: StatusTone }) {
    return <StatusBadge group="documentType" status={label} label={label} tone={tone} />;
}

function TypeRow({
    type,
    first,
    last,
    onDelete,
}: {
    type: DocumentTypeItem;
    first: boolean;
    last: boolean;
    onDelete: (type: DocumentTypeItem) => void;
}) {
    const t = useT();
    const move = (arah: 'naik' | 'turun') =>
        router.post(type.urls.move, { arah }, { preserveScroll: true, forceFormData: true });

    return (
        <li className="flex flex-col gap-3 py-4 sm:flex-row sm:items-start">
            <div className="flex shrink-0 gap-1 sm:flex-col" aria-label={t('Berkas.colOrder')}>
                <Button
                    type="button"
                    variant="outline"
                    size="icon-sm"
                    disabled={first}
                    onClick={() => move('naik')}
                    aria-label={t('Berkas.moveUpNamed', [type.name])}
                    title={t('Berkas.moveUp')}
                >
                    <Icon name="arrow-up-01-round" />
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="icon-sm"
                    disabled={last}
                    onClick={() => move('turun')}
                    aria-label={t('Berkas.moveDownNamed', [type.name])}
                    title={t('Berkas.moveDown')}
                >
                    <Icon name="arrow-down-01-round" />
                </Button>
            </div>
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                <p className="font-medium">
                    {type.name} <span className="text-xs font-normal text-muted-foreground">({type.code})</span>
                </p>
                {type.description && <p className="text-sm text-muted-foreground">{type.description}</p>}
                {type.rules && <p className="text-sm">{type.rules}</p>}
                <p className="text-sm text-muted-foreground">
                    {t('Berkas.dueLine', [t(dueKeys[type.dueSelf]), t(dueKeys[type.dueAssisted])])}
                </p>
                <div className="mt-1 flex flex-wrap gap-1">
                    <Badge label={t(type.kind === 'upload' ? 'Berkas.badgeUpload' : 'Berkas.badgePaper')} tone="info" />
                    {type.inForm && <Badge label={t('Berkas.badgeInForm')} tone="info" />}
                    <Badge
                        label={t(type.required ? 'Berkas.badgeRequired' : 'Berkas.badgeOptional')}
                        tone={type.required ? 'success' : 'neutral'}
                    />
                    {type.mayFollow && <Badge label={t('Berkas.badgeMayFollow')} tone="warning" />}
                    {type.showOnCard && <Badge label={t('Berkas.badgeOnCard')} tone="info" />}
                    {!type.active && <Badge label={t('Berkas.badgeInactive')} tone="neutral" />}
                    {type.template && (
                        <Badge
                            label={t(type.template.enabled ? 'Berkas.badgeTemplateOn' : 'Berkas.badgeTemplateOff')}
                            tone={type.template.enabled ? 'info' : 'neutral'}
                        />
                    )}
                </div>
            </div>
            <div className="flex shrink-0 flex-wrap gap-2">
                <Button variant="outline" size="sm" asChild>
                    <Link href={type.urls.edit} aria-label={`${t('Berkas.edit')}: ${type.name}`}>
                        <Icon name="edit-02" />
                        {t('Berkas.edit')}
                    </Link>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="text-destructive"
                    onClick={() => onDelete(type)}
                    aria-label={`${t('Berkas.delete')}: ${type.name}`}
                >
                    <Icon name="delete-02" />
                    {t('Berkas.delete')}
                </Button>
            </div>
        </li>
    );
}

/** Settings form: photo size and quality, deadline for documents handed in later. */
function ImageSettingsForm({ settings, action }: { settings: BerkasPengaturanProps['settings']; action: string }) {
    const t = useT();
    const form = useSpmbForm({
        schema: berkasSettingsSchema(t),
        defaultValues: {
            imageMaxEdge: String(settings.imageMaxEdge),
            imageQuality: String(settings.imageQuality),
            deadline: settings.deadline,
        },
    });

    return (
        <SpmbForm form={form} action={action} visitOptions={{ forceFormData: true }} className="flex flex-col gap-5">
            <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                <InputField
                    name="imageMaxEdge"
                    label={t('Berkas.imageMaxEdge')}
                    description={t('Berkas.imageMaxEdgeHelp')}
                    type="number"
                    inputMode="numeric"
                    required
                />
                <InputField
                    name="imageQuality"
                    label={t('Berkas.imageQuality')}
                    description={t('Berkas.imageQualityHelp')}
                    type="number"
                    inputMode="numeric"
                    required
                />
                <InputField
                    name="deadline"
                    label={t('Berkas.deadline')}
                    description={t('Berkas.deadlineHelp')}
                    type="date"
                />
            </div>
            <div>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Berkas.saveSettings')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

/**
 * Pengaturan → Daftar Berkas: the document types (order, kind, due moments, badges; add, edit, delete) and
 * the photo settings. The add/edit form is its own page (Berkas/JenisBerkas).
 */
export default function Pengaturan() {
    const { settings, types, links } = usePage<BerkasPengaturanProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const remove = async (type: DocumentTypeItem) => {
        const ok = await confirm({
            title: t('Berkas.deleteConfirm', [type.name]),
            description: t('Berkas.deleteConfirmText'),
            confirmLabel: t('Berkas.delete'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(type.urls.delete, {}, { preserveScroll: true, forceFormData: true });
        }
    };

    const addButton = (
        <Button asChild>
            <Link href={links.add}>
                <Icon name="add-01" />
                {t('Berkas.addType')}
            </Link>
        </Button>
    );

    return (
        <>
            <SettingsSections
                rail={[
                    { id: 'daftar-berkas', label: t('Berkas.typesHeading') },
                    { id: 'ukuran-foto', label: t('Berkas.imageHeading') },
                ]}
            >
                <SettingsSection
                    id="daftar-berkas"
                    title={t('Berkas.typesHeading')}
                    description={t('Berkas.typesHelp')}
                >
                    {types.length === 0 ? (
                        <EmptyState
                            icon="clipboard"
                            title={t('Berkas.typesEmptyTitle')}
                            description={t('Berkas.typesEmptyText')}
                            action={addButton}
                        />
                    ) : (
                        <>
                            <div>{addButton}</div>
                            <ol className="divide-y border-y" aria-label={t('Berkas.typesHeading')}>
                                {types.map((type, index) => (
                                    <TypeRow
                                        key={type.id}
                                        type={type}
                                        first={index === 0}
                                        last={index === types.length - 1}
                                        onDelete={remove}
                                    />
                                ))}
                            </ol>
                        </>
                    )}
                </SettingsSection>
                <SettingsSection id="ukuran-foto" title={t('Berkas.imageHeading')} description={t('Berkas.imageHelp')}>
                    <ImageSettingsForm settings={settings} action={links.settings} />
                </SettingsSection>
            </SettingsSections>
            {dialog}
        </>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
