import { usePage } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import { useFormContext, useWatch } from 'react-hook-form';
import { z } from 'zod';

import {
    CheckboxGroupField,
    EmptyState,
    InputField,
    PageLayout,
    SelectField,
    SpmbForm,
    useSpmbForm,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { footer } from '@/routes/situs-admin';
import type { SharedProps } from '@/types';
import { hasErrors, SaveBar, SettingsSection, TranslationFields } from '@modules/Pengaturan/components';

import { addressOf, OTHER_ADDRESS, targetOf, toFooterLink, type FooterLinkForm } from './components/links';
import { ListError } from './components/ListError';
import { PublicPageBar } from './components/PublicPageBar';
import { newUid, withUids } from './components/rows';
import { RowsField } from './components/RowsField';
import type { FooterProps, SitePage } from './components/tampilan';

const schema = z.looseObject({});

/**
 * "Menu dan kaki halaman" (`situs.kelola`, D-254, D-264): the pages in the public menu, the links at the bottom of
 * every page and the closing text.
 */
export default function Footer() {
    const { values, pages, linkMax, publicUrl } = usePage<SharedProps & FooterProps>().props;
    const t = useT();
    const [defaultValues] = useState(() => ({
        ...values,
        links: withUids(values.links.map((link) => ({ ...link, target: targetOf(link.url, pages) }))),
    }));
    const [openRows, setOpenRows] = useState<ReadonlySet<string>>(new Set());
    const form = useSpmbForm({ schema, defaultValues });
    const { watch, clearErrors } = form;
    const errors = form.formState.errors as Record<string, unknown>;
    const links = (useWatch({ control: form.control, name: 'links' }) ?? []) as FooterLinkForm[];

    // The message about an address goes away as soon as another page is chosen.
    useEffect(() => {
        const subscription = watch((_, { name }) => {
            if (name?.endsWith('.target')) {
                clearErrors(name.replace(/target$/, 'url'));
            }
        });

        return () => subscription.unsubscribe();
    }, [watch, clearErrors]);

    const add = () => {
        const uid = newUid();
        const link: FooterLinkForm = {
            uid,
            label: '',
            label_en: '',
            label_ar: '',
            url: '',
            active: true,
            target: OTHER_ADDRESS,
        };
        setOpenRows((before) => new Set(before).add(uid));
        form.setValue('links', [...links, link], { shouldDirty: true, shouldValidate: false });
    };

    const addButton = (
        <Button type="button" variant="outline" onClick={add}>
            <Icon name="add-01" aria-hidden />
            {t('SitusTampilan.footer.add')}
        </Button>
    );

    return (
        <PageLayout
            sections={[
                {
                    id: 'menu-website',
                    label: t('SitusTampilan.footer.menuTitle'),
                    error: hasErrors(errors, ['menu']),
                },
                {
                    id: 'tautan-kaki',
                    label: t('SitusTampilan.footer.linksTitle'),
                    error: hasErrors(errors, ['links']),
                },
                {
                    id: 'tulisan-penutup',
                    label: t('SitusTampilan.footer.textTitle'),
                    error: hasErrors(errors, ['text']),
                },
            ]}
        >
            <SpmbForm
                form={form}
                action={footer.url()}
                method="put"
                transform={(data) => ({ ...data, links: (data.links as FooterLinkForm[]).map(toFooterLink) })}
                className="flex flex-col gap-6"
            >
                <PublicPageBar href={publicUrl} label={t('SitusAdmin.openSite')}>
                    {t('SitusTampilan.footer.openHelp')}
                </PublicPageBar>

                <SettingsSection
                    id="menu-website"
                    title={t('SitusTampilan.footer.menuTitle')}
                    icon="menu-01"
                    fields={['menu']}
                >
                    <div className="grid gap-4">
                        <CheckboxGroupField
                            name="menu"
                            label={t('SitusTampilan.footer.menuLabel')}
                            description={t('SitusTampilan.footer.menuHelp')}
                            options={pages.map((page) => ({
                                value: page.key,
                                label: page.open ? (
                                    page.label
                                ) : (
                                    <span className="inline-flex flex-wrap items-center gap-2">
                                        {page.label}
                                        <Badge variant="outline">{t('SitusTampilan.footer.pageClosed')}</Badge>
                                    </span>
                                ),
                            }))}
                        />
                        {pages.some((page) => !page.open) && (
                            <p className="rounded-lg border bg-muted/50 p-3 text-sm">
                                {t('SitusTampilan.footer.pageClosedHelp')}
                            </p>
                        )}
                    </div>
                </SettingsSection>

                <SettingsSection
                    id="tautan-kaki"
                    title={t('SitusTampilan.footer.linksTitle')}
                    icon="link-01"
                    fields={['links']}
                >
                    {links.length === 0 ? (
                        <EmptyState
                            icon="link-01"
                            title={t('SitusTampilan.footer.linksEmpty')}
                            description={t('SitusTampilan.footer.linksEmptyBody')}
                            action={addButton}
                            compact
                        />
                    ) : (
                        <div className="grid gap-4">
                            <p className="text-sm text-muted-foreground">{t('SitusTampilan.footer.linksIntro')}</p>
                            <ListError name="links" />
                            {links.every((link) => !link.active) && (
                                <p className="rounded-lg border bg-muted/50 p-3 text-sm">
                                    {t('SitusTampilan.footer.linksAllHidden')}
                                </p>
                            )}
                            <RowsField<FooterLinkForm>
                                name="links"
                                shownField="active"
                                label={t('SitusTampilan.footer.linksLabel')}
                                rowLabel={(link) => link.label.trim() || t('SitusTampilan.footer.newLink')}
                                rowNote={(link) => <LinkNote link={link} pages={pages} />}
                                canDelete={() => true}
                                openRows={openRows}
                            >
                                {(link, path) => <LinkFields link={link} path={path} pages={pages} />}
                            </RowsField>
                            {links.length >= linkMax ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('SitusTampilan.footer.linksFull', { max: linkMax })}
                                </p>
                            ) : (
                                <div>{addButton}</div>
                            )}
                        </div>
                    )}
                </SettingsSection>

                <SettingsSection
                    id="tulisan-penutup"
                    title={t('SitusTampilan.footer.textTitle')}
                    icon="edit-02"
                    fields={['text']}
                >
                    <TranslationFields
                        name="text"
                        label={t('SitusTampilan.footer.textLabel')}
                        description={t('SitusTampilan.footer.textHelp')}
                    />
                </SettingsSection>

                <SaveBar label={t('SitusTampilan.footer.save')} />
            </SpmbForm>
        </PageLayout>
    );
}

