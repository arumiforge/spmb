import { usePage } from '@inertiajs/react';
import { useRef } from 'react';
import { useWatch } from 'react-hook-form';

import { Notice } from '@/components/admin/Notice';
import {
    InputField,
    SelectField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import {
    addMinutes,
    ALL_WAVES,
    sessionPayload,
    sessionSchema,
    sessionValues,
    type SessionInput,
} from './session-schema';
import type { SesiProps, SessionRow } from './types';

/**
 * Add or edit one session inside the dialog of Tes/Sesi. The quota may stay empty: the server then uses the
 * room's capacity. When a session with participants moves to another date, time or room the server answers
 * with a `confirm` message; the dialog shows it and sends again with confirm=1 once staff agree.
 */
export function SessionForm({ row, action, onDone }: { row: SessionRow | null; action: string; onDone: () => void }) {
    const { form: setup, errors } = usePage<SesiProps>().props;
    const t = useT();
    // Set by the confirm button just before the submit reads it (state would arrive one render late).
    const confirmed = useRef(false);
    const form = useSpmbForm({
        schema: sessionSchema(t, setup.quotaMax),
        defaultValues: sessionValues(row, setup.defaults),
    });
    const [roomId, startsAt] = useWatch({ control: form.control, name: ['room_id', 'starts_at'] });
    const room = setup.rooms.find((option) => String(option.id) === roomId);
    // Inactive rooms stay selectable only for the session that already uses one.
    const rooms = setup.rooms.filter((option) => option.active !== false || option.id === row?.room.id);
    const askConfirm = typeof errors?.confirm === 'string' ? errors.confirm : null;

    const onStartBlur = () => {
        if (!form.getFieldState('ends_at').isDirty) {
            const end = addMinutes(startsAt, setup.duration);
            if (end) {
                form.setValue('ends_at', end, { shouldValidate: true });
            }
        }
    };

    return (
        <SpmbForm
            form={form}
            action={action}
            transform={(values) => sessionPayload(values, confirmed.current)}
            onSuccess={onDone}
            className="grid gap-5"
        >
            {rooms.length === 0 && <Notice tone="warning">{t('TesJadwal.sessionNoRooms')}</Notice>}
            <InputField<SessionInput> name="test_date" type="date" label={t('TesJadwal.sessionDate')} required />
            <div className="grid grid-cols-2 gap-4" onBlur={onStartBlur}>
                <InputField<SessionInput> name="starts_at" type="time" label={t('TesJadwal.sessionStart')} required />
                <InputField<SessionInput> name="ends_at" type="time" label={t('TesJadwal.sessionEnd')} required />
            </div>
            <div className="grid gap-5 sm:grid-cols-2">
                <SelectField<SessionInput>
                    name="room_id"
                    label={t('TesJadwal.sessionRoom')}
                    required
                    placeholder={t('TesJadwal.sessionRoomPick')}
                    options={rooms.map((option) => ({
                        value: String(option.id),
                        label: t('TesJadwal.roomOption', [option.name, option.capacity]),
                    }))}
                />
                <InputField<SessionInput>
                    name="quota"
                    label={t('TesJadwal.sessionQuota')}
                    description={
                        room ? t('TesJadwal.sessionQuotaRoom', [room.capacity]) : t('TesJadwal.sessionQuotaHelp')
                    }
                    placeholder={room ? String(room.capacity) : undefined}
                    inputMode="numeric"
                />
            </div>
            <SelectField<SessionInput>
                name="wave_id"
                label={t('TesJadwal.sessionWave')}
                description={t('TesJadwal.sessionWaveHelp')}
                options={[{ value: ALL_WAVES, label: t('TesJadwal.filterWaveNone') }, ...setup.waves]}
            />
            <InputField<SessionInput>
                name="label"
                label={t('TesJadwal.sessionLabel')}
                description={t('TesJadwal.sessionLabelHelp')}
            />
            <TextareaField<SessionInput> name="notes" label={t('TesJadwal.sessionNotes')} rows={2} />
            <SwitchField<SessionInput>
                name="is_active"
                label={t('TesJadwal.sessionActive')}
                description={t('TesJadwal.sessionActiveHelp')}
            />
            {askConfirm && (
                <Notice tone="warning">
                    <span className="font-medium">{t('TesJadwal.sessionConfirmTitle')}. </span>
                    {askConfirm}
                </Notice>
            )}
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('TesJadwal.cancel')}
                </Button>
                {askConfirm ? (
                    <SubmitButton
                        onClick={() => {
                            confirmed.current = true;
                        }}
                    >
                        <Icon name="calendar-check-in-01" />
                        {t('TesJadwal.sessionConfirmButton')}
                    </SubmitButton>
                ) : (
                    <SubmitButton>
                        <Icon name="floppy-disk" />
                        {t('TesJadwal.save')}
                    </SubmitButton>
                )}
            </div>
        </SpmbForm>
    );
}
