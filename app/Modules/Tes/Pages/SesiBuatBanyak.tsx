import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { FieldError } from '@/components/admin/PasswordInput';
import { Notice } from '@/components/admin/Notice';
import { ConfirmDialog } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

interface Slot {
    start: string;
    end: string;
}

export interface GeneratorValues {
    date_from: string;
    date_to: string;
    weekdays: number[];
    slots: Slot[];
    rooms: number[];
    wave_id: number | null;
    label: string;
}

export interface GeneratorPreview {
    sessions: {
        date: string;
        day: string;
        starts_at: string;
        ends_at: string;
        time: string;
        room_id: number;
        room: string;
        quota: number;
        label: string;
    }[];
    skipped: { date: string; day: string; time: string | null; room: string | null; reason: string }[];
    count: number;
    seats: number;
}

export interface SesiBuatBanyakProps {
    title: string;
    description: string;
    breadcrumbs: { label: string; url?: string }[];
    hasYear: boolean;
    rooms: { id: number; name: string; capacity: number }[];
    waves: { id: number; name: string }[];
    defaults: GeneratorValues;
    preview: GeneratorPreview | null;
    limits: { days: number; slots: number; sessions: number };
    defaultPrefix: string;
    sessionsUrl: string;
    previewUrl: string;
    storeUrl: string;
}

const WEEKDAYS = [1, 2, 3, 4, 5, 6, 7];
const SHOWN_ROWS = 200;
const selectClass =
    'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm';

/** The same shape the server keeps (GeneratorInput::fromArray), to tell whether the form changed after the preview. */
function normalize(values: GeneratorValues, defaultPrefix: string): string {
    return JSON.stringify({
        date_from: values.date_from,
        date_to: values.date_to,
        weekdays: [...new Set(values.weekdays.map(Number))].sort((a, b) => a - b),
        slots: [...values.slots].sort((a, b) => a.start.localeCompare(b.start)),
        rooms: [...new Set(values.rooms.map(Number))].sort((a, b) => a - b),
        wave_id: values.wave_id === null ? null : Number(values.wave_id),
        label: values.label.trim() === '' ? defaultPrefix : values.label.trim(),
    });
}

const number = (value: number) => value.toLocaleString('id-ID');

/**
 * "Buat Banyak Sesi" (D-059, D-151): many test sessions at once from a date range, weekdays, time slots and rooms.
 * "Lihat Pratinjau" shows every session that would be made and every one skipped (test holiday or a clash in the same
 * room); nothing is saved until "Buat N Sesi" is confirmed, and the server checks everything again then.
 */
