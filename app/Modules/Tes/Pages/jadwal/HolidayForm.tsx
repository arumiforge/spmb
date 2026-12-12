import { InputField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { holidaySchema, type HolidayInput } from './holiday-schema';

/** Add a holiday (one date or a range) inside the dialog of Tes/Kalender. */
export function HolidayForm({
    date,
    limits,
    action,
    onDone,
}: {
    /** Date filled in (the day clicked), or empty. */
    date: string;
    limits: { rangeMax: number; noteMax: number };
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const form = useSpmbForm({
        schema: holidaySchema(t, limits),
        defaultValues: { date, date_to: '', note: '' },
    });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5">
            <div className="grid gap-4 sm:grid-cols-2">
                <InputField<HolidayInput> name="date" type="date" label={t('TesJadwal.holidayDate')} required />
                <InputField<HolidayInput>
                    name="date_to"
                    type="date"
                    label={t('TesJadwal.holidayDateTo')}
                    description={t('TesJadwal.holidayDateToHelp')}
                />
            </div>
            <InputField<HolidayInput>
                name="note"
                label={t('TesJadwal.holidayNote')}
                description={t('TesJadwal.holidayNoteHelp')}
                required
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('TesJadwal.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="calendar-block-01" />
                    {t('TesJadwal.holidayAdd')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
