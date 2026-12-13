import { InputField, SelectField, SpmbForm, SubmitButton, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { RegionSearch } from './RegionSearch';
import { ownershipOptions, schoolPost, schoolSchema, schoolValues, type SchoolInput } from './school-schema';
import type { SchoolRow } from './types';

/**
 * Add or edit one school inside the dialog of Referensi/Sekolah: name, level, status and NPSN, then where the
 * school is (with the region search when the national list is loaded).
 */
export function SchoolForm({
    school,
    levels,
    province,
    action,
    regionSearch,
    onDone,
}: {
    school: SchoolRow | null;
    levels: string[];
    province: string;
    action: string;
    regionSearch: string | null;
    onDone: () => void;
}) {
    const t = useT();
    const form = useSpmbForm({ schema: schoolSchema(t, levels), defaultValues: schoolValues(school, province) });

    return (
        <SpmbForm form={form} action={action} transform={schoolPost} onSuccess={onDone} className="grid gap-6">
            <fieldset className="grid gap-5 sm:grid-cols-2">
                <legend className="mb-3 text-sm font-semibold">{t('Referensi.sectionSchool')}</legend>
                <InputField<SchoolInput>
                    name="name"
                    label={t('Referensi.field.name')}
                    description={t('Referensi.nameHelp')}
                    required
                    autoComplete="off"
                    className="sm:col-span-2"
                />
                <SelectField<SchoolInput>
                    name="level"
                    label={t('Referensi.field.level')}
                    required
                    options={levels.map((level) => ({ value: level, label: level }))}
                />
                <SelectField<SchoolInput>
                    name="ownership"
                    label={t('Referensi.field.ownership')}
                    options={ownershipOptions(t)}
                />
                <InputField<SchoolInput>
                    name="npsn"
                    label={t('Referensi.field.npsn')}
                    description={t('Referensi.npsnHelp')}
                    inputMode="numeric"
                    autoComplete="off"
                    className="sm:col-span-2"
                />
            </fieldset>
            <fieldset className="grid gap-5 sm:grid-cols-2">
                <legend className="mb-3 text-sm font-semibold">{t('Referensi.sectionPlace')}</legend>
                {regionSearch && (
                    <RegionSearch<SchoolInput>
                        url={regionSearch}
                        fields={['province', 'regency', 'district', 'village']}
                        className="sm:col-span-2"
                    />
                )}
                <InputField<SchoolInput> name="province" label={t('Referensi.field.province')} />
                <InputField<SchoolInput>
                    name="regency"
                    label={t('Referensi.field.regency')}
                    description={t('Referensi.regencyHelp')}
                />
                <InputField<SchoolInput>
                    name="district"
                    label={t('Referensi.field.district')}
                    description={t('Referensi.districtHelp')}
                />
                <InputField<SchoolInput> name="village" label={t('Referensi.field.village')} />
                <TextareaField<SchoolInput>
                    name="address"
                    label={t('Referensi.field.address')}
                    rows={2}
                    className="sm:col-span-2"
                />
            </fieldset>
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('Referensi.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Referensi.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
