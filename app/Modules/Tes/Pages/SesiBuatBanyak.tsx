import { usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, type ReactNode } from 'react';
import { useFieldArray, useWatch } from 'react-hook-form';

import {
    CheckboxGroupField,
    EmptyState,
    InputField,
    SelectField,
    SpmbForm,
    SubmitButton,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import {
    estimateSessions,
    formChanged,
    generatorFormValues,
    generatorPayload,
    generatorSchema,
    type GeneratorInputValues,
} from './jadwal/generator';
import { GeneratorPreview } from './jadwal/GeneratorPreview';
import { ALL_WAVES } from './jadwal/session-schema';
import type { SesiBuatBanyakProps } from './jadwal/types';

const WEEKDAYS = ['1', '2', '3', '4', '5', '6', '7'];

function Step({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{title}</CardTitle>
                {description && <CardDescription>{description}</CardDescription>}
            </CardHeader>
            <CardContent className="grid gap-5">{children}</CardContent>
        </Card>
    );
}

/**
 * Buat Banyak Sesi: dates, weekdays, up to MAX_SLOTS times a day, rooms, wave and a name pattern. "Lihat
 * pratinjau" checks the choice on the server and shows what would be made (and skipped) below the form;
 * "Buat N sesi" then creates exactly that.
 */
export default function SesiBuatBanyak() {
    const { values, preview, rooms, waves, limits, links } = usePage<SesiBuatBanyakProps>().props;
    const t = useT();
    const initial = useMemo(() => generatorFormValues(values), [values]);
    const form = useSpmbForm({ schema: generatorSchema(t, limits), defaultValues: initial });
    const slots = useFieldArray({ control: form.control, name: 'slots' });
    const current = useWatch({ control: form.control }) as GeneratorInputValues;
    const estimate = estimateSessions({ ...initial, ...current }, limits.maxDays);
    const stale = preview !== null && formChanged({ ...initial, ...current }, initial);
    const previewRef = useRef<HTMLDivElement>(null);
    const slotError =
        (form.formState.errors.slots as { root?: { message?: string }; message?: string } | undefined)?.root?.message ??
        form.formState.errors.slots?.message;

    // Bring the fresh preview into view after "Lihat pratinjau".
    useEffect(() => {
        if (preview) {
            previewRef.current?.scrollIntoView?.({ behavior: 'smooth', block: 'start' });
        }
    }, [preview]);

    if (rooms.length === 0) {
        return (
            <Card>
                <EmptyState
                    icon="door-01:rounded-bulk"
                    title={t('TesJadwal.genNoRoomsTitle')}
                    description={t('TesJadwal.sessionNoRooms')}
                    action={
                        <Button asChild>
                            <a href={links.rooms}>
                                <Icon name="door-01" />
                                {t('TesJadwal.roomAdd')}
                            </a>
                        </Button>
                    }
                />
            </Card>
        );
    }

    return (
        <div className="flex flex-col gap-6">
            <SpmbForm form={form} action={links.preview} transform={generatorPayload} className="flex flex-col gap-6">
                <div className="grid gap-6 xl:grid-cols-2">
                    <Step title={t('TesJadwal.genStepDays')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <InputField<GeneratorInputValues>
                                name="date_from"
                                type="date"
                                label={t('TesJadwal.genDateFrom')}
                                required
                            />
                            <InputField<GeneratorInputValues>
                                name="date_to"
                                type="date"
                                label={t('TesJadwal.genDateTo')}
                                required
                            />
                        </div>
                        <CheckboxGroupField<GeneratorInputValues>
                            name="weekdays"
                            label={t('TesJadwal.genWeekdays')}
                            required
                            className="[&_[role=group]]:grid [&_[role=group]]:grid-cols-2 sm:[&_[role=group]]:grid-cols-4"
                            options={WEEKDAYS.map((day) => ({ value: day, label: t(`TesJadwal.weekdayNames.${day}`) }))}
                        />
                    </Step>

                    <Step
                        title={t('TesJadwal.genStepSlots')}
                        description={t('TesJadwal.genSlotsHelp', [limits.duration])}
                    >
                        <ol className="flex flex-col gap-3">
                            {slots.fields.map((field, index) => (
                                <li
                                    key={field.id}
                                    className="grid grid-cols-[1fr_1fr_auto] items-end gap-2 sm:grid-cols-[4.5rem_1fr_1fr_auto]"
                                >
                                    <span className="col-span-3 text-sm font-medium sm:col-span-1 sm:pb-2">
                                        {t('TesJadwal.genSlotN', [index + 1])}
                                    </span>
                                    <div className="grid gap-1.5">
                                        <Label
                                            htmlFor={`slot-${index}-start`}
                                            className="text-xs text-muted-foreground"
                                        >
                                            {t('TesJadwal.genSlotStart')}
                                        </Label>
                                        <Input
                                            id={`slot-${index}-start`}
                                            type="time"
                                            aria-invalid={slotError ? true : undefined}
                                            {...form.register(`slots.${index}.start`)}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor={`slot-${index}-end`} className="text-xs text-muted-foreground">
                                            {t('TesJadwal.genSlotEnd')}
                                        </Label>
                                        <Input
                                            id={`slot-${index}-end`}
                                            type="time"
                                            aria-invalid={slotError ? true : undefined}
                                            {...form.register(`slots.${index}.end`)}
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        disabled={slots.fields.length === 1}
                                        onClick={() => slots.remove(index)}
                                        aria-label={t('TesJadwal.genRemoveSlotN', [index + 1])}
                                    >
                                        <Icon name="delete-02" />
                                    </Button>
                                </li>
                            ))}
                        </ol>
                        {slotError && (
                            <p role="alert" className="text-sm text-destructive">
                                {slotError}
                            </p>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            className="justify-self-start"
                            disabled={slots.fields.length >= limits.maxSlots}
                            onClick={() => slots.append({ start: '', end: '' })}
                        >
                            <Icon name="add-01" />
                            {t('TesJadwal.genAddSlot')}
                        </Button>
                    </Step>

                    <Step title={t('TesJadwal.genStepRooms')} description={t('TesJadwal.genRoomsHelp')}>
                        <CheckboxGroupField<GeneratorInputValues>
                            name="rooms"
                            label={t('TesJadwal.genRooms')}
                            required
                            options={rooms.map((room) => ({
                                value: String(room.id),
                                label: t('TesJadwal.roomOption', [room.name, room.capacity]),
                            }))}
                        />
                    </Step>

                    <Step title={t('TesJadwal.genStepOther')}>
                        <SelectField<GeneratorInputValues>
                            name="wave_id"
                            label={t('TesJadwal.sessionWave')}
                            description={t('TesJadwal.sessionWaveHelp')}
                            options={[{ value: ALL_WAVES, label: t('TesJadwal.filterWaveNone') }, ...waves]}
                        />
                        <InputField<GeneratorInputValues>
                            name="label"
                            label={t('TesJadwal.genLabel')}
                            description={t('TesJadwal.genLabelHelp')}
                        />
                    </Step>
                </div>

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-sm text-muted-foreground" aria-live="polite">
                        {estimate !== null && t('TesJadwal.genEstimate', [estimate])}
                    </p>
                    <SubmitButton>
                        <Icon name="view" />
                        {t('TesJadwal.genPreview')}
                    </SubmitButton>
                </div>
            </SpmbForm>

            {preview && (
                <div ref={previewRef} className="scroll-mt-20">
                    <GeneratorPreview preview={preview} stale={stale} action={links.create} />
                </div>
            )}
        </div>
    );
}

SesiBuatBanyak.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
