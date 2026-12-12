import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { useForm, useFormState, useWatch, type FieldErrors, type Resolver } from 'react-hook-form';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import { RadioGroupField, SelectField, SpmbForm, SubmitButton, TextareaField } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { translate } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { FieldControl } from '../daftar/FieldControl';
import { RegionPicker } from '../daftar/RegionPicker';
import type { FormValues, Translate } from '../daftar/schema';
import { SchoolPicker } from '../daftar/SchoolPicker';
import { statementsFor } from '../daftar/statements';
import { REGION_LEVELS, sectionFields } from '../daftar/steps';
import { maybeText, optionsOf } from '../daftar/text';
import { StaffStatements } from './form/StaffStatements';
import type { StaffFormProps } from './form/types';
import { publicModes, staffPayload, validateStaffForm } from './form/validate';

/** Stable `t`, so the resolver is not rebuilt on every render. */
function useStableT(): Translate {
    const { t: translations } = usePage<SharedProps>().props;

    return useCallback<Translate>((key, replacements) => translate(translations, key, replacements), [translations]);
}

interface Ticks {
    classId: string;
    ids: ReadonlySet<number>;
}

const NONE: ReadonlySet<number> = new Set();

/** The ticked statement ids when they were made for this class, else none. */
function ticksFor(ticks: Ticks, classId: string | undefined): ReadonlySet<number> {
    return ticks.classId === (classId ?? '') ? ticks.ids : NONE;
}

function Fields({ children }: { children: ReactNode }) {
    return <div className="grid gap-5 sm:grid-cols-2">{children}</div>;
}

/**
 * The staff form for one registration (overhaul stage 8): the backup form (D-119, "Formulir Cadangan") with
 * class, any wave of the year, method, the class's statements confirmed by the parent or guardian and notes;
 * or the correction of a registration, where class and wave stay (they have their own dialogs). Every field
 * that is not hidden is shown, staff-only ones included. Uploads happen later on the detail page.
 */
