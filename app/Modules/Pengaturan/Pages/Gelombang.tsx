import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { useWatch } from 'react-hook-form';
import { z } from 'zod';

import {
    EmptyState,
    InputField,
    SelectField,
    SpmbForm,
    StatusBadge,
    SwitchField,
    useSpmbForm,
    type StatusTone,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { gelombang as gelombangPage } from '@/routes/pengaturan';
import * as gelombang from '@/routes/pengaturan/gelombang';
import type { SharedProps } from '@/types';

import { TranslationFields } from '../components';
import { FormSheet } from './Pendaftaran/FormSheet';
import { formatMoment } from './Pendaftaran/format';
import { ListCard } from './Pendaftaran/ListCard';
import { ResponsiveTable } from './Pendaftaran/ResponsiveTable';
import { RowActions, type RowAction } from './Pendaftaran/RowActions';
import { translated, type GelombangProps, type Option, type RegistrationWaveData } from './Pendaftaran/types';

const FORM_ID = 'gelombang-form';
const TONES: Record<RegistrationWaveData['status'], StatusTone> = {
    not_open: 'info',
    open: 'success',
    closed: 'warning',
    finished: 'neutral',
};

/** Rules live in SaveRegistrationWave on the server (overlap, order of times); its messages land on the fields. */
const schema = z.looseObject({});

type Editing = { row: RegistrationWaveData | null } | null;

/**
 * "Gelombang pendaftaran" (`pengaturan.pendaftaran`, D-224): the registration waves of one academic year
 * (`?tahun=`, the current year by default). Times are wall-clock values in the school's time zone.
 */
export default function Gelombang() {
    const { years, selectedYearId, waves, quotaModeOptions, timezone, yearsUrl, locale } = usePage<
        SharedProps & GelombangProps
    >().props;
    const t = useT();
    const [editing, setEditing] = useState<Editing>(null);
    const moment = (value: string | null) => formatMoment(value, locale);
    const selected = years.find((year) => year.id === selectedYearId) ?? null;

    if (selected === null) {
        return (
            <Card>
                <CardContent>
                    <EmptyState
                        icon="calendar-03"
                        title={t('PengaturanPendaftaran.waves.noYearsTitle')}
                        description={t('PengaturanPendaftaran.waves.noYearsBody')}
                        action={
                            <Button asChild>
                                <Link href={yearsUrl}>{t('PengaturanPendaftaran.waves.goToYears')}</Link>
                            </Button>
                        }
                    />
                </CardContent>
            </Card>
        );
    }

    const yearLabel = (year: (typeof years)[number]) =>
        year.isCurrent ? `${year.code} ${t('PengaturanPendaftaran.waves.currentSuffix')}` : year.code;

    const actions = (row: RegistrationWaveData): RowAction[] => [
        {
            key: 'edit',
            label: t('PengaturanPendaftaran.common.edit'),
            icon: 'edit-02',
            onSelect: () => setEditing({ row }),
        },
        row.isActive
            ? {
                  key: 'active',
                  label: t('PengaturanPendaftaran.common.deactivate'),
                  icon: 'view-off',
                  visit: { method: 'put', url: gelombang.active.url(row.id), data: { active: false } },
              }
            : {
                  key: 'active',
                  label: t('PengaturanPendaftaran.common.activate'),
                  icon: 'checkmark-circle-02',
                  visit: { method: 'put', url: gelombang.active.url(row.id), data: { active: true } },
              },
        {
            key: 'delete',
            label: t('PengaturanPendaftaran.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('PengaturanPendaftaran.waves.deleteTitle', { name: row.name }),
                description: t('PengaturanPendaftaran.waves.deleteBody'),
                destructive: true,
            },
            visit: { method: 'delete', url: gelombang.destroy.url(row.id) },
        },
    ];

    const quota = (row: RegistrationWaveData): ReactNode => (
        <div className="flex flex-col gap-0.5">
            <span>
                {row.quota === null
                    ? t('PengaturanPendaftaran.waves.noQuota')
                    : t('PengaturanPendaftaran.waves.quotaValue', { quota: row.quota })}
            </span>
            {row.quotaMode !== 'none' && <span className="text-xs text-muted-foreground">{row.quotaModeLabel}</span>}
        </div>
    );

    const addButton = (
        <Button type="button" onClick={() => setEditing({ row: null })}>
            <Icon name="add-01" aria-hidden />
            {t('PengaturanPendaftaran.waves.add')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-6">
            <Card>
                <CardContent className="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
                    <Label htmlFor="gelombang-tahun" className="shrink-0">
                        {t('PengaturanPendaftaran.waves.year')}
                    </Label>
                    <Select
                        value={String(selected.id)}
                        onValueChange={(value) =>
                            router.get(gelombangPage.url({ query: { tahun: value } }), {}, { preserveScroll: true })
                        }
                    >
                        <SelectTrigger id="gelombang-tahun" className="w-full sm:w-72">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {years.map((year) => (
                                <SelectItem key={year.id} value={String(year.id)}>
                                    {yearLabel(year)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </CardContent>
            </Card>

            <ListCard
                title={t('PengaturanPendaftaran.waves.listTitle', { year: selected.code })}
                intro={t('PengaturanPendaftaran.waves.listIntro', { zone: timezone.short })}
                icon="calendar-check-in-01"
                action={waves.length > 0 ? addButton : undefined}
            >
                {waves.length === 0 ? (
                    <EmptyState
                        icon="calendar-check-in-01"
                        title={t('PengaturanPendaftaran.waves.emptyTitle')}
                        description={t('PengaturanPendaftaran.waves.emptyBody')}
                        action={addButton}
                        compact
                    />
                ) : (
                    <ResponsiveTable
                        rows={waves}
                        getId={(row) => row.id}
                        caption={t('PengaturanPendaftaran.waves.listTitle', { year: selected.code })}
                        title={{
                            key: 'name',
                            header: t('PengaturanPendaftaran.waves.name'),
                            cell: (row) => (
                                <div className="flex flex-col gap-1">
                                    <span className="flex flex-wrap items-center gap-2">
                                        <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-muted text-sm tabular-nums">
                                            {row.number}
                                        </span>
                                        <span className="break-words">{row.name}</span>
                                        {!row.isActive && (
                                            <Badge variant="outline">
                                                {t('PengaturanPendaftaran.common.inactive')}
                                            </Badge>
                                        )}
                                    </span>
                                    {row.announcementAt && (
                                        <span className="text-xs font-normal text-muted-foreground">
                                            {t('PengaturanPendaftaran.waves.announcement', {
                                                date: moment(row.announcementAt) ?? '',
                                            })}
                                        </span>
                                    )}
                                </div>
                            ),
                        }}
                        columns={[
                            {
                                key: 'period',
                                header: t('PengaturanPendaftaran.waves.period'),
                                cell: (row) =>
                                    t('PengaturanPendaftaran.waves.periodValue', {
                                        opens: moment(row.opensAt) ?? '',
                                        closes: moment(row.closesAt) ?? '',
                                    }),
                            },
                            { key: 'quota', header: t('PengaturanPendaftaran.waves.quota'), cell: quota },
                            {
                                key: 'status',
                                header: t('PengaturanPendaftaran.common.status'),
                                cell: (row) => (
                                    <StatusBadge
                                        group="wave"
                                        status={row.status}
                                        label={row.statusLabel}
                                        tone={TONES[row.status]}
                                    />
                                ),
                            },
                        ]}
                        actions={(row) => <RowActions name={row.name} actions={actions(row)} />}
                    />
                )}
            </ListCard>

            {editing && (
                <WaveForm
                    key={editing.row?.id ?? 'new'}
                    row={editing.row}
                    yearId={selected.id}
                    nextNumber={Math.min(9, Math.max(0, ...waves.map((wave) => wave.number)) + 1)}
                    quotaModeOptions={quotaModeOptions}
                    zone={timezone.short}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

function WaveForm({
    row,
    yearId,
    nextNumber,
    quotaModeOptions,
    zone,
    onClose,
}: {
    row: RegistrationWaveData | null;
    yearId: number;
    nextNumber: number;
    quotaModeOptions: Option[];
    zone: string;
    onClose: () => void;
}) {
    const t = useT();
    const [open, setOpen] = useState(true);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            number: String(row?.number ?? nextNumber),
            name: translated(
                row?.name ?? t('PengaturanPendaftaran.waves.defaultName', { number: nextNumber }),
                row?.nameEn,
                row?.nameAr,
            ),
            opens_at: row?.opensAt ?? '',
            closes_at: row?.closesAt ?? '',
            quota_mode: row?.quotaMode ?? 'none',
            quota: row?.quota === null || row?.quota === undefined ? '' : String(row.quota),
            online_quota: row?.onlineQuota === null || row?.onlineQuota === undefined ? '' : String(row.onlineQuota),
            announcement_at: row?.announcementAt ?? '',
            reregistration_starts_at: row?.reregistrationStartsAt ?? '',
            reregistration_ends_at: row?.reregistrationEndsAt ?? '',
            test_schedule_pending: row?.testSchedulePending ?? false,
            description: translated(row?.description, row?.descriptionEn, row?.descriptionAr),
            is_active: row?.isActive ?? true,
        },
    });
    const mode = useWatch({ control: form.control, name: 'quota_mode' }) as string;
    const close = (next: boolean) => {
        setOpen(next);
        if (!next) {
            window.setTimeout(onClose, 300);
        }
    };

    return (
        <FormSheet
            open={open}
            onOpenChange={close}
            title={
                row
                    ? t('PengaturanPendaftaran.waves.editTitle', { name: row.name })
                    : t('PengaturanPendaftaran.waves.addTitle')
            }
            description={t('PengaturanPendaftaran.waves.formIntro', { zone })}
            formId={FORM_ID}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={FORM_ID}
                form={form}
                action={row ? gelombang.update.url(row.id) : gelombang.store.url()}
                method={row ? 'put' : 'post'}
                transform={(values) => ({
                    ...values,
                    academic_year_id: row?.academicYearId ?? yearId,
                    quota: values.quota_mode === 'none' ? null : values.quota,
                    online_quota: values.quota_mode === 'online_limit' ? values.online_quota : null,
                })}
                className="flex flex-col gap-5"
            >
                <InputField
                    name="number"
                    label={t('PengaturanPendaftaran.waves.number')}
                    description={t('PengaturanPendaftaran.waves.numberHelp')}
                    inputMode="numeric"
                    required
                />
                <TranslationFields name="name" label={t('PengaturanPendaftaran.waves.name')} required />
                <div className="grid gap-5 sm:grid-cols-2">
                    <InputField
                        name="opens_at"
                        type="datetime-local"
                        label={t('PengaturanPendaftaran.waves.opensAt')}
                        required
                    />
                    <InputField
                        name="closes_at"
                        type="datetime-local"
                        label={t('PengaturanPendaftaran.waves.closesAt')}
                        required
                    />
                </div>

                <fieldset className="flex flex-col gap-5 border-t pt-5">
                    <legend className="sr-only">{t('PengaturanPendaftaran.waves.quotaSection')}</legend>
                    <h3 className="text-sm font-semibold" aria-hidden>
                        {t('PengaturanPendaftaran.waves.quotaSection')}
                    </h3>
                    <SelectField
                        name="quota_mode"
                        label={t('PengaturanPendaftaran.waves.quotaMode')}
                        options={quotaModeOptions}
                        required
                    />
                    {mode !== 'none' && (
                        <InputField
                            name="quota"
                            type="number"
                            inputMode="numeric"
                            label={t('PengaturanPendaftaran.waves.quota')}
                            description={t('PengaturanPendaftaran.waves.quotaHelp')}
                            required={mode === 'close'}
                        />
                    )}
                    {mode === 'online_limit' && (
                        <InputField
                            name="online_quota"
                            type="number"
                            inputMode="numeric"
                            label={t('PengaturanPendaftaran.waves.onlineQuota')}
                            description={t('PengaturanPendaftaran.waves.onlineQuotaHelp')}
                            required
                        />
                    )}
                </fieldset>

                <fieldset className="flex flex-col gap-5 border-t pt-5">
                    <legend className="sr-only">{t('PengaturanPendaftaran.waves.scheduleSection')}</legend>
                    <h3 className="text-sm font-semibold" aria-hidden>
                        {t('PengaturanPendaftaran.waves.scheduleSection')}
                    </h3>
                    <InputField
                        name="announcement_at"
                        type="datetime-local"
                        label={t('PengaturanPendaftaran.waves.announcementAt')}
                    />
                    <div className="grid gap-5 sm:grid-cols-2">
                        <InputField
                            name="reregistration_starts_at"
                            type="datetime-local"
                            label={t('PengaturanPendaftaran.waves.reregistrationStartsAt')}
                        />
                        <InputField
                            name="reregistration_ends_at"
                            type="datetime-local"
                            label={t('PengaturanPendaftaran.waves.reregistrationEndsAt')}
                        />
                    </div>
                    <SwitchField
                        name="test_schedule_pending"
                        label={t('PengaturanPendaftaran.waves.testSchedulePending')}
                        description={t('PengaturanPendaftaran.waves.testSchedulePendingHelp')}
                    />
                </fieldset>

                <div className="flex flex-col gap-5 border-t pt-5">
                    <TranslationFields
                        name="description"
                        label={t('PengaturanPendaftaran.waves.descriptionField')}
                        multiline
                    />
                    <SwitchField
                        name="is_active"
                        label={t('PengaturanPendaftaran.waves.isActive')}
                        description={t('PengaturanPendaftaran.waves.isActiveHelp')}
                    />
                </div>
            </SpmbForm>
        </FormSheet>
    );
}

Gelombang.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
