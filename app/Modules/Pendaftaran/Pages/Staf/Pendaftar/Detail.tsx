import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { ConfirmDialog, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { DocumentsPanel } from '@modules/Berkas/Pages/Staf/components/DocumentsPanel';

import { DataView } from './detail/DataView';
import { DocumentsEmpty } from './detail/DocumentsEmpty';
import { DuplicateNote } from './detail/DuplicateNote';
import { EditForm } from './detail/EditForm';
import { HistoryList } from './detail/HistoryList';
import { PlacementDialog } from './detail/PlacementDialog';
import { ReasonDialog } from './detail/ReasonDialog';
import type { DetailProps, RegistrationSummary } from './detail/types';

const TABS = { data: 'data', documents: 'berkas', history: 'riwayat' } as const;

type Tab = keyof typeof TABS;

function isTab(value: string): value is Tab {
    return Object.hasOwn(TABS, value);
}

/** The open tab from `?tab=` (Indonesian words in the address: data, berkas, riwayat). */
function tabFromUrl(url: string): Tab {
    const query = new URLSearchParams(url.split('?')[1]?.split('#')[0] ?? '');
    const found = (Object.keys(TABS) as Tab[]).find((key) => TABS[key] === query.get('tab'));

    return found ?? 'data';
}

function urlWithTab(url: string, tab: Tab): string {
    const [path = '', rest = ''] = url.split('?');
    const query = new URLSearchParams(rest.split('#')[0]);

    if (tab === 'data') {
        query.delete('tab');
    } else {
        query.set('tab', TABS[tab]);
    }

    const search = query.toString();

    return search === '' ? path : `${path}?${search}`;
}

/**
 * Staff view of one registration (D-251): a summary, then "Data" (read-only, labelled by the form), "Berkas" and
 * "Riwayat". Staff who may edit change the data, the class or the wave, cancel, restore or delete, always with a
 * reason that goes into the history. "Jadwal tes" opens the test module's page of the applicant's seat when the
 * server sends that link; the card can be printed, or replaced by a new one after a question. Income and the other
 * interview data never reach this page (D-126).
 */
export default function Detail() {
    const props = usePage<SharedProps & DetailProps>().props;
    const {
        registration,
        sections,
        form,
        values,
        placement,
        history,
        duplicates,
        abilities,
        actions,
        links,
        documents,
    } = props;
    const t = useT();
    const page = usePage();
    const [editing, setEditing] = useState(false);
    const [tab, setTabState] = useState<Tab>(() => tabFromUrl(page.url));
    const setTab = (next: string) => {
        const value = isTab(next) ? next : 'data';
        setTabState(value);
        // Keeps the tab in the address, so a Berkas action (POST, then back) and a reload return to the same tab.
        router.replace({ url: urlWithTab(page.url, value), preserveState: true, preserveScroll: true });
    };
    const name = props.title;
    const editable = abilities.edit && !registration.cancelled;

    return (
        <div className="flex flex-col gap-4" data-testid="registration-detail">
            <Summary registration={registration} />

            {registration.possible_duplicate ? <DuplicateNote duplicates={duplicates} /> : null}

            {registration.cancelled && abilities.edit ? (
                <p className="rounded-lg border bg-muted/50 p-3 text-sm text-muted-foreground" role="status">
                    {t('PendaftaranStafDetail.ui.edit.cancelledNote')}
                </p>
            ) : null}

            {(abilities.edit || abilities.delete || links.testSchedule || links.cardPrint || links.cardRenew) &&
            !editing ? (
                <div className="flex flex-wrap gap-2" data-testid="detail-actions">
                    {editable && form && values ? (
                        <Button
                            type="button"
                            onClick={() => {
                                setTab('data');
                                setEditing(true);
                            }}
                        >
                            <Icon name="edit-02" aria-hidden="true" />
                            {t('PendaftaranStafDetail.ui.actions.edit')}
                        </Button>
                    ) : null}
                    {editable && placement ? (
                        <PlacementDialog
                            placement={placement}
                            action={actions.placement}
                            trigger={
                                <Button type="button" variant="outline">
                                    <Icon name="arrow-data-transfer-horizontal-round" aria-hidden="true" />
                                    {t('PendaftaranStafDetail.ui.actions.placement')}
                                </Button>
                            }
                        />
                    ) : null}
                    {links.testSchedule ? (
                        <Button variant="outline" asChild>
                            <Link href={links.testSchedule} data-testid="detail-test-schedule">
                                <Icon name="calendar-03" aria-hidden="true" />
                                {t('PendaftaranStafDetail.ui.actions.testSchedule')}
                            </Link>
                        </Button>
                    ) : null}
                    {links.cardPrint ? (
                        // A plain link: the answer is a PDF, not a page.
                        <Button variant="outline" asChild>
                            <a href={links.cardPrint} data-testid="detail-card-print">
                                <Icon name="printer" aria-hidden="true" />
                                {t('PendaftaranStafDetail.ui.actions.cardPrint')}
                            </a>
                        </Button>
                    ) : null}
                    {links.cardRenew ? <CardRenew name={name} action={links.cardRenew} /> : null}
                    {abilities.edit && !registration.cancelled ? (
                        <ReasonDialog
                            id="cancel"
                            method="post"
                            action={actions.cancel}
                            destructive
                            title={t('PendaftaranStafDetail.ui.cancel.title', { name })}
                            description={t('PendaftaranStafDetail.ui.cancel.description')}
                            confirmLabel={t('PendaftaranStafDetail.ui.cancel.confirm')}
                            trigger={
                                <Button type="button" variant="outline">
                                    <Icon name="cancel-01" aria-hidden="true" />
                                    {t('PendaftaranStafDetail.ui.actions.cancel')}
                                </Button>
                            }
                        />
                    ) : null}
                    {abilities.edit && registration.cancelled ? (
                        <ReasonDialog
                            id="restore"
                            method="post"
                            action={actions.restore}
                            title={t('PendaftaranStafDetail.ui.restore.title', { name })}
                            description={t('PendaftaranStafDetail.ui.restore.description')}
                            confirmLabel={t('PendaftaranStafDetail.ui.restore.confirm')}
                            trigger={
                                <Button type="button" variant="outline">
                                    <Icon name="restore-bin" aria-hidden="true" />
                                    {t('PendaftaranStafDetail.ui.actions.restore')}
                                </Button>
                            }
                        />
                    ) : null}
                    {abilities.delete ? (
                        <ReasonDialog
                            id="delete"
                            method="delete"
                            action={actions.destroy}
                            destructive
                            title={t('PendaftaranStafDetail.ui.delete.title', { name })}
                            description={t('PendaftaranStafDetail.ui.delete.description')}
                            confirmLabel={t('PendaftaranStafDetail.ui.delete.confirm')}
                            trigger={
                                <Button type="button" variant="ghost" className="text-destructive sm:ms-auto">
                                    <Icon name="delete-02" aria-hidden="true" />
                                    {t('PendaftaranStafDetail.ui.actions.delete')}
                                </Button>
                            }
                        />
                    ) : null}
                </div>
            ) : null}

            <Tabs value={tab} onValueChange={setTab} className="gap-4">
                <TabsList aria-label={t('PendaftaranStafDetail.ui.tabs.label')} className="w-full sm:w-fit">
                    <TabsTrigger value="data">{t('PendaftaranStafDetail.ui.tabs.data')}</TabsTrigger>
                    <TabsTrigger value="documents">{t('PendaftaranStafDetail.ui.tabs.documents')}</TabsTrigger>
                    <TabsTrigger value="history">
                        {t('PendaftaranStafDetail.ui.tabs.history')}
                        {history.length > 0 ? (
                            <span className="text-xs text-muted-foreground tabular-nums">({history.length})</span>
                        ) : null}
                    </TabsTrigger>
                </TabsList>
                <TabsContent value="data">
                    {editing && form && values ? (
                        <EditForm
                            steps={form.steps}
                            values={values}
                            action={actions.update}
                            onDone={() => setEditing(false)}
                        />
                    ) : (
                        <DataView sections={sections} />
                    )}
                </TabsContent>
                <TabsContent value="documents">
                    {documents ? <DocumentsPanel {...documents} /> : <DocumentsEmpty />}
                </TabsContent>
                <TabsContent value="history">
                    <HistoryList rows={history} />
                </TabsContent>
            </Tabs>
        </div>
    );
}

/** Makes a new card after a question, because the old one stops working at once. */
function CardRenew({ name, action }: { name: string; action: string }) {
    const t = useT();

    return (
        <ConfirmDialog
            title={t('PendaftaranStafDetail.ui.cardRenew.title', { name })}
            description={t('PendaftaranStafDetail.ui.cardRenew.description')}
            confirmLabel={t('PendaftaranStafDetail.ui.cardRenew.confirm')}
            onConfirm={() =>
                new Promise<void>((resolve, reject) => {
                    router.post(
                        action,
                        {},
                        { preserveScroll: true, onSuccess: () => resolve(), onError: () => reject(new Error()) },
                    );
                })
            }
            trigger={
                <Button type="button" variant="outline">
                    <Icon name="refresh" aria-hidden="true" />
                    {t('PendaftaranStafDetail.ui.actions.cardRenew')}
                </Button>
            }
        />
    );
}

/** Number, status, wave, class, year, channel and date at a glance. */
function Summary({ registration }: { registration: RegistrationSummary }) {
    const t = useT();
    const items: Array<{ key: string; label: string; value: ReactNode }> = [
        { key: 'number', label: t('PendaftaranStafDetail.ui.summary.number'), value: registration.number },
        {
            key: 'status',
            label: t('PendaftaranStafDetail.ui.summary.status'),
            value: <StatusBadge group="applicant" status={registration.status} label={registration.status_label} />,
        },
        { key: 'wave', label: t('PendaftaranStafDetail.ui.summary.wave'), value: registration.wave },
        { key: 'classType', label: t('PendaftaranStafDetail.ui.summary.classType'), value: registration.class_type },
        {
            key: 'academicYear',
            label: t('PendaftaranStafDetail.ui.summary.academicYear'),
            value: registration.academic_year,
        },
        { key: 'channel', label: t('PendaftaranStafDetail.ui.summary.channel'), value: registration.channel },
        {
            key: 'registeredAt',
            label: t('PendaftaranStafDetail.ui.summary.registeredAt'),
            value: registration.registered_at,
        },
    ];

    return (
        <Card className="py-4" data-testid="detail-summary">
            <CardContent>
                <dl className="grid grid-cols-2 gap-x-6 gap-y-3 md:grid-cols-4 2xl:grid-cols-7">
                    {items.map((item) => (
                        <div key={item.key} className="flex min-w-0 flex-col gap-1">
                            <dt className="text-xs text-muted-foreground">{item.label}</dt>
                            <dd className="text-sm font-medium break-words">{item.value ?? '–'}</dd>
                        </div>
                    ))}
                </dl>
            </CardContent>
        </Card>
    );
}

Detail.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
