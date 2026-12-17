import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { CORE_TABS, initialTab } from './workspace/logic';
import { OriginalsTab } from './workspace/OriginalsTab';
import { WORKSPACE_TABS } from './workspace/registry';
import { SummaryTab } from './workspace/SummaryTab';
import type { WorkspacePageProps } from './workspace/types';

/**
 * Re-registration workspace of one registration (/admin/daftar-ulang/<id>, daftar-ulang.proses): the header with
 * class, wave, year, accepted class and one badge per area; tabs Ringkasan, Berkas Asli and the extension tabs the
 * server sends (interview, payment, equipment) through Pages/workspace/registry.tsx. The address hash (#berkas-asli,
 * #wawancara) opens a tab. A child who may not re-register gets the reason and no actions.
 */
export default function Workspace() {
    const props = usePage<WorkspacePageProps>().props;
    const { registration, eligible, notice, statuses, originals, tabs, links, errors } = props;
    const t = useT();
    const [busy, setBusy] = useState(false);

    const available = eligible ? [CORE_TABS.summary, CORE_TABS.documents, ...tabs.map((tab) => tab.key)] : [];
    const [tab, setTab] = useState(() =>
        initialTab(available, typeof window === 'undefined' ? '' : window.location.hash),
    );

    const changeTab = (value: string) => {
        setTab(value);
        window.history.replaceState(window.history.state, '', `#${value}`);
    };

    // Actions redirect back without the hash (the server never sees it): put the open tab back in the address,
    // so a refresh after saving reopens the same tab.
    const tabRef = useRef(tab);
    useEffect(() => {
        tabRef.current = tab;
    }, [tab]);
    useEffect(
        () =>
            router.on('navigate', () => {
                if (window.location.hash === '' && tabRef.current !== CORE_TABS.summary) {
                    window.history.replaceState(window.history.state, '', `#${tabRef.current}`);
                }
            }),
        [],
    );

    const post = (url: string, data: Record<string, string>, onSuccess?: () => void) => {
        setBusy(true);
        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onSuccess?.(),
            onFinish: () => setBusy(false),
        });
    };

    const shared = { registration, errors: errors ?? {}, busy, post };
    const tabRegistration = {
        id: registration.id,
        number: registration.number,
        name: registration.name,
        className: registration.className,
        waveName: registration.waveName,
    };

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <Card>
                <CardContent className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="flex min-w-0 flex-col gap-3">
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
                        </p>
                        {registration.placedClass && (
                            <p className="text-sm" data-testid="placed-class">
                                <span className="text-muted-foreground">{t('DaftarUlang.workspace.placedClass')}</span>{' '}
                                <span className="font-medium">{registration.placedClass}</span>
                            </p>
                        )}
                        <ul className="flex flex-wrap gap-x-5 gap-y-2" aria-label={t('DaftarUlang.workspace.statuses')}>
                            {statuses.map((area) => (
                                <li key={area.group} className="flex items-center gap-2 text-sm">
                                    <span className="text-muted-foreground">{area.label}</span>
                                    <StatusBadge group={area.group} status={area.status} />
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 lg:justify-end">
                        <Button asChild variant="outline">
                            <a href={links.lookup}>
                                <Icon name="search" />
                                {t('DaftarUlang.workspace.findOther')}
                            </a>
                        </Button>
                        {links.detail && (
                            <Button asChild variant="outline">
                                <a href={links.detail}>
                                    <Icon name="user-circle" />
                                    {t('DaftarUlang.workspace.detail')}
                                </a>
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>

            {!eligible ? (
                <Notice tone="warning">
                    <span className="font-medium">{t('DaftarUlang.workspace.notEligible')}</span>{' '}
                    <span data-testid="not-eligible">{notice}</span>
                </Notice>
            ) : (
                <Tabs value={tab} onValueChange={changeTab} className="gap-4">
                    <div className="-mx-1 overflow-x-auto px-1 pb-1">
                        <TabsList>
                            <TabsTrigger value={CORE_TABS.summary} className="px-3">
                                {t('DaftarUlang.tabs.summary')}
                            </TabsTrigger>
                            <TabsTrigger value={CORE_TABS.documents} className="px-3">
                                {t('DaftarUlang.tabs.documents')}
                            </TabsTrigger>
                            {tabs.map((extra) => (
                                <TabsTrigger key={extra.key} value={extra.key} className="px-3">
                                    {extra.label}
                                </TabsTrigger>
                            ))}
                        </TabsList>
                    </div>
                    <TabsContent value={CORE_TABS.summary}>
                        <SummaryTab
                            {...shared}
                            reregistration={props.reregistration}
                            blockers={props.blockers}
                            links={links}
                            access={props.access}
                            limits={props.limits}
                        />
                    </TabsContent>
                    <TabsContent value={CORE_TABS.documents}>
                        <OriginalsTab
                            rows={originals}
                            base={links.originals}
                            limits={props.limits}
                            errors={errors ?? {}}
                            busy={busy}
                            post={post}
                        />
                    </TabsContent>
                    {tabs.map((extra) => {
                        const Component = WORKSPACE_TABS[extra.component];

                        return (
                            <TabsContent key={extra.key} value={extra.key}>
                                {Component ? (
                                    <Component tab={extra} registration={tabRegistration} />
                                ) : (
                                    <Notice tone="info">{t('DaftarUlang.workspace.unknownTab')}</Notice>
                                )}
                            </TabsContent>
                        );
                    })}
                </Tabs>
            )}
        </div>
    );
}

Workspace.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
