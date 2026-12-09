import { usePage } from '@inertiajs/react';
import { useMemo, type ReactNode } from 'react';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import {
    InputField,
    RadioGroupField,
    SelectField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { ColorField } from './components/ColorField';
import { GroupedSelectField, type OptionGroup } from './components/GroupedSelectField';
import { ImageField } from './components/ImageField';
import { TranslationFields } from './components/TranslationFields';
import {
    DEFAULT_ACCENT,
    SOCIAL_FIELDS,
    TRANSLATED,
    sekolahDefaults,
    sekolahPayload,
    sekolahSchema,
    type BrandImage,
    type TranslatedField,
} from './sekolah-form';

type SekolahProps = PageProps<{
    values: Record<string, string | boolean>;
    images: BrandImage[];
    regions: OptionGroup[] | null;
    translations: string[];
    mapUrl: string;
    action: string;
}>;

const sections = ['identitas', 'kontak', 'media-sosial', 'tampilan', 'bahasa', 'logo', 'gambar-depan'] as const;

/**
 * Identitas Sekolah (white label): name, contact, social links, look, website languages, logos and the home
 * slides, saved by Sekolah::update() in one go.
 */
export default function Sekolah() {
    const { values, images, regions, translations, mapUrl, action } = usePage<SekolahProps>().props;
    const t = useT();

    const schema = useMemo(
        () =>
            sekolahSchema(
                {
                    colorInvalid: t('Pengaturan.colorInvalid'),
                    phoneInvalid: t('Pengaturan.phoneInvalid'),
                    translationTooLong: (max) => t('App.translationTooLong', [max]),
                },
                translations,
                images,
            ),
        // eslint-disable-next-line react-hooks/exhaustive-deps -- the texts and lists do not change on this page
        [translations, images],
    );
    const form = useSpmbForm({ schema, defaultValues: sekolahDefaults(values, translations, images) });

    const translated = (...fields: TranslatedField[]) =>
        fields.map((name) => ({
            name,
            label: t(`Pengaturan.${name}`),
            max: TRANSLATED[name].max,
            multiline: TRANSLATED[name].multiline,
        }));
    const label = (key: string) => t(`Pengaturan.${key}`);
    const rail = sections.map((id) => ({ id, label: railLabels[id](t) }));
    const brand = images.filter((image) => !image.slide);
    const slides = images.filter((image) => image.slide);

    return (
        <SpmbForm
            form={form}
            action={action}
            transform={(data) => sekolahPayload(data, images)}
            visitOptions={{ forceFormData: true }}
        >
            <SettingsSections rail={rail}>
                <SettingsSection
                    id="identitas"
                    title={label('sectionIdentity')}
                    description={label('sectionIdentityIntro')}
                >
                    <InputField name="name" label={label('name')} description={label('nameHelp')} required />
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <InputField
                            name="shortName"
                            label={label('shortName')}
                            description={label('shortNameHelp')}
                            required
                        />
                        <InputField name="tagline" label={label('tagline')} />
                    </div>
                    <InputField name="motto" label={label('motto')} description={label('mottoHelp')} />
                    <TextareaField name="address" label={label('address')} rows={3} />
                    {regions && regions.length > 0 && (
                        <GroupedSelectField
                            name="regionCode"
                            label={label('regionCode')}
                            optionalLabel={t('App.optional')}
                            groups={regions}
                            emptyLabel={label('regionCodeNone')}
                            description={label('regionCodeHelp')}
                        />
                    )}
                    <TranslationFields fields={translated('tagline', 'motto', 'address')} locales={translations} />
                </SettingsSection>

                <SettingsSection id="kontak" title={label('sectionContact')} description={label('sectionContactIntro')}>
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <InputField name="phone" label={label('phone')} type="tel" inputMode="tel" />
                        <InputField
                            name="whatsapp"
                            label={label('whatsapp')}
                            type="tel"
                            inputMode="tel"
                            description={label('whatsappHelp')}
                        />
                        <InputField name="email" label={label('email')} type="email" autoComplete="off" />
                        <InputField name="website" label={label('website')} type="url" placeholder="https://" />
                    </div>
                    <TextareaField
                        name="mapEmbed"
                        label={label('mapEmbed')}
                        description={label('mapEmbedHelp')}
                        placeholder={'<iframe src="https://www.google.com/maps/embed?pb=…"></iframe>'}
                        rows={3}
                    />
                    {mapUrl !== '' && (
                        <figure className="flex flex-col gap-2">
                            <figcaption className="text-sm text-muted-foreground">{label('mapPreview')}</figcaption>
                            <iframe
                                src={mapUrl}
                                title={t('App.mapTitle', [String(values.name ?? '')])}
                                className="h-64 w-full rounded-md border"
                                loading="lazy"
                                referrerPolicy="strict-origin-when-cross-origin"
                                allowFullScreen
                            />
                        </figure>
                    )}
                </SettingsSection>

                <SettingsSection
                    id="media-sosial"
                    title={label('sectionSocial')}
                    description={label('sectionSocialIntro')}
                >
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        {Object.entries(SOCIAL_FIELDS).map(([name, hint]) => (
                            <InputField
                                key={name}
                                name={name}
                                label={label(name)}
                                type="url"
                                placeholder={t('Pengaturan.socialPlaceholder', [hint])}
                            />
                        ))}
                    </div>
                </SettingsSection>

                <SettingsSection id="tampilan" title={label('sectionLook')} description={label('sectionLookIntro')}>
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <ColorField
                            name="primaryColor"
                            label={label('primaryColor')}
                            pickerLabel={label('colorPicker')}
                            description={label('primaryColorHelp')}
                            required
                        />
                        <SelectField
                            name="timezoneLabel"
                            label={label('timezoneLabel')}
                            required
                            options={['WIB', 'WITA', 'WIT'].map((value) => ({
                                value,
                                label: t(`Pengaturan.timezoneOptions.${value}`),
                            }))}
                        />
                    </div>
                    <InputField name="footerText" label={label('footerText')} />
                    <TranslationFields fields={translated('footerText')} locales={translations} />
                    <RadioGroupField
                        name="illustrationAccent"
                        label={label('illustrationAccent')}
                        description={label('illustrationAccentHelp')}
                        orientation="row"
                        options={[
                            { value: DEFAULT_ACCENT, label: label('accentDefault') },
                            { value: 'hijau', label: label('accentGreen') },
                        ]}
                    />
                </SettingsSection>

                <SettingsSection
                    id="bahasa"
                    title={label('sectionLanguages')}
                    description={label('sectionLanguagesIntro')}
                >
                    <SwitchField name="languageEn" label={label('languageEn')} description={label('languageEnHelp')} />
                    <SwitchField name="languageAr" label={label('languageAr')} description={label('languageArHelp')} />
                </SettingsSection>

                <SettingsSection id="logo" title={label('sectionImages')} description={label('sectionImagesIntro')}>
                    <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                        {brand.map((image) => (
                            <ImageField
                                key={image.key}
                                image={image}
                                label={label(image.key)}
                                description={label(`${image.key}Help`)}
                                currentAlt={t('Pengaturan.currentImage', [label(image.key)])}
                                removeLabel={label('removeImage')}
                            />
                        ))}
                    </div>
                    <InputField
                        name="partnerName"
                        label={label('partnerName')}
                        description={label('partnerNameHelp')}
                    />
                </SettingsSection>

                <SettingsSection
                    id="gambar-depan"
                    title={label('sectionSlides')}
                    description={
                        <>
                            {label('sectionSlidesIntro')} {label('heroSlideHelp')}
                        </>
                    }
                >
                    <div className="grid grid-cols-1 gap-6 md:grid-cols-2 2xl:grid-cols-3">
                        {slides.map((image, index) => (
                            <ImageField
                                key={image.key}
                                image={image}
                                label={t('Pengaturan.heroSlide', [index + 1])}
                                currentAlt={t('Pengaturan.currentImage', [t('Pengaturan.heroSlide', [index + 1])])}
                                removeLabel={label('removeImage')}
                            />
                        ))}
                    </div>
                </SettingsSection>
            </SettingsSections>

            <div className="sticky bottom-0 z-10 -mx-4 flex justify-end border-t bg-background/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
                <SubmitButton className="w-full sm:w-auto">{label('save')}</SubmitButton>
            </div>
        </SpmbForm>
    );
}

const railLabels: Record<(typeof sections)[number], (t: (key: string) => string) => string> = {
    identitas: (t) => t('Pengaturan.sectionIdentity'),
    kontak: (t) => t('Pengaturan.sectionContact'),
    'media-sosial': (t) => t('Pengaturan.sectionSocial'),
    tampilan: (t) => t('Pengaturan.sectionLook'),
    bahasa: (t) => t('Pengaturan.sectionLanguages'),
    logo: (t) => t('Pengaturan.sectionImages'),
    'gambar-depan': (t) => t('Pengaturan.sectionSlidesShort'),
};

Sekolah.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
