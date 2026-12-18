import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SelectField, SpmbForm, useSpmbForm } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { ColorField, hasErrors, ImageField, SaveBar, SettingsSection } from '../components';
import type { TampilanProps } from './types';

const FORM_ID = 'pengaturan-tampilan';
const FOLLOW = 'ikuti';
const schema = z.looseObject({});

/** Slots shown as a wide preview; the rest are square. */
const WIDE = new Set(['logo-melebar', 'gambar-bagikan']);

/**
 * "Tampilan" (`pengaturan.sekolah`, D-224): the brand colour (with a readability hint) and picture accent are saved
 * with the form; every logo, icon and cover photo is uploaded or removed on its own.
 */
export default function Tampilan() {
    const { values, artAccents, images, hero, accept, action } = usePage<SharedProps & TampilanProps>().props;
    const t = useT();
    const form = useSpmbForm({
        schema,
        defaultValues: { brand_color: values.brand_color, art_accent: values.art_accent || FOLLOW },
    });
    const errors = form.formState.errors as Record<string, unknown>;

    return (
        <PageLayout
            sections={[
                {
                    id: 'bagian-warna',
                    label: t('PengaturanSekolah.look.sections.color'),
                    error: hasErrors(errors, ['brand_color', 'art_accent']),
                },
                { id: 'bagian-logo', label: t('PengaturanSekolah.look.sections.logos') },
                { id: 'bagian-sampul', label: t('PengaturanSekolah.look.sections.hero') },
            ]}
        >
            <SpmbForm
                id={FORM_ID}
                form={form}
                action={action}
                method="put"
                transform={(data: Record<string, unknown>) => ({
                    ...data,
                    art_accent: data.art_accent === FOLLOW ? '' : data.art_accent,
                })}
                className="flex flex-col gap-6"
            >
                <SettingsSection
                    id="bagian-warna"
                    title={t('PengaturanSekolah.look.sections.color')}
                    intro={t('PengaturanSekolah.look.sections.colorHelp')}
                    icon="sparkles"
                    fields={['brand_color', 'art_accent']}
                >
                    <ColorField name="brand_color" label={t('PengaturanSekolah.look.sections.color')} />
                    <SelectField
                        name="art_accent"
                        label={t('PengaturanSekolah.look.accent')}
                        className="max-w-sm"
                        options={[FOLLOW, ...artAccents].map((accent) => ({
                            value: accent,
                            label: t(`PengaturanSekolah.look.accents.${accent === FOLLOW ? 'follow' : accent}`),
                        }))}
                    />
                    <SaveBar />
                </SettingsSection>
            </SpmbForm>

            <SettingsSection
                id="bagian-logo"
                title={t('PengaturanSekolah.look.sections.logos')}
                intro={t('PengaturanSekolah.look.sections.logosHelp')}
                icon="image-01"
            >
                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    {images.map((image) => (
                        <ImageField
                            key={image.slot}
                            label={image.label}
                            url={image.url}
                            uploadUrl={image.uploadUrl}
                            removeUrl={image.removeUrl}
                            maxKb={image.maxKb}
                            accept={accept}
                            shape={WIDE.has(image.slot) ? 'wide' : 'square'}
                        />
                    ))}
                </div>
            </SettingsSection>

            <SettingsSection
                id="bagian-sampul"
                title={t('PengaturanSekolah.look.sections.hero')}
                intro={t('PengaturanSekolah.look.sections.heroHelp', { max: hero.max })}
                icon="camera-01"
            >
                <p className="text-sm font-medium">
                    {t('PengaturanSekolah.look.heroCount', { count: hero.photos.length, max: hero.max })}
                </p>
                {hero.photos.length === 0 && (
                    <p className="text-sm text-muted-foreground">{t('PengaturanSekolah.look.heroEmpty')}</p>
                )}
                {hero.photos.length > 0 && (
                    <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {hero.photos.map((photo, index) => (
                            <li key={photo.file}>
                                <ImageField
                                    label={t('PengaturanSekolah.look.heroAlt', { number: index + 1 })}
                                    url={photo.url}
                                    uploadUrl={hero.uploadUrl}
                                    removeUrl={photo.removeUrl}
                                    maxKb={hero.maxKb}
                                    accept={accept}
                                    shape="wide"
                                    replaceable={false}
                                />
                            </li>
                        ))}
                    </ul>
                )}
                {hero.photos.length < hero.max && (
                    <ImageField
                        label={t('PengaturanSekolah.look.heroAdd')}
                        url={null}
                        uploadUrl={hero.uploadUrl}
                        maxKb={hero.maxKb}
                        accept={accept}
                        addOnly
                    />
                )}
            </SettingsSection>
        </PageLayout>
    );
}

Tampilan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
