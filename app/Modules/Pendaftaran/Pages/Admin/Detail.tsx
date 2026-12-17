import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { StatusBadge, useConfirm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { DocumentsPanel } from '@modules/Berkas/Pages/components/DocumentsPanel';
import { MessagesTab } from '@modules/Pesan/Pages/registration/MessagesTab';

import { ChangeActions } from './components/ChangeActions';
import { DataTab } from './detail/DataTab';
import { DuplicateAlert } from './detail/DuplicateAlert';
import { HistoryTab } from './detail/HistoryTab';
import { LaterTab } from './detail/LaterTab';
import { NewPrivateLink } from './detail/PrivateLink';
import { TestTab } from './detail/TestTab';
import type { DetailProps } from './detail/types';
import { WhatsAppCard } from './detail/WhatsAppCard';

/** Tab keys; the address hash (#berkas) opens a tab directly. */
const TAB_SLUGS = {
    data: 'data',
    documents: 'berkas',
    test: 'tes',
    history: 'riwayat',
    messages: 'pesan',
    result: 'hasil',
    reregistration: 'daftar-ulang',
    payment: 'pembayaran',
    equipment: 'perlengkapan',
} as const;

type TabKey = keyof typeof TAB_SLUGS;

function initialTab(available: TabKey[]): TabKey {
    if (typeof window === 'undefined') return 'data';
    const slug = window.location.hash.replace('#', '');
    const found = available.find((key) => TAB_SLUGS[key] === slug);

    return found ?? 'data';
}

/**
 * Registration detail for staff: header with class, wave and area badges, the actions the user may take,
 * possible duplicates, a new private link (shown once), WhatsApp buttons and tabs for data, documents, test,
 * history, WhatsApp messages (Pesan module) and the parts later stages fill in.
 */
export default function Detail() {
    const props = usePage<DetailProps>().props;
    const {
        registration,
        areas,
        sections,
        statements,
        documents,
        test,
        history,
        messages,
        later,
        changes,
        duplicates,
        privateLink,
        whatsapp,
        links,
    } = props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const tabs: TabKey[] = [
        'data',
        ...(documents !== null ? (['documents'] as const) : []),
        ...(test !== null ? (['test'] as const) : []),
        'history',
        ...(messages ? (['messages'] as const) : []),
        ...later.map((area) => area.key),
    ];
    const [tab, setTab] = useState<TabKey>(() => initialTab(tabs));

    const changeTab = (value: string) => {
        const key = value as TabKey;
        setTab(key);
        window.history.replaceState(window.history.state, '', `#${TAB_SLUGS[key]}`);
    };

    const renewLink = async () => {
        if (!links.privateLink) return;
        const ok = await confirm({
            title: t('Pendaftar.privateLink.renewTitle'),
            description: t('Pendaftar.privateLink.renewText'),
            confirmLabel: t('Pendaftar.privateLink.renewConfirm'),
            cancelLabel: t('Pendaftar.duplicates.cancel'),
        });
        if (ok) {
            router.post(links.privateLink, {}, { preserveScroll: true });
        }
    };

    return (
        <div className="flex flex-col gap-6">
            {privateLink && <NewPrivateLink url={privateLink.url} whatsapp={privateLink.whatsapp} />}
            {registration.possibleDuplicate && (
                <DuplicateAlert matches={duplicates} reviewUrl={links.reviewDuplicate} />
            )}

            <Card>
                <CardContent className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="flex flex-col gap-3">
                        <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
                            <span className="font-mono text-base font-semibold text-foreground">
                                {registration.number}
                            </span>
                            <span aria-hidden="true">·</span>
                            <span>{registration.className}</span>
                            <span aria-hidden="true">·</span>
                            <span>{registration.waveName}</span>
                            <span aria-hidden="true">·</span>
                            <span>{registration.academicYear}</span>
                            {registration.possibleDuplicate && (
                                <Badge
                                    variant="outline"
                                    className="border-amber-300 text-amber-800 dark:text-amber-200"
                                >
                                    {t('Pendaftar.duplicateBadge')}
                                </Badge>
                            )}
                        </p>
                        <ul className="flex flex-wrap gap-x-5 gap-y-2" aria-label={t('Pendaftar.areasLabel')}>
                            {areas.map((area) => (
                                <li key={area.key} className="flex items-center gap-2 text-sm">
                                    <span className="text-muted-foreground">{area.label}</span>
                                    <StatusBadge group={area.group} status={area.status} />
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 lg:justify-end">
                        <ChangeActions changes={changes} name={registration.name} />
                        {links.card && (
                            <Button variant="outline" asChild>
                                <a href={links.card} target="_blank" rel="noopener noreferrer">
                                    <Icon name="printer" />
                                    {t('Pendaftar.printCard')}
                                </a>
                            </Button>
                        )}
                        {links.privateLink && (
                            <Button type="button" variant="outline" onClick={renewLink}>
                                <Icon name="link-01" />
                                {t('Pendaftar.privateLink.renew')}
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>

            <WhatsAppCard whatsapp={whatsapp} />

            <Tabs value={tab} onValueChange={changeTab} className="gap-4">
                <div className="-mx-1 overflow-x-auto px-1 pb-1">
                    <TabsList>
                        {tabs.map((key) => (
                            <TabsTrigger key={key} value={key} className="px-3">
                                {key === 'messages' ? t('Pesan.tab') : t(`Pendaftar.tabs.${key}`)}
                            </TabsTrigger>
                        ))}
                    </TabsList>
                </div>
                <TabsContent value="data">
                    <DataTab sections={sections} statements={statements} />
                </TabsContent>
                {documents !== null && (
                    <TabsContent value="documents">
                        <DocumentsPanel
                            documents={documents}
                            registration={{ number: registration.number, name: registration.name }}
                        />
                    </TabsContent>
                )}
                {test !== null && (
                    <TabsContent value="test">
                        <TestTab test={test} />
                    </TabsContent>
                )}
                <TabsContent value="history">
                    <HistoryTab history={history} />
                </TabsContent>
                {messages && (
                    <TabsContent value="messages">
                        <MessagesTab messages={messages} />
                    </TabsContent>
                )}
                {later.map((area) => (
                    <TabsContent key={area.key} value={area.key}>
                        <LaterTab area={area} />
                    </TabsContent>
                ))}
            </Tabs>
            {dialog}
        </div>
    );
}

Detail.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
