import { router } from '@inertiajs/react';

import {
    FileField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useConfirm,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { TranslationFields } from '../components/TranslationFields';
import type { ChoiceLimits, FormValues } from '../types';
import { generalPayload, generalSchema, generalValues, type GeneralInput } from './schema';

const PICTURE_ACCEPT = ['image/png', 'image/jpeg', 'image/webp'];

/** "Tampilan asisten": widget switch, greeting (with translations) and the assistant picture. */
export function GeneralForm({
    values,
    greetingDefault,
    picture,
    locales,
    limits,
    action,
    removePicture,
}: {
    values: FormValues;
    greetingDefault: string;
    picture: string | null;
    locales: string[];
    limits: ChoiceLimits;
    action: string;
    removePicture: string;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const form = useSpmbForm({
        schema: generalSchema(t, limits, locales),
        defaultValues: generalValues(values, locales),
    });

    const remove = async () => {
        const ok = await confirm({
            title: t('Asisten.pictureRemoveConfirm'),
            confirmLabel: t('Asisten.pictureRemove'),
            cancelLabel: t('App.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(removePicture, {}, { preserveScroll: true });
        }
    };

    return (
        <>
            <SpmbForm
                form={form}
                action={action}
                transform={generalPayload}
                visitOptions={{ forceFormData: true }}
                className="grid gap-5"
            >
                <SwitchField<GeneralInput>
                    name="enabled"
                    label={t('Asisten.fieldEnabled')}
                    description={t('Asisten.fieldEnabledHelp')}
                />
                <TextareaField<GeneralInput>
                    name="greeting"
                    label={t('Asisten.fieldGreeting')}
                    description={t('Asisten.fieldGreetingHelp')}
                    placeholder={greetingDefault}
                    rows={3}
                />
                <TranslationFields
                    locales={locales}
                    fields={[{ name: 'greeting', label: t('Asisten.fieldGreeting'), multiline: true, rows: 3 }]}
                />
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div className="flex shrink-0 flex-col items-start gap-2">
                        <span className="flex size-16 items-center justify-center overflow-hidden rounded-full bg-primary/10 text-primary">
                            {picture ? (
                                <img
                                    src={picture}
                                    alt={t('Asisten.pictureCurrent')}
                                    className="size-14 object-contain"
                                />
                            ) : (
                                <Icon name="bot" className="size-8" label={t('Asisten.pictureDefault')} />
                            )}
                        </span>
                    </div>
                    <FileField<GeneralInput>
                        name="avatar"
                        label={t('Asisten.fieldPicture')}
                        description={t('Asisten.fieldPictureHelp')}
                        accept={PICTURE_ACCEPT}
                        maxSize={limits.pictureKb * 1024}
                        className="min-w-0 flex-1"
                    />
                </div>
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    {picture && (
                        <Button type="button" variant="outline" onClick={() => void remove()}>
                            <Icon name="delete-02" />
                            {t('Asisten.pictureRemove')}
                        </Button>
                    )}
                    <SubmitButton>
                        <Icon name="floppy-disk" />
                        {t('Asisten.save')}
                    </SubmitButton>
                </div>
            </SpmbForm>
            {dialog}
        </>
    );
}
