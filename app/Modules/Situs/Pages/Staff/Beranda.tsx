import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { useWatch } from 'react-hook-form';
import { z } from 'zod';

import { PageLayout, SpmbForm, useConfirm, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { beranda } from '@/routes/situs-admin';
import type { SharedProps } from '@/types';
import { hasErrors, SaveBar, SettingsSection, TranslationFields } from '@modules/Pengaturan/components';

import { ListError } from './components/ListError';
import { PublicPageBar } from './components/PublicPageBar';
import { RestOfPage } from './components/RestOfPage';
import { newUid, sameRows, withoutUid, withUids, type FormRow } from './components/rows';
import { RowsField } from './components/RowsField';
import type { BerandaProps, HomeSectionRow } from './components/tampilan';

const schema = z.looseObject({});

const EMPTY = { id: '', en: '', ar: '' };
const SEARCH_FIELDS = ['search_title', 'search_description'];

/**
 * "Beranda" (`situs.kelola`, D-254, D-264): which sections the public home page shows, in which order, texts of the
 * school's own, and how the website is presented in search results.
 */
export default function Beranda() {
    const { values, standard, sectionMax, searchDefaults, heroLinks, publicUrl } = usePage<SharedProps & BerandaProps>()
        .props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [defaultValues] = useState(() => ({ ...values, sections: withUids(values.sections) }));
    const [openRows, setOpenRows] = useState<ReadonlySet<string>>(new Set());
    const form = useSpmbForm({ schema, defaultValues });
    const errors = form.formState.errors as Record<string, unknown>;
    const rows = (useWatch({ control: form.control, name: 'sections' }) ?? []) as (HomeSectionRow & FormRow)[];
    const setRows = (next: (HomeSectionRow & FormRow)[]) =>
        form.setValue('sections', next, { shouldDirty: true, shouldValidate: false });

    const addText = () => {
        const uid = newUid();
        setOpenRows((before) => new Set(before).add(uid));
        setRows([...rows, { uid, type: 'text', enabled: true, title: { ...EMPTY }, body: { ...EMPTY } }]);
    };

    const reset = async () => {
        const ok = await confirm({
            title: t('SitusTampilan.beranda.resetTitle'),
            description: t('SitusTampilan.beranda.resetBody'),
            confirmLabel: t('SitusTampilan.beranda.reset'),
            cancelLabel: t('PengaturanPendaftaran.common.cancel'),
        });
        if (ok) {
            form.clearErrors('sections');
            setRows(withUids(standard));
        }
    };

    return (
        <PageLayout
            sections={[
                {
                    id: 'susunan-beranda',
                    label: t('SitusTampilan.beranda.listTitle'),
                    error: hasErrors(errors, ['sections']),
                },
                {
                    id: 'hasil-pencarian',
                    label: t('SitusTampilan.beranda.searchTitle'),
                    error: hasErrors(errors, SEARCH_FIELDS),
                },
            ]}
        >
            <SpmbForm
                form={form}
                action={beranda.url()}
                method="put"
                transform={(data) => ({ ...data, sections: (data.sections as FormRow[]).map(withoutUid) })}
                className="flex flex-col gap-6"
            >
                <PublicPageBar href={publicUrl} label={t('SitusAdmin.openSite')}>
                    {t('SitusTampilan.beranda.openHelp')}
                </PublicPageBar>

                <SettingsSection
                    id="susunan-beranda"
                    title={t('SitusTampilan.beranda.listTitle')}
                    icon="home-01"
                    fields={['sections']}
                >
                    <div className="grid gap-4">
                        <RestOfPage text={t('SitusTampilan.beranda.heroHelp')} links={heroLinks} />
                        <p className="text-sm text-muted-foreground">{t('SitusTampilan.beranda.listIntro')}</p>
                        <ListError name="sections" />
                        {rows.every((row) => !row.enabled) && (
                            <p className="rounded-lg border bg-muted/50 p-3 text-sm">
                                {t('SitusTampilan.beranda.allHidden')}
                            </p>
                        )}
                        <RowsField<HomeSectionRow & FormRow>
                            name="sections"
                            shownField="enabled"
                            label={t('SitusTampilan.beranda.listLabel')}
                            rowLabel={(row) =>
                                row.title.id.trim() ||
                                t(
                                    row.type === 'text' && row.body.id.trim() === ''
                                        ? 'SitusTampilan.beranda.newText'
                                        : `SitusTampilan.beranda.types.${row.type}`,
                                )
                            }
                            rowNote={(row) =>
                                row.type === 'text' && row.body.id.trim() !== '' ? (
                                    <span className="line-clamp-2">{row.body.id}</span>
                                ) : (
                                    t(`SitusTampilan.beranda.typeHelp.${row.type}`)
                                )
                            }
                            canDelete={(row) => row.type === 'text'}
                            openRows={openRows}
                        >
                            {(row, path) => (
                                <>
                                    <TranslationFields
                                        name={`${path}.title`}
                                        label={t('SitusTampilan.beranda.titleLabel')}
                                        description={
                                            row.type === 'text'
                                                ? t('SitusTampilan.beranda.textTitleHelp')
                                                : t('SitusTampilan.beranda.titleHelp', {
                                                      title: t(`SitusTampilan.beranda.types.${row.type}`),
                                                  })
                                        }
                                    />
                                    {row.type === 'text' && (
                                        <TranslationFields
                                            name={`${path}.body`}
                                            label={t('SitusTampilan.beranda.bodyLabel')}
                                            description={t('SitusTampilan.beranda.bodyHelp')}
                                            multiline
                                            required
                                        />
                                    )}
                                </>
                            )}
                        </RowsField>
                        {rows.length >= sectionMax && (
                            <p className="text-sm text-muted-foreground">
                                {t('SitusTampilan.beranda.full', { max: sectionMax })}
                            </p>
                        )}
                        <div className="flex flex-col gap-2 sm:flex-row">
                            {rows.length < sectionMax && (
                                <Button type="button" variant="outline" onClick={addText}>
                                    <Icon name="add-01" aria-hidden />
                                    {t('SitusTampilan.beranda.add')}
                                </Button>
                            )}
                            {!sameRows(rows, standard) && (
                                <Button type="button" variant="ghost" onClick={() => void reset()}>
                                    <Icon name="refresh" aria-hidden />
                                    {t('SitusTampilan.beranda.reset')}
                                </Button>
                            )}
                        </div>
                    </div>
                </SettingsSection>

                <SettingsSection
                    id="hasil-pencarian"
                    title={t('SitusTampilan.beranda.searchTitle')}
                    icon="search"
                    fields={SEARCH_FIELDS}
                >
                    <div className="grid gap-6">
                        <p className="text-sm text-muted-foreground">{t('SitusTampilan.beranda.searchIntro')}</p>
                        <TranslationFields
                            name="search_title"
                            label={t('SitusTampilan.beranda.searchTitleLabel')}
                            description={t('SitusTampilan.beranda.searchTitleHelp', { text: searchDefaults.title })}
                        />
                        <TranslationFields
                            name="search_description"
                            label={t('SitusTampilan.beranda.searchDescriptionLabel')}
                            description={t('SitusTampilan.beranda.searchDescriptionHelp', {
                                text: searchDefaults.description,
                            })}
                            multiline
                        />
                    </div>
                </SettingsSection>

                <SaveBar label={t('SitusTampilan.beranda.save')} />
            </SpmbForm>
            {dialog}
        </PageLayout>
    );
}

Beranda.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
