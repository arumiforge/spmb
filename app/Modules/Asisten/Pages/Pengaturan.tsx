import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { gambar, pengaturan, pertanyaan } from '@/routes/asisten';
import { hapus } from '@/routes/asisten/gambar';
import type { SharedProps } from '@/types';
import { fieldOf, ImageField, SaveBar, SettingField, TranslationFields } from '@modules/Pengaturan/components';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';

import type { AsistenSettingsProps } from './components/admin-types';
import { AiStatus } from './components/AiStatus';
import { ChoiceList } from './components/ChoiceList';

/** Rules live in AsistenController and SettingCaster on the server; their messages land on the same fields. */
const schema = z.looseObject({});

/** As AsistenController::GREETING_MAX. */
const GREETING_MAX = 300;

/** Tanya Asisten for staff (`asisten.atur`, D-110): the widget, its greeting and picture, AI answers, quick choices. */
export default function Pengaturan() {
    const { picture, choices, builtIn, maxChoices, pages } = usePage<SharedProps & AsistenSettingsProps>().props;
    const t = useT();

    return (
        <PageLayout
            sections={[
                { id: 'tampil', label: t('AsistenAdmin.widget.title') },
                { id: 'sapaan', label: t('AsistenAdmin.greeting.title') },
                { id: 'jawaban-ai', label: t('AsistenAdmin.ai.title') },
                { id: 'penyimpanan', label: t('AsistenAdmin.log.settingsTitle') },
                { id: 'pilihan-cepat', label: t('AsistenAdmin.choices.title') },
                { id: 'gambar', label: t('AsistenAdmin.picture.title') },
            ]}
        >
            <div className="flex min-w-0 flex-col gap-6">
                <div>
                    <Button asChild variant="outline">
                        <Link href={pertanyaan.url()}>
                            <Icon name="message-question" aria-hidden />
                            {t('AsistenAdmin.openLog')}
                        </Link>
                    </Button>
                </div>
                <SettingsForm />
                <ChoiceList choices={choices} builtIn={builtIn} maxChoices={maxChoices} pages={pages} />
                <ListCard id="gambar" icon="image-01" title={<h2>{t('AsistenAdmin.picture.title')}</h2>}>
                    <ImageField
                        label={t('AsistenAdmin.picture.label')}
                        description={t('AsistenAdmin.picture.help')}
                        url={picture.url}
                        uploadUrl={gambar.url()}
                        removeUrl={hapus.url()}
                        maxKb={picture.maxKb}
                        shape="square"
                    />
                </ListCard>
            </div>
        </PageLayout>
    );
}

function SettingsForm() {
    const { abilities, fields, values, builtInGreeting, ai } = usePage<SharedProps & AsistenSettingsProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const field = (name: string) => fieldOf(fields, name);

    return (
        <SpmbForm
            form={form}
            action={pengaturan.url()}
            method="put"
            visitOptions={{ preserveScroll: true }}
            className="flex flex-col gap-6"
        >
            <ListCard
                id="tampil"
                icon="view"
                title={<h2>{t('AsistenAdmin.widget.title')}</h2>}
                intro={values.widget_enabled === false ? t('AsistenAdmin.widget.off') : undefined}
            >
                <SettingField
                    field={field('widget_enabled')}
                    label={t('AsistenAdmin.widget.enabled')}
                    description={t('AsistenAdmin.widget.enabledHelp')}
                />
            </ListCard>
            <ListCard id="sapaan" icon="message-multiple-01" title={<h2>{t('AsistenAdmin.greeting.title')}</h2>}>
                <TranslationFields
                    name="greeting"
                    label={t('AsistenAdmin.greeting.label')}
                    description={t('AsistenAdmin.greeting.help', [GREETING_MAX, builtInGreeting])}
                    multiline
                />
            </ListCard>
            <ListCard
                id="jawaban-ai"
                icon="sparkles"
                title={<h2>{t('AsistenAdmin.ai.title')}</h2>}
                intro={t('AsistenAdmin.ai.explain')}
            >
                <div className="flex flex-col gap-5">
                    {ai && <AiStatus ai={ai} enabled={values.ai_enabled === true} />}
                    {abilities.ai && (
                        <SettingField
                            field={field('ai_enabled')}
                            label={t('AsistenAdmin.ai.enabled')}
                            description={t('AsistenAdmin.ai.enabledHelp')}
                        />
                    )}
                    <SettingField
                        field={field('visitor_daily_limit')}
                        label={t('AsistenAdmin.ai.visitorLimit')}
                        description={t('AsistenAdmin.ai.visitorLimitHelp')}
                        required
                        className="max-w-md"
                    />
                </div>
            </ListCard>
            <ListCard id="penyimpanan" icon="calendar-03" title={<h2>{t('AsistenAdmin.log.settingsTitle')}</h2>}>
                <SettingField
                    field={field('retention_days')}
                    label={t('AsistenAdmin.log.retention')}
                    description={t('AsistenAdmin.log.retentionHelp')}
                    required
                    className="max-w-md"
                />
            </ListCard>
            <SaveBar label={t('AsistenAdmin.save')} />
        </SpmbForm>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
