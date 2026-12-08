import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';

import {
    EmptyState,
    InputField,
    RadioGroupField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
    type StatusTone,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { followName } from './academic-year';
import { FormDialog } from './components/FormDialog';
import { EditDeleteButtons } from './components/RowButtons';
import { TranslationFields } from './components/TranslationFields';
import { waveSchema, type WaveFormValues } from './wave-rules';

export interface WaveRow {
    id: number;
    number: number;
    name: string;
    name_en: string;
    name_ar: string;
    description: string;
    description_en: string;
    description_ar: string;
    quota: number | null;
    quota_mode: string;
    online_quota: number | null;
    test_schedule_pending: boolean;
    is_active: boolean;
    registrations: number;
    status: string;
    opens_label: string;
    closes_label: string;
    opens_at: string;
    closes_at: string;
    announcement_at: string;
    reregistration_starts_at: string;
    reregistration_ends_at: string;
    deletable: boolean;
    update_url: string;
    delete_url: string;
}

type GelombangProps = PageProps<{
    years: { id: number; code: string; is_current: boolean }[];
    year: { id: number; code: string } | null;
    waves: WaveRow[];
    next_number: number | null;
    quota_modes: string[];
    locales: string[];
    index_url: string;
    create_url: string;
}>;

const statusTones: Record<string, StatusTone> = {
    belum_dibuka: 'info',
    aktif: 'success',
    ditutup: 'warning',
    selesai: 'neutral',
};

/** Registration waves of one academic year (D-121), with times in WIB. */
export default function Gelombang() {
    const { years, year, waves, index_url: indexUrl, create_url: createUrl } = usePage<GelombangProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<WaveRow | 'new' | null>(null);

    if (year === null) {
        return (
            <Card>
                <CardContent>
                    <EmptyState
                        icon="calendar-03"
                        title={t('Pendaftaran.waves.emptyTitle')}
                        description={t('Pendaftaran.waves.yearMissing')}
                    />
                </CardContent>
            </Card>
        );
    }

    const quotaText = (wave: WaveRow) =>
        wave.quota === null
            ? t('Pendaftaran.waves.noQuota')
            : `${wave.quota} (${t(`Pendaftaran.waves.quotaShort.${wave.quota_mode}`, [wave.online_quota ?? ''])})`;

    const addButton = (
        <Button type="button" onClick={() => setEditing('new')}>
            <Icon name="add-01" />
            {t('Pendaftaran.waves.add')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-end justify-between gap-3">
                <div className="flex w-full flex-col gap-2 sm:w-64">
                    <Label htmlFor="pilih-tahun">{t('Pendaftaran.waves.year')}</Label>
                    <Select
                        value={String(year.id)}
                        onValueChange={(value) => router.get(indexUrl, { tahun: value }, { preserveScroll: true })}
                    >
                        <SelectTrigger id="pilih-tahun" className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {years.map((option) => (
                                <SelectItem key={option.id} value={String(option.id)}>
                                    {option.is_current
                                        ? t('Pendaftaran.waves.yearCurrent', [option.code])
                                        : option.code}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                {addButton}
            </div>
            <Card className="py-0">
                <CardContent className="px-0">
                    {waves.length === 0 ? (
                        <EmptyState
                            icon="calendar-03"
                            title={t('Pendaftaran.waves.emptyTitle')}
                            description={t('Pendaftaran.waves.emptyText')}
                            action={addButton}
                        />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="ps-6">{t('Pendaftaran.waves.name')}</TableHead>
                                    <TableHead>{t('Pendaftaran.waves.times')}</TableHead>
                                    <TableHead>{t('Pendaftaran.waves.quota')}</TableHead>
                                    <TableHead className="text-end">{t('Pendaftaran.waves.registrations')}</TableHead>
                                    <TableHead>{t('Pendaftaran.waves.status')}</TableHead>
                                    <TableHead className="pe-6 text-end">{t('Pendaftaran.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {waves.map((wave) => (
                                    <TableRow key={wave.id}>
                                        <TableCell className="ps-6">
                                            <div className="font-medium">{wave.name}</div>
                                            <div className="text-sm text-muted-foreground">
                                                {t('Pendaftaran.waves.number')} {wave.number}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            <div>{wave.opens_label}</div>
                                            <div className="text-muted-foreground">
                                                {t('Pendaftaran.waves.until')} {wave.closes_label}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-sm">{quotaText(wave)}</TableCell>
                                        <TableCell className="text-end tabular-nums">{wave.registrations}</TableCell>
                                        <TableCell>
                                            <div className="flex flex-col items-start gap-1">
                                                <StatusBadge
                                                    group="wave"
                                                    status={wave.status}
                                                    label={t(`Pendaftaran.waveStatus.${wave.status}`)}
                                                    tone={statusTones[wave.status]}
                                                />
                                                {!wave.is_active && (
                                                    <span className="text-xs text-muted-foreground">
                                                        {t('Pendaftaran.waves.statusInactive')}
                                                    </span>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell className="pe-6">
                                            <EditDeleteButtons
                                                name={wave.name}
                                                onEdit={() => setEditing(wave)}
                                                deleteUrl={wave.delete_url}
                                                deletable={wave.deletable}
                                                confirmTitle={t('Pendaftaran.waves.deleteTitle', [wave.name])}
                                                confirmText={t('Pendaftaran.waves.deleteText')}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </CardContent>
            </Card>
            <FormDialog
                wide
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                title={
                    editing === 'new' || editing === null
                        ? t('Pendaftaran.waves.addTitle')
                        : t('Pendaftaran.waves.editTitle', [editing.name])
                }
                description={t('Pendaftaran.waves.formIntro', [year.code])}
            >
                {editing !== null && (
                    <WaveForm
                        key={editing === 'new' ? 'new' : editing.id}
                        row={editing === 'new' ? null : editing}
                        action={editing === 'new' ? createUrl : editing.update_url}
                        onDone={() => setEditing(null)}
                    />
                )}
            </FormDialog>
        </div>
    );
}

function WaveForm({ row, action, onDone }: { row: WaveRow | null; action: string; onDone: () => void }) {
    const { year, next_number: nextNumber, quota_modes: quotaModes, locales } = usePage<GelombangProps>().props;
    const t = useT();
    const nameTemplate = t('Pendaftaran.waves.nameDefault');
    const number = row ? String(row.number) : String(nextNumber ?? '');

    const defaults: WaveFormValues = {
        academic_year_id: String(year?.id ?? ''),
        number,
        name: row?.name ?? (number === '' ? '' : nameTemplate.replace('{0}', number)),
        opens_at: row?.opens_at ?? '',
        closes_at: row?.closes_at ?? '',
        announcement_at: row?.announcement_at ?? '',
        reregistration_starts_at: row?.reregistration_starts_at ?? '',
        reregistration_ends_at: row?.reregistration_ends_at ?? '',
        test_schedule_pending: row?.test_schedule_pending ?? false,
        quota: row?.quota === null || row?.quota === undefined ? '' : String(row.quota),
        quota_mode: row?.quota_mode ?? 'none',
        online_quota: row?.online_quota === null || row?.online_quota === undefined ? '' : String(row.online_quota),
        description: row?.description ?? '',
        is_active: row?.is_active ?? true,
        name_en: row?.name_en ?? '',
        name_ar: row?.name_ar ?? '',
        description_en: row?.description_en ?? '',
        description_ar: row?.description_ar ?? '',
    };
    const form = useSpmbForm({ schema: waveSchema(t), defaultValues: defaults });
    const quotaMode = form.watch('quota_mode');

    // The name follows the number while it is still the automatic one.
    const previousNumber = useRef(number);
    useEffect(() => {
        const subscription = form.watch((values, { name }) => {
            if (name !== 'number') return;
            const next = String(values.number ?? '');
            const followed = followName(String(values.name ?? ''), previousNumber.current, next, nameTemplate);
            previousNumber.current = next;
            if (followed !== values.name) form.setValue('name', followed);
        });

        return () => subscription.unsubscribe();
    }, [form, nameTemplate]);

    return (
        <SpmbForm
            form={form}
            action={action}
            visitOptions={{ forceFormData: true }}
            onSuccess={onDone}
            className="grid gap-6"
        >
            <div className="grid gap-5 sm:grid-cols-[10rem_1fr]">
                <InputField
                    name="number"
                    type="number"
                    inputMode="numeric"
                    label={t('Pendaftaran.waves.number')}
                    description={t('Pendaftaran.waves.numberHelp')}
                    required
                />
                <InputField
                    name="name"
                    label={t('Pendaftaran.waves.name')}
                    description={t('Pendaftaran.waves.nameHelp')}
                />
            </div>

            <fieldset className="grid gap-4">
                <legend className="mb-1 font-medium">{t('Pendaftaran.waves.timesSection')}</legend>
                <div className="grid gap-5 sm:grid-cols-2">
                    <InputField name="opens_at" type="datetime-local" label={t('Pendaftaran.waves.opensAt')} required />
                    <InputField
                        name="closes_at"
                        type="datetime-local"
                        label={t('Pendaftaran.waves.closesAt')}
                        required
                    />
                </div>
                <p className="text-sm text-muted-foreground">{t('Pendaftaran.waves.timesHelp')}</p>
            </fieldset>

            <fieldset className="grid gap-4">
                <legend className="mb-1 font-medium">{t('Pendaftaran.waves.laterSection')}</legend>
                <div className="grid gap-5 sm:grid-cols-3">
                    <InputField
                        name="announcement_at"
                        type="datetime-local"
                        label={t('Pendaftaran.waves.announcementAt')}
                    />
                    <InputField
                        name="reregistration_starts_at"
                        type="datetime-local"
                        label={t('Pendaftaran.waves.reregStartsAt')}
                    />
                    <InputField
                        name="reregistration_ends_at"
                        type="datetime-local"
                        label={t('Pendaftaran.waves.reregEndsAt')}
                    />
                </div>
                <p className="text-sm text-muted-foreground">{t('Pendaftaran.waves.laterHelp')}</p>
                <SwitchField
                    name="test_schedule_pending"
                    label={t('Pendaftaran.waves.testPending')}
                    description={t('Pendaftaran.waves.testPendingHelp')}
                />
            </fieldset>

            <fieldset className="grid gap-4">
                <legend className="mb-1 font-medium">{t('Pendaftaran.waves.quotaSection')}</legend>
                <InputField
                    name="quota"
                    type="number"
                    inputMode="numeric"
                    className="sm:max-w-56"
                    label={t('Pendaftaran.waves.quota')}
                    description={t('Pendaftaran.waves.quotaHelp')}
                />
                <RadioGroupField
                    name="quota_mode"
                    label={t('Pendaftaran.waves.quotaMode')}
                    description={t('Pendaftaran.waves.quotaModeNote')}
                    options={quotaModes.map((mode) => ({
                        value: mode,
                        label: t(`Pendaftaran.waves.quotaModes.${mode}`),
                        description: t(`Pendaftaran.waves.quotaModeHelp.${mode}`),
                    }))}
                />
                {quotaMode === 'online_limit' && (
                    <InputField
                        name="online_quota"
                        type="number"
                        inputMode="numeric"
                        className="sm:max-w-56"
                        label={t('Pendaftaran.waves.onlineQuota')}
                        required
                    />
                )}
            </fieldset>

            <TextareaField name="description" label={t('Pendaftaran.waves.description')} rows={3} />
            <SwitchField name="is_active" label={t('Pendaftaran.waves.isActive')} />
            <TranslationFields
                locales={locales}
                fields={[
                    { name: 'name', label: t('Pendaftaran.waves.name') },
                    { name: 'description', label: t('Pendaftaran.waves.description'), multiline: true },
                ]}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('Pendaftaran.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Pendaftaran.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

Gelombang.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
