import { useEffect } from 'react';
import { useFormContext, useWatch } from 'react-hook-form';
import { z } from 'zod';

import { InputField, SelectField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useT, type TFunction } from '@/lib/i18n';
import { store, update } from '@/routes/referensi/sekolah';

import { fieldsBelow, parentField, useRegionOptions, type RegionField, type RegionOption } from './SekolahWilayah';

/** A row of the list as OriginSchoolData sends it (App\Modules\Referensi\Data\OriginSchoolData). */
export interface OriginSchool {
    id: number;
    name: string;
    npsn: string | null;
    level: 'sd' | 'mi' | 'sdlb' | 'paket_a' | 'lainnya';
    levelLabel: string;
    status: 'negeri' | 'swasta' | null;
    statusLabel: string | null;
    provinceCode: string | null;
    regencyCode: string | null;
    districtCode: string | null;
    villageCode: string | null;
    provinceName: string | null;
    regencyName: string | null;
    districtName: string | null;
    villageName: string | null;
    isActive: boolean;
}

/** A choice of a select (App\Modules\Referensi\Data\OptionData). */
export interface Option {
    value: string;
    label: string;
}

/** Radix Select has no empty value: "not known" is this, and becomes null when sent. */
export const STATUS_UNKNOWN = 'tidak-diketahui';

export function schoolSchema(t: TFunction) {
    const message = (key: string) => t(`Referensi.validation.${key}`);

    return z.object({
        name: z.string().trim().min(1, message('nameRequired')).max(200, message('nameMax')),
        npsn: z
            .string()
            .transform((value) => value.replace(/\s+/g, ''))
            .refine((value) => value === '' || /^\d{8}$/.test(value), message('npsnFormat')),
        level: z.string().min(1, message('levelRequired')),
        status: z.string(),
        province_code: z.string().min(1, message('provinceRequired')),
        regency_code: z.string().min(1, message('regencyRequired')),
        district_code: z.string().min(1, message('districtRequired')),
        village_code: z.string(),
    });
}

export type SchoolFormInput = z.input<ReturnType<typeof schoolSchema>>;
export type SchoolFormOutput = z.output<ReturnType<typeof schoolSchema>>;

export function formDefaults(school: OriginSchool | null): SchoolFormInput {
    return {
        name: school?.name ?? '',
        npsn: school?.npsn ?? '',
        level: school?.level ?? '',
        status: school?.status ?? STATUS_UNKNOWN,
        province_code: school?.provinceCode ?? '',
        regency_code: school?.regencyCode ?? '',
        district_code: school?.districtCode ?? '',
        village_code: school?.villageCode ?? '',
    };
}

/** The values as the server reads them: empty optional fields become null. */
export function toPayload(values: SchoolFormOutput): Record<string, string | null> {
    return {
        name: values.name,
        npsn: values.npsn === '' ? null : values.npsn,
        level: values.level,
        status: values.status === STATUS_UNKNOWN || values.status === '' ? null : values.status,
        province_code: values.province_code,
        regency_code: values.regency_code,
        district_code: values.district_code,
        village_code: values.village_code === '' ? null : values.village_code,
    };
}

const REGION_LABEL: Record<RegionField, 'province' | 'regency' | 'district' | 'village'> = {
    province_code: 'province',
    regency_code: 'regency',
    district_code: 'district',
    village_code: 'village',
};

/**
 * One region picker. Its list waits until the field above has a value; while loading, the saved choice of the
 * school being edited stays visible.
 */