export default function Form() {
    const props = usePage<StaffFormProps>().props;
    const { mode, registration, fields: staffFields, values, classes, statements, waves, links } = props;
    const t = useStableT();
    const { t: translations } = usePage<SharedProps>().props;
    const fields = useMemo(() => publicModes(staffFields), [staffFields]);
    const regionPicker = Boolean(links.regionChildren);

    // Ticks belong to the class they were made for: another class shows other statements and starts again (D-116).
    const [ticks, setTicks] = useState<Ticks>(() => ({ classId: '', ids: NONE }));
    const ticksRef = useRef(ticks);

    const resolver = useCallback<Resolver<FormValues>>(
        async (input) => {
            const problems = validateStaffForm(input, {
                fields,
                t,
                regionPicker,
                mode,
                statements,
                ticked: ticksFor(ticksRef.current, input.class_type_id),
            });
            if (Object.keys(problems).length === 0) {
                return { values: input, errors: {} };
            }
            const errors = Object.fromEntries(
                Object.entries(problems).map(([key, message]) => [key, { type: 'client', message }]),
            ) as FieldErrors<FormValues>;

            return { values: {}, errors };
        },
        [fields, t, regionPicker, mode, statements],
    );

    const form = useForm<FormValues>({ defaultValues: values, resolver, mode: 'onTouched' });
    const classId = (useWatch({ control: form.control, name: 'class_type_id' }) as string | undefined) ?? '';
    const hasGuardian = (useWatch({ control: form.control, name: 'has_guardian' }) as string | undefined) === '1';
    const { errors } = useFormState({ control: form.control, name: 'statements' });
    const shownStatements = useMemo(() => statementsFor(classId, statements), [classId, statements]);

    const ticked = ticksFor(ticks, classId);

    // Another class shows other statements: the ticks start again (D-116), also when coming back to a class.
    useEffect(
        () =>
            form.subscribe({
                name: 'class_type_id',
                formState: { values: true },
                callback: ({ values: current }) => {
                    if (ticksRef.current.ids.size > 0 && ticksRef.current.classId !== (current.class_type_id ?? '')) {
                        ticksRef.current = { classId: '', ids: NONE };
                        setTicks(ticksRef.current);
                    }
                },
            }),
        [form],
    );

    const toggle = (id: number, on: boolean) => {
        const next = new Set(ticksFor(ticksRef.current, classId));
        if (on) {
            next.add(id);
        } else {
            next.delete(id);
        }
        ticksRef.current = { classId, ids: next };
        setTicks(ticksRef.current);
        form.clearErrors('statements');
    };

    const staffHint = (key: string) => (staffFields[key] === 'staff' ? t('PendaftarForm.staffOnly') : undefined);
    const control = (key: string) => (
        <FieldControl key={key} name={key} mode={fields[key] ?? 'optional'} hint={staffHint(key)} />
    );

    const address = sectionFields(fields, 'address').filter(
        (key) => !(REGION_LEVELS as readonly string[]).includes(key) && key !== 'postal_code',
    );
    const regionKeys = REGION_LEVELS.filter((level) => level in fields);
    const parents = sectionFields(fields, 'parents');
    const of = (prefix: string) => parents.filter((key) => key.startsWith(prefix));
    const guardianKeys = of('guardian_');
    const contact = sectionFields(fields, 'contact');
    const guardianOptions = optionsOf(translations, 'Daftar.guardian.options');

    const rail = [
        { id: 'pendaftaran', label: t('PendaftarForm.sections.registration') },
        { id: 'calon-murid', label: t('PendaftarForm.sections.student') },
        { id: 'alamat', label: t('PendaftarForm.sections.address') },
        { id: 'sekolah-asal', label: t('PendaftarForm.sections.school') },
        { id: 'orang-tua', label: t('PendaftarForm.sections.parents') },
        ...(contact.length > 0 ? [{ id: 'kontak', label: t('PendaftarForm.sections.contact') }] : []),
        ...(mode === 'create' ? [{ id: 'pernyataan', label: t('PendaftarForm.sections.statements') }] : []),
        { id: 'catatan', label: t('PendaftarForm.sections.notes') },
    ];

    return (
        <SpmbForm
            form={form}
            action={links.save}
            transform={(checked) =>
                staffPayload(checked, fields, mode, statements, ticksFor(ticksRef.current, checked.class_type_id))
            }
            className="flex flex-col gap-6"
            data-testid="pendaftar-form"
        >
            {mode === 'create' && (
                <div className="flex flex-col gap-3 rounded-lg border bg-muted/40 p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <p className="flex items-start gap-2">
                        <Icon name="information-circle" className="mt-0.5 size-4 shrink-0 text-primary" />
                        {t('PendaftarForm.publicNote')}
                    </p>
                    {links.publicForm && (
                        <Button asChild variant="outline" size="sm" className="shrink-0">
                            <a href={links.publicForm} target="_blank" rel="noreferrer">
                                <Icon name="link-square-01" />
                                {t('PendaftarForm.publicLink')}
                            </a>
                        </Button>
                    )}
                </div>
            )}
            <p className="text-sm text-muted-foreground">{t('PendaftarForm.requiredNote')}</p>

            <SettingsSections rail={rail}>
                <SettingsSection
                    id="pendaftaran"
                    title={t('PendaftarForm.sections.registration')}
                    description={t('PendaftarForm.sectionIntro.registration')}
                >
                    {mode === 'create' ? (
                        <>
                            <RadioGroupField
                                name="class_type_id"
                                label={t('PendaftarForm.class')}
                                description={t('PendaftarForm.classHelp')}
                                required
                                options={classes.map((klass) => ({ value: String(klass.id), label: klass.name }))}
                            />
                            <SelectField
                                name="wave_id"
                                label={t('PendaftarForm.wave')}
                                description={t('PendaftarForm.waveHelp')}
                                required
                                options={waves.map((wave) => ({ value: String(wave.id), label: wave.label }))}
                            />
                        </>
                    ) : (
                        registration && (
                            <dl className="grid gap-3 text-sm sm:grid-cols-3">
                                <div>
                                    <dt className="text-muted-foreground">{t('PendaftarForm.number')}</dt>
                                    <dd className="font-medium tabular-nums">{registration.number}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">{t('PendaftarForm.class')}</dt>
                                    <dd className="font-medium">{registration.className}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">{t('PendaftarForm.wave')}</dt>
                                    <dd className="font-medium">{registration.waveName}</dd>
                                </div>
                            </dl>
                        )
                    )}
                    <RadioGroupField
                        name="method"
                        label={t('PendaftarForm.method')}
                        description={t('PendaftarForm.methodHelp')}
                        required
                        options={optionsOf(translations, 'PendaftarForm.methodOptions')}
                    />
                </SettingsSection>

                <SettingsSection
                    id="calon-murid"
                    title={t('PendaftarForm.sections.student')}
                    description={t('PendaftarForm.sectionIntro.student')}
                >
                    <Fields>{sectionFields(fields, 'student').map(control)}</Fields>
                </SettingsSection>

                <SettingsSection
                    id="alamat"
                    title={t('PendaftarForm.sections.address')}
                    description={t('PendaftarForm.sectionIntro.address')}
                >
                    <Fields>
                        {address.map(control)}
                        {regionKeys.length > 0 &&
                            (links.regionChildren ? (
                                <RegionPicker url={links.regionChildren} fields={fields} />
                            ) : (
                                regionKeys.map(control)
                            ))}
                        {'postal_code' in fields && control('postal_code')}
                    </Fields>
                </SettingsSection>

                <SettingsSection
                    id="sekolah-asal"
                    title={t('PendaftarForm.sections.school')}
                    description={t('PendaftarForm.sectionIntro.school')}
                >
                    <Fields>
                        {sectionFields(fields, 'school').map((key) =>
                            key === 'origin_school_name' ? (
                                <SchoolPicker
                                    key={key}
                                    url={links.schoolSearch}
                                    required={fields[key] === 'required'}
                                />
                            ) : (
                                control(key)
                            ),
                        )}
                    </Fields>
                </SettingsSection>

                <SettingsSection
                    id="orang-tua"
                    title={t('PendaftarForm.sections.parents')}
                    description={t('PendaftarForm.sectionIntro.parents')}
                >
                    {of('father_').length > 0 && (
                        <fieldset className="flex flex-col gap-4">
                            <legend className="mb-1 font-medium">{t('Daftar.groups.father')}</legend>
                            <Fields>{of('father_').map(control)}</Fields>
                        </fieldset>
                    )}
                    {of('mother_').length > 0 && (
                        <fieldset className="flex flex-col gap-4">
                            <legend className="mb-1 font-medium">{t('Daftar.groups.mother')}</legend>
                            <Fields>{of('mother_').map(control)}</Fields>
                        </fieldset>
                    )}
                    {guardianKeys.length > 0 && (
                        <>
                            <RadioGroupField
                                name="has_guardian"
                                label={t('Daftar.guardian.question')}
                                description={t('Daftar.guardian.help')}
                                options={guardianOptions.map((option) => ({
                                    ...option,
                                    description: maybeText(t, `Daftar.guardian.optionHelp.${option.value}`),
                                }))}
                            />
                            {hasGuardian && (
                                <fieldset className="flex flex-col gap-4">
                                    <legend className="mb-1 font-medium">{t('Daftar.groups.guardian')}</legend>
                                    <Fields>
                                        {guardianKeys.map((key) =>
                                            key === 'guardian_name' ? (
                                                <FieldControl
                                                    key={key}
                                                    name={key}
                                                    mode="required"
                                                    hint={staffHint(key)}
                                                />
                                            ) : (
                                                control(key)
                                            ),
                                        )}
                                    </Fields>
                                </fieldset>
                            )}
                        </>
                    )}
                </SettingsSection>

                {contact.length > 0 && (
                    <SettingsSection
                        id="kontak"
                        title={t('PendaftarForm.sections.contact')}
                        description={t('PendaftarForm.sectionIntro.contact')}
                    >
                        <Fields>{contact.map(control)}</Fields>
                    </SettingsSection>
                )}

                {mode === 'create' && (
                    <SettingsSection
                        id="pernyataan"
                        title={t('PendaftarForm.sections.statements')}
                        description={t('PendaftarForm.sectionIntro.statements')}
                    >
                        {classId === '' ? (
                            <p className="text-sm text-muted-foreground">{t('PendaftarForm.statementsPickClass')}</p>
                        ) : (
                            <StaffStatements
                                statements={shownStatements}
                                ticked={ticked}
                                onToggle={toggle}
                                error={errors.statements?.message}
                            />
                        )}
                    </SettingsSection>
                )}

                <SettingsSection
                    id="catatan"
                    title={t('PendaftarForm.sections.notes')}
                    description={t('PendaftarForm.sectionIntro.notes')}
                >
                    <TextareaField
                        name="notes"
                        label={t('PendaftarForm.notes')}
                        description={t('PendaftarForm.notesHelp')}
                        rows={3}
                    />
                    {mode === 'create' && (
                        <p className="flex items-start gap-2 text-sm text-muted-foreground">
                            <Icon name="document-attachment" className="mt-0.5 size-4 shrink-0" />
                            {t('PendaftarForm.noDocuments')}
                        </p>
                    )}
                </SettingsSection>
            </SettingsSections>

            <div className="flex flex-col-reverse gap-3 border-t pt-6 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <a href={links.back}>{t('PendaftarForm.cancel')}</a>
                </Button>
                <SubmitButton>
                    <Icon name={mode === 'create' ? 'user-add-01' : 'floppy-disk'} />
                    {mode === 'create' ? t('PendaftarForm.save') : t('PendaftarForm.saveEdit')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

Form.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