/** Where a link goes, and that visitors cannot open that page yet. */
function LinkNote({ link, pages }: { link: FooterLinkForm; pages: SitePage[] }) {
    const t = useT();
    const page = pages.find((other) => other.path === addressOf(link));

    return (
        <>
            {page?.label ?? link.url}
            {page && !page.open && <span className="block">{t('SitusTampilan.footer.linkClosed')}</span>}
        </>
    );
}

function LinkFields({ link, path, pages }: { link: FooterLinkForm; path: string; pages: SitePage[] }) {
    const t = useT();
    const { getFieldState, formState } = useFormContext();
    const typed = link.target === OTHER_ADDRESS;
    const addressError = getFieldState(`${path}.url`, formState).error?.message;

    return (
        <>
            <InputField
                name={`${path}.label`}
                label={t('SitusTampilan.footer.label')}
                description={t('SitusTampilan.footer.labelHelp')}
                required
            />
            <div className="grid items-start gap-6 lg:grid-cols-2">
                <InputField name={`${path}.label_en`} label={t('SitusTampilan.footer.label_en')} />
                <InputField
                    name={`${path}.label_ar`}
                    label={t('SitusTampilan.footer.label_ar')}
                    className="[&_input]:[direction:rtl]"
                />
            </div>
            <div className="grid items-start gap-6 lg:grid-cols-2">
                <div className="grid gap-2">
                    <SelectField
                        name={`${path}.target`}
                        label={t('SitusTampilan.footer.target')}
                        options={[
                            ...pages.map((page) => ({ value: page.path, label: page.label })),
                            { value: OTHER_ADDRESS, label: t('SitusTampilan.footer.targetOther') },
                        ]}
                    />
                    {!typed && addressError && (
                        <p role="alert" className="text-sm text-destructive">
                            {addressError}
                        </p>
                    )}
                </div>
                {typed && (
                    <InputField
                        name={`${path}.url`}
                        label={t('SitusTampilan.footer.url')}
                        description={t('SitusTampilan.footer.urlHelp')}
                        inputMode="url"
                        required
                    />
                )}
            </div>
        </>
    );
}

Footer.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