function RegionField({
    name,
    current,
    required,
}: {
    name: RegionField;
    current: RegionOption | null;
    required?: boolean;
}) {
    const t = useT();
    const { control, setValue, getValues } = useFormContext<SchoolFormInput>();
    const parentName = parentField(name);
    const parentValue = useWatch({ control, name: parentName ?? name });
    const parent = parentName === null ? null : parentValue ? String(parentValue) : undefined;
    const list = useRegionOptions(parent);
    const key = REGION_LABEL[name];
    const value = String(useWatch({ control, name }) ?? '');
    const options = list.options.length > 0 || current === null || current.code !== value ? list.options : [current];

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem>
                    <FormLabel>
                        <span>{t(`Referensi.field.${key}`)}</span>
                        {required && (
                            <span aria-hidden="true" className="text-destructive">
                                *
                            </span>
                        )}
                    </FormLabel>
                    <Select
                        name={field.name}
                        value={field.value ?? ''}
                        onValueChange={(next) => {
                            field.onChange(next);
                            for (const below of fieldsBelow(name)) {
                                if (getValues(below) !== '') {
                                    setValue(below, '', { shouldDirty: true });
                                }
                            }
                        }}
                        disabled={parent === undefined}
                    >
                        <FormControl>
                            <SelectTrigger
                                ref={field.ref}
                                onBlur={field.onBlur}
                                className="w-full"
                                aria-required={required || undefined}
                                aria-busy={list.status === 'loading' || undefined}
                            >
                                <SelectValue
                                    placeholder={
                                        parent === undefined
                                            ? t(`Referensi.chooseFirst.${key}`)
                                            : list.status === 'loading'
                                              ? t('Referensi.regionLoading')
                                              : t(`Referensi.choose.${key}`)
                                    }
                                />
                            </SelectTrigger>
                        </FormControl>
                        <SelectContent>
                            {options.map((option) => (
                                <SelectItem key={option.code} value={option.code}>
                                    {option.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {list.status === 'failed' ? (
                        <FormDescription className="flex flex-wrap items-center gap-2 text-destructive">
                            <span>{t('Referensi.regionFailed')}</span>
                            <Button type="button" variant="link" size="sm" className="h-auto p-0" onClick={list.retry}>
                                {t('Referensi.regionRetry')}
                            </Button>
                        </FormDescription>
                    ) : (
                        name === 'village_code' && <FormDescription>{t('Referensi.villageHelp')}</FormDescription>
                    )}
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

function current(school: OriginSchool | null, field: RegionField): RegionOption | null {
    if (!school) return null;
    const pairs: Record<RegionField, [string | null, string | null, number]> = {
        province_code: [school.provinceCode, school.provinceName, 1],
        regency_code: [school.regencyCode, school.regencyName, 2],
        district_code: [school.districtCode, school.districtName, 3],
        village_code: [school.villageCode, school.villageName, 4],
    };
    const [code, name, level] = pairs[field];

    return code && name ? { code, name, level } : null;
}

export interface SekolahFormProps {
    /** The school to edit, or null to add one. */
    school: OriginSchool | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    levels: Option[];
    statuses: Option[];
}

/** Add/edit dialog of an origin school. */
export function SekolahForm({ school, open, onOpenChange, levels, statuses }: SekolahFormProps) {
    const t = useT();
    const form = useSpmbForm({ schema: schoolSchema(t), defaultValues: formDefaults(school) });
    const { reset } = form;

    useEffect(() => {
        if (open) reset(formDefaults(school));
    }, [open, school, reset]);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{t(school ? 'Referensi.editTitle' : 'Referensi.addTitle')}</DialogTitle>
                    <DialogDescription>{t('Referensi.formIntro')}</DialogDescription>
                </DialogHeader>
                <SpmbForm
                    form={form}
                    action={school ? update.url(school.id) : store.url()}
                    method={school ? 'put' : 'post'}
                    transform={toPayload}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col gap-4"
                >
                    <InputField<SchoolFormInput>
                        name="name"
                        label={t('Referensi.field.name')}
                        description={t('Referensi.nameHelp')}
                        required
                        autoComplete="off"
                    />
                    <div className="grid gap-4 sm:grid-cols-3">
                        <InputField<SchoolFormInput>
                            name="npsn"
                            label={t('Referensi.field.npsn')}
                            description={t('Referensi.npsnHelp')}
                            inputMode="numeric"
                            autoComplete="off"
                        />
                        <SelectField<SchoolFormInput>
                            name="level"
                            label={t('Referensi.field.level')}
                            options={levels}
                            required
                        />
                        <SelectField<SchoolFormInput>
                            name="status"
                            label={t('Referensi.field.status')}
                            options={[{ value: STATUS_UNKNOWN, label: t('Referensi.statusUnknown') }, ...statuses]}
                        />
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <RegionField name="province_code" current={current(school, 'province_code')} required />
                        <RegionField name="regency_code" current={current(school, 'regency_code')} required />
                        <RegionField name="district_code" current={current(school, 'district_code')} required />
                        <RegionField name="village_code" current={current(school, 'village_code')} />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('Referensi.cancel')}
                        </Button>
                        <SubmitButton>{t('Referensi.save')}</SubmitButton>
                    </DialogFooter>
                </SpmbForm>
            </DialogContent>
        </Dialog>
    );
}
