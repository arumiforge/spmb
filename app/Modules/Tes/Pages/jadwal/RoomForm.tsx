import { InputField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { roomSchema, roomValues, type RoomInput, type RoomLimits } from './room-schema';
import type { RoomRow } from './types';

/** Add or edit one room inside the dialog of Tes/Ruang. */
export function RoomForm({
    room,
    rooms,
    limits,
    action,
    onDone,
}: {
    room: RoomRow | null;
    rooms: RoomRow[];
    limits: RoomLimits;
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const others = rooms.filter((row) => row.id !== room?.id).map((row) => row.name);
    const form = useSpmbForm({ schema: roomSchema(t, limits, others), defaultValues: roomValues(room, rooms) });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5">
            <InputField<RoomInput>
                name="name"
                label={t('TesJadwal.roomName')}
                description={t('TesJadwal.roomNameHelp')}
                required
                autoComplete="off"
            />
            <div className="grid gap-5 sm:grid-cols-2">
                <InputField<RoomInput>
                    name="capacity"
                    label={t('TesJadwal.roomCapacity')}
                    description={t('TesJadwal.roomCapacityHelp')}
                    required
                    inputMode="numeric"
                />
                <InputField<RoomInput>
                    name="sort_order"
                    label={t('TesJadwal.roomOrder')}
                    description={t('TesJadwal.roomOrderHelp')}
                    inputMode="numeric"
                />
            </div>
            <InputField<RoomInput>
                name="location"
                label={t('TesJadwal.roomLocation')}
                description={t('TesJadwal.roomLocationHelp')}
            />
            <SwitchField<RoomInput>
                name="is_active"
                label={t('TesJadwal.roomActive')}
                description={t('TesJadwal.roomDeactivateHint')}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('TesJadwal.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('TesJadwal.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
