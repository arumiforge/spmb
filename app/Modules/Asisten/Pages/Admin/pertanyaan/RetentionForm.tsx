import { z } from 'zod';

import { InputField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/** "Lama simpan pertanyaan": how many days the visitor questions are kept (Pertanyaan::update()). */
export function RetentionForm({
    value,
    min,
    max,
    action,
}: {
    value: string;
    min: number;
    max: number;
    action: string;
}) {
    const t = useT();
    const message = t('Asisten.retentionInvalid', [min, max]);
    const form = useSpmbForm({
        schema: z.object({
            retentionDays: z
                .string()
                .trim()
                .refine((days) => /^\d+$/.test(days) && Number(days) >= min && Number(days) <= max, message),
        }),
        defaultValues: { retentionDays: value },
    });

    return (
        <SpmbForm form={form} action={action} className="flex flex-col gap-4 sm:flex-row sm:items-start">
            <InputField<{ retentionDays: string }>
                name="retentionDays"
                label={t('Asisten.fieldRetention')}
                inputMode="numeric"
                required
                className="sm:w-64"
            />
            <SubmitButton className="sm:mt-[1.375rem]">
                <Icon name="floppy-disk" />
                {t('Asisten.save')}
            </SubmitButton>
        </SpmbForm>
    );
}
