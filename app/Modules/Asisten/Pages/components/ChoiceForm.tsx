import { z } from 'zod';

import { SelectField, SpmbForm, useSpmbForm } from '@/components/spmb';
import { useT } from '@/lib/i18n';
import * as routes from '@/routes/asisten/pilihan';
import { TranslationFields } from '@modules/Pengaturan/components';
import { translated } from '@modules/Pengaturan/Pages/Pendaftaran/types';
import { FormDialog } from '@modules/Situs/Pages/Staff/components/FormDialog';
import { useFormDialog } from '@modules/Situs/Pages/Staff/components/useFormDialog';

import { CHOICE_KINDS, type ChoicePage, type QuickChoice } from './admin-types';

const FORM = 'pilihan-form';
/** As ChoiceController::LABEL_MAX. */
const LABEL_MAX = 60;

/** Rules live in ChoiceController on the server; its messages land on the same fields. */
const schema = z.looseObject({});

/** Adds or changes one quick choice; the fields follow what the button does. */
export function ChoiceForm({
    row,
    pages,
    onClose,
}: {
    row: QuickChoice | null;
    pages: ChoicePage[];
    onClose: () => void;
}) {
    const t = useT();
    const dialog = useFormDialog(onClose);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            kind: row?.kind ?? 'page',
            page: row?.page ?? '',
            label: translated(row?.label.id, row?.label.en, row?.label.ar),
            answer: translated(row?.answer.id, row?.answer.en, row?.answer.ar),
        },
    });
    const kind = form.watch('kind');

    return (
        <FormDialog
            {...dialog}
            title={t(row ? 'AsistenAdmin.choices.edit' : 'AsistenAdmin.choices.add')}
            description={t('AsistenAdmin.choices.formIntro')}
            formId={FORM}
            saveLabel={t('AsistenAdmin.choices.saveOne')}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={FORM}
                form={form}
                action={row ? routes.ubah.url(row.id) : routes.tambah.url()}
                method={row ? 'put' : 'post'}
                visitOptions={{ preserveScroll: true, preserveState: true }}
                onSuccess={() => dialog.onOpenChange(false)}
                className="flex flex-col gap-5"
            >
                <TranslationFields
                    name="label"
                    label={t('AsistenAdmin.choices.label')}
                    description={t('AsistenAdmin.choices.labelHelp', [LABEL_MAX])}
                    required
                />
                <SelectField
                    name="kind"
                    label={t('AsistenAdmin.choices.kind')}
                    description={kind === 'whatsapp' ? t('AsistenAdmin.choices.whatsappHelp') : undefined}
                    options={CHOICE_KINDS.map((value) => ({ value, label: t(`AsistenAdmin.choices.kinds.${value}`) }))}
                    required
                />
                {kind === 'page' && (
                    <SelectField
                        name="page"
                        label={t('AsistenAdmin.choices.page')}
                        options={pages.map(({ value, shown }) => {
                            const label = t(`AsistenAdmin.choices.pages.${value}`);

                            return { value, label: shown ? label : t('AsistenAdmin.choices.pageOff', [label]) };
                        })}
                        required
                    />
                )}
                {kind === 'answer' && (
                    <TranslationFields
                        name="answer"
                        label={t('AsistenAdmin.choices.answer')}
                        description={t('AsistenAdmin.choices.answerHelp')}
                        required
                        multiline
                    />
                )}
            </SpmbForm>
        </FormDialog>
    );
}