export default function SesiBuatBanyak() {
    const { hasYear, rooms, waves, defaults, preview, limits, defaultPrefix, sessionsUrl, previewUrl, storeUrl } =
        usePage<SharedProps & SesiBuatBanyakProps>().props;
    const t = useT();
    const form = useForm<GeneratorValues>(defaults);
    const errors = form.errors as Record<string, string | undefined>;
    const firstError = (prefix: string): string | undefined =>
        Object.entries(errors).find(([key]) => key === prefix || key.startsWith(`${prefix}.`))?.[1];
    const changed = preview !== null && normalize(form.data, defaultPrefix) !== normalize(defaults, defaultPrefix);

    if (!hasYear || rooms.length === 0) {
        return (
            <Notice tone="warning">
                {hasYear
                    ? t.or('TesPenjadwalan.generator.noRooms', 'Belum ada ruang tes yang aktif.')
                    : t.or('TesPenjadwalan.generator.noYear', 'Belum ada tahun ajaran yang aktif.')}
            </Notice>
        );
    }

    const toggle = (field: 'weekdays' | 'rooms', id: number, on: boolean) =>
        form.setData(field, on ? [...form.data[field], id] : form.data[field].filter((value) => value !== id));
    const setSlot = (index: number, key: keyof Slot, value: string) =>
        form.setData(
            'slots',
            form.data.slots.map((slot, i) => (i === index ? { ...slot, [key]: value } : slot)),
        );
    const showPreview = (event: FormEvent) => {
        event.preventDefault();
        form.post(previewUrl, { preserveState: true, preserveScroll: true });
    };
    const create = () =>
        new Promise((resolve, reject) => {
            form.post(storeUrl, { preserveScroll: true, onSuccess: resolve, onError: reject });
        });

    return (
        <div className="flex flex-col gap-6">
            <form onSubmit={showPreview} className="flex flex-col gap-6" noValidate>
                <Card>
                    <CardHeader>
                        <CardTitle>{t.or('TesPenjadwalan.generator.sectionDates', 'Tanggal dan hari')}</CardTitle>
                        <CardDescription>
                            {t.or('TesPenjadwalan.generator.rangeHint', 'Paling lama {days} hari dalam sekali buat.', {
                                days: limits.days,
                            })}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="date_from">
                                    {t.or('TesPenjadwalan.generator.dateFrom', 'Dari tanggal')}
                                </Label>
                                <Input
                                    id="date_from"
                                    type="date"
                                    value={form.data.date_from}
                                    onChange={(event) => form.setData('date_from', event.target.value)}
                                    aria-invalid={errors.date_from ? true : undefined}
                                    aria-describedby="date_from-error"
                                />
                                <FieldError id="date_from-error" message={errors.date_from} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="date_to">
                                    {t.or('TesPenjadwalan.generator.dateTo', 'Sampai tanggal')}
                                </Label>
                                <Input
                                    id="date_to"
                                    type="date"
                                    value={form.data.date_to}
                                    onChange={(event) => form.setData('date_to', event.target.value)}
                                    aria-invalid={errors.date_to ? true : undefined}
                                    aria-describedby="date_to-error"
                                />
                                <FieldError id="date_to-error" message={errors.date_to} />
                            </div>
                        </div>
                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                {t.or('TesPenjadwalan.generator.weekdays', 'Hari tes')}
                            </legend>
                            <div className="flex flex-wrap gap-x-5 gap-y-3">
                                {WEEKDAYS.map((day) => (
                                    <div key={day} className="flex items-center gap-2">
                                        <Checkbox
                                            id={`weekdays-${day}`}
                                            checked={form.data.weekdays.includes(day)}
                                            onCheckedChange={(on) => toggle('weekdays', day, on === true)}
                                        />
                                        <Label htmlFor={`weekdays-${day}`} className="font-normal">
                                            {t(`TesPenjadwalan.generator.days.${day}`)}
                                        </Label>
                                    </div>
                                ))}
                            </div>
                            <FieldError id="weekdays-error" message={firstError('weekdays')} />
                        </fieldset>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t.or('TesPenjadwalan.generator.sectionTimes', 'Jam sesi')}</CardTitle>
                        <CardDescription>
                            {t.or('TesPenjadwalan.generator.slotsHint', 'Paling banyak {max} jam sesi dalam sehari.', {
                                max: limits.slots,
                            })}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        {form.data.slots.map((slot, index) => (
                            <fieldset key={index} className="flex flex-wrap items-end gap-3">
                                <legend className="sr-only">
                                    {t.or('TesPenjadwalan.generator.slotLabel', 'Jam sesi {number}', {
                                        number: index + 1,
                                    })}
                                </legend>
                                <div className="grid gap-2">
                                    <Label htmlFor={`slot-${index}-start`}>
                                        {t.or('TesPenjadwalan.generator.slotStart', 'Mulai')} ({index + 1})
                                    </Label>
                                    <Input
                                        id={`slot-${index}-start`}
                                        type="time"
                                        className="w-36"
                                        value={slot.start}
                                        onChange={(event) => setSlot(index, 'start', event.target.value)}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor={`slot-${index}-end`}>
                                        {t.or('TesPenjadwalan.generator.slotEnd', 'Selesai')} ({index + 1})
                                    </Label>
                                    <Input
                                        id={`slot-${index}-end`}
                                        type="time"
                                        className="w-36"
                                        value={slot.end}
                                        onChange={(event) => setSlot(index, 'end', event.target.value)}
                                    />
                                </div>
                                {form.data.slots.length > 1 && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t.or(
                                            'TesPenjadwalan.generator.removeSlot',
                                            'Hapus jam sesi {number}',
                                            {
                                                number: index + 1,
                                            },
                                        )}
                                        onClick={() =>
                                            form.setData(
                                                'slots',
                                                form.data.slots.filter((_, i) => i !== index),
                                            )
                                        }
                                    >
                                        <Icon name="delete-02" />
                                    </Button>
                                )}
                            </fieldset>
                        ))}
                        <FieldError id="slots-error" message={firstError('slots')} />
                        {form.data.slots.length < limits.slots && (
                            <div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => form.setData('slots', [...form.data.slots, { start: '', end: '' }])}
                                >
                                    <Icon name="add-01" />
                                    {t.or('TesPenjadwalan.generator.addSlot', 'Tambah jam sesi')}
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t.or('TesPenjadwalan.generator.sectionRooms', 'Ruang dan gelombang')}</CardTitle>
                        <CardDescription>
                            {t.or(
                                'TesPenjadwalan.generator.roomsHint',
                                'Jumlah kursi tiap sesi sama dengan kapasitas ruangnya.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5">
                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                {t.or('TesPenjadwalan.generator.rooms', 'Ruang tes')}
                            </legend>
                            <div className="grid gap-3 sm:grid-cols-2">
                                {rooms.map((room) => (
                                    <div key={room.id} className="flex items-center gap-2">
                                        <Checkbox
                                            id={`room-${room.id}`}
                                            checked={form.data.rooms.includes(room.id)}
                                            onCheckedChange={(on) => toggle('rooms', room.id, on === true)}
                                        />
                                        <Label htmlFor={`room-${room.id}`} className="font-normal">
                                            {t.or('TesPenjadwalan.generator.roomOption', '{name} ({capacity} kursi)', {
                                                name: room.name,
                                                capacity: room.capacity,
                                            })}
                                        </Label>
                                    </div>
                                ))}
                            </div>
                            <FieldError id="rooms-error" message={firstError('rooms')} />
                        </fieldset>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="wave_id">
                                    {t.or('TesPenjadwalan.generator.wave', 'Untuk gelombang')}
                                </Label>
                                <select
                                    id="wave_id"
                                    className={selectClass}
                                    value={form.data.wave_id ?? ''}
                                    onChange={(event) =>
                                        form.setData(
                                            'wave_id',
                                            event.target.value === '' ? null : Number(event.target.value),
                                        )
                                    }
                                >
                                    <option value="">
                                        {t.or('TesPenjadwalan.generator.allWaves', 'Semua gelombang')}
                                    </option>
                                    {waves.map((wave) => (
                                        <option key={wave.id} value={wave.id}>
                                            {wave.name}
                                        </option>
                                    ))}
                                </select>
                                <FieldError id="wave_id-error" message={errors.wave_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="label">{t.or('TesPenjadwalan.generator.prefix', 'Nama sesi')}</Label>
                                <Input
                                    id="label"
                                    maxLength={50}
                                    value={form.data.label}
                                    onChange={(event) => form.setData('label', event.target.value)}
                                    aria-describedby="label-hint label-error"
                                />
                                <p id="label-hint" className="text-sm text-muted-foreground">
                                    {t.or(
                                        'TesPenjadwalan.generator.prefixHint',
                                        'Sesi diberi nama berurutan tiap hari, misalnya "{example}".',
                                        {
                                            example: `${form.data.label.trim() || defaultPrefix} 1`,
                                        },
                                    )}
                                </p>
                                <FieldError id="label-error" message={errors.label} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <div className="flex flex-wrap gap-3">
                    <Button type="submit" disabled={form.processing}>
                        <Icon name="view" />
                        {t.or('TesPenjadwalan.generator.previewButton', 'Lihat Pratinjau')}
                    </Button>
                    <Button type="button" variant="outline" asChild>
                        <Link href={sessionsUrl}>{t.or('TesPenjadwalan.cancel', 'Batal')}</Link>
                    </Button>
                </div>
            </form>

            {preview !== null && (
                <PreviewSection
                    preview={preview}
                    max={limits.sessions}
                    changed={changed}
                    processing={form.processing}
                    onCreate={create}
                />
            )}
        </div>
    );
}

function PreviewSection({
    preview,
    max,
    changed,
    processing,
    onCreate,
}: {
    preview: GeneratorPreview;
    max: number;
    changed: boolean;
    processing: boolean;
    onCreate: () => Promise<unknown>;
}) {
    const t = useT();
    const tooMany = preview.count > max;

    return (
        <section id="pratinjau" aria-labelledby="pratinjau-judul" className="flex flex-col gap-4">
            <Card>
                <CardHeader>
                    <CardTitle id="pratinjau-judul">
                        {t.or('TesPenjadwalan.generator.previewTitle', 'Pratinjau')}
                    </CardTitle>
                    <CardDescription>
                        {t.or('TesPenjadwalan.generator.previewSummary', '{count} sesi baru, total {seats} kursi.', {
                            count: number(preview.count),
                            seats: number(preview.seats),
                        })}
                    </CardDescription>
                </CardHeader>
                <CardContent className="flex flex-col gap-4">
                    {changed && (
                        <Notice tone="warning">
                            {t.or(
                                'TesPenjadwalan.generator.changed',
                                'Pilihan diubah setelah pratinjau. Lihat pratinjau lagi.',
                            )}
                        </Notice>
                    )}
                    {preview.count === 0 && (
                        <Notice tone="info">
                            {t.or(
                                'TesPenjadwalan.generator.previewNone',
                                'Tidak ada sesi yang bisa dibuat dari pilihan ini.',
                            )}
                        </Notice>
                    )}
                    {tooMany && (
                        <Notice tone="error">
                            {t.or(
                                'TesPenjadwalan.generator.previewTooMany',
                                'Paling banyak {max} sesi dalam sekali buat.',
                                {
                                    max: number(max),
                                },
                            )}
                        </Notice>
                    )}
                    {preview.count > 0 && (
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t.or('TesPenjadwalan.generator.colDay', 'Hari')}</TableHead>
                                        <TableHead>{t.or('TesPenjadwalan.generator.colTime', 'Jam')}</TableHead>
                                        <TableHead>{t.or('TesPenjadwalan.generator.colRoom', 'Ruang')}</TableHead>
                                        <TableHead className="text-right">
                                            {t.or('TesPenjadwalan.generator.colQuota', 'Kursi')}
                                        </TableHead>
                                        <TableHead>{t.or('TesPenjadwalan.generator.colLabel', 'Nama sesi')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {preview.sessions.slice(0, SHOWN_ROWS).map((session) => (
                                        <TableRow key={`${session.date}-${session.starts_at}-${session.room_id}`}>
                                            <TableCell>{session.day}</TableCell>
                                            <TableCell>{session.time}</TableCell>
                                            <TableCell>{session.room}</TableCell>
                                            <TableCell className="text-right">{session.quota}</TableCell>
                                            <TableCell>{session.label}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                            {preview.sessions.length > SHOWN_ROWS && (
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {t.or('TesPenjadwalan.generator.moreRows', 'dan {count} sesi lainnya.', {
                                        count: number(preview.sessions.length - SHOWN_ROWS),
                                    })}
                                </p>
                            )}
                        </div>
                    )}
                    {preview.count > 0 && !tooMany && (
                        <div>
                            <ConfirmDialog
                                title={t.or(
                                    'TesPenjadwalan.generator.confirmTitle',
                                    'Buat {count} sesi tes sekarang?',
                                    {
                                        count: number(preview.count),
                                    },
                                )}
                                description={t.or('TesPenjadwalan.generator.confirmText', 'Semua sesi langsung aktif.')}
                                confirmLabel={t.or('TesPenjadwalan.generator.createButton', 'Buat {count} Sesi', {
                                    count: number(preview.count),
                                })}
                                cancelLabel={t.or('TesPenjadwalan.cancel', 'Batal')}
                                onConfirm={onCreate}
                                trigger={
                                    <Button type="button" disabled={changed || processing}>
                                        <Icon name="calendar-03" />
                                        {t.or('TesPenjadwalan.generator.createButton', 'Buat {count} Sesi', {
                                            count: number(preview.count),
                                        })}
                                    </Button>
                                }
                            />
                        </div>
                    )}
                </CardContent>
            </Card>

            {preview.skipped.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {t.or('TesPenjadwalan.generator.skippedTitle', '{count} sesi dilewati', {
                                count: number(preview.skipped.length),
                            })}
                        </CardTitle>
                        <CardDescription>
                            {t.or('TesPenjadwalan.generator.skippedHint', 'Sesi ini tidak akan dibuat.')}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t.or('TesPenjadwalan.generator.colDay', 'Hari')}</TableHead>
                                    <TableHead>{t.or('TesPenjadwalan.generator.colTime', 'Jam')}</TableHead>
                                    <TableHead>{t.or('TesPenjadwalan.generator.colRoom', 'Ruang')}</TableHead>
                                    <TableHead>{t.or('TesPenjadwalan.generator.colReason', 'Alasan')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {preview.skipped.slice(0, SHOWN_ROWS).map((item, index) => (
                                    <TableRow key={`${item.date}-${item.time ?? ''}-${item.room ?? ''}-${index}`}>
                                        <TableCell>{item.day}</TableCell>
                                        <TableCell>
                                            {item.time ?? t.or('TesPenjadwalan.generator.wholeDay', 'Seharian')}
                                        </TableCell>
                                        <TableCell>
                                            {item.room ?? t.or('TesPenjadwalan.generator.allRooms', 'Semua ruang')}
                                        </TableCell>
                                        <TableCell>{item.reason}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            )}
        </section>
    );
}

SesiBuatBanyak.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
