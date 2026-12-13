import { Link, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, SortableList, StatusBadge, type StatusTone } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { ProviderForm } from './ai/ProviderForm';
import { SettingsForm } from './ai/SettingsForm';
import { FormDialog } from './components/FormDialog';
import { saveOrder } from './components/reorder';
import { RowMenu } from './components/RowMenu';
import type { AiProps, ProviderRow } from './types';

const number = new Intl.NumberFormat('id-ID');
const stateTone: Record<ProviderRow['state'], StatusTone> = { on: 'success', off: 'neutral', resting: 'warning' };

/**
 * Pengaturan → Koneksi AI (asisten.ai, Super Admin): the AI switch and limits, then the OpenAI-compatible
 * connections in the order they are tried (drag to change it), each with test, on/off, edit and delete.
 * API keys never reach this page; it only knows whether one is saved.
 */
export default function Ai() {
    const { values, limits, providers, editing, usedToday, widgetOn, hasKey, how, newValues, links } =
        usePage<AiProps>().props;
    const t = useT();
    const [dialog, setDialog] = useState<ProviderRow | 'new' | null>(() =>
        editing === 'new' ? 'new' : (providers.find((provider) => provider.id === editing) ?? null),
    );
    const close = () => setDialog(null);

    const stateLabel = (provider: ProviderRow) =>
        provider.state === 'off'
            ? t('Asisten.providerBadgeOff')
            : provider.state === 'resting'
              ? t('Asisten.providerBadgeResting', [provider.restingTo ?? ''])
              : t('Asisten.providerBadgeOn');

    const addButton = (
        <Button type="button" onClick={() => setDialog('new')}>
            <Icon name="add-01" />
            {t('Asisten.providerAdd')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-4">
            {!hasKey && <Notice tone="error">{t('Asisten.noEncryptionKey')}</Notice>}
            {!widgetOn && (
                <Notice tone="info">
                    {t('Asisten.aiWidgetOff')}{' '}
                    <Link href={links.widget} className="font-medium underline underline-offset-4 hover:no-underline">
                        {t('Asisten.adminTitle')}
                    </Link>
                </Notice>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>
                        <h2>{t('Asisten.aiSettingsTitle')}</h2>
                    </CardTitle>
                    <p className="text-sm text-muted-foreground">
                        {t('Asisten.aiUsedToday', [
                            number.format(usedToday),
                            number.format(Number(values.dailySiteLimit) || 0),
                        ])}
                    </p>
                </CardHeader>
                <CardContent>
                    <SettingsForm values={values} limits={limits} action={links.action} />
                </CardContent>
            </Card>

            <Card className="gap-0 py-0">
                <div className="flex flex-col gap-3 border-b px-4 py-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 className="font-semibold">{t('Asisten.providersTitle')}</h2>
                        <p className="text-sm text-muted-foreground">{t('Asisten.providersIntro')}</p>
                        {providers.length > 1 && (
                            <p className="mt-1 text-sm text-muted-foreground">{t('Asisten.providerOrderHint')}</p>
                        )}
                    </div>
                    <div className="shrink-0">{addButton}</div>
                </div>
                {providers.length === 0 ? (
                    <EmptyState
                        icon="connect"
                        title={t('Asisten.providersTitle')}
                        description={t('Asisten.providersEmpty')}
                        action={addButton}
                    />
                ) : (
                    <SortableList
                        items={providers}
                        getId={(provider) => provider.id}
                        getLabel={(provider) => provider.name}
                        onReorder={(ids) => saveOrder(links.order, ids)}
                        label={t('Asisten.providersTitle')}
                        className="divide-y"
                    >
                        {(provider, controls) => (
                            <div className="flex items-start gap-2 px-3 py-3 sm:px-4">
                                <div className="pt-0.5">{controls.handle}</div>
                                <div className="min-w-0 flex-1">
                                    <p className="flex flex-wrap items-center gap-2 font-medium break-words">
                                        {provider.name}
                                        <StatusBadge
                                            group="aiProvider"
                                            status={provider.state}
                                            label={stateLabel(provider)}
                                            tone={stateTone[provider.state]}
                                        />
                                    </p>
                                    <p className="mt-1 text-sm break-all text-muted-foreground">
                                        <span dir="ltr">{provider.baseUrl}</span> ·{' '}
                                        <span dir="ltr">{provider.model}</span>
                                    </p>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {t(provider.keySaved ? 'Asisten.keySaved' : 'Asisten.keyMissing')} ·{' '}
                                        {provider.meta}
                                        {provider.lastUsed && <> · {t('Asisten.lastUsed', [provider.lastUsed])}</>}
                                    </p>
                                    {provider.lastError && (
                                        <p className="mt-1 text-sm text-destructive">{provider.lastError}</p>
                                    )}
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    {controls.moveButtons}
                                    <RowMenu
                                        name={provider.name}
                                        onEdit={() => setDialog(provider)}
                                        actions={[
                                            {
                                                label: t('Asisten.providerTest'),
                                                icon: 'connect',
                                                url: provider.links.test,
                                            },
                                            {
                                                label: t(
                                                    provider.active
                                                        ? 'Asisten.providerTurnOff'
                                                        : 'Asisten.providerTurnOn',
                                                ),
                                                icon: provider.active ? 'view-off' : 'eye',
                                                url: provider.links.toggle,
                                                data: { aktif: provider.active ? '0' : '1' },
                                            },
                                        ]}
                                        deleteUrl={provider.links.delete}
                                        deleteTitle={t('Asisten.providerDeleteConfirm', [provider.name])}
                                    />
                                </div>
                            </div>
                        )}
                    </SortableList>
                )}
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>
                        <h2 className="flex items-center gap-2">
                            <Icon name="security-check" className="size-5 text-primary" />
                            {t('Asisten.aiHowTitle')}
                        </h2>
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <ul className="list-disc space-y-2 ps-5 text-sm">
                        {how.map((item) => (
                            <li key={item}>{item}</li>
                        ))}
                    </ul>
                </CardContent>
            </Card>

            <FormDialog
                open={dialog !== null}
                onOpenChange={(open) => !open && close()}
                title={
                    dialog === 'new' || dialog === null ? t('Asisten.providerAddTitle') : t('Asisten.providerEditTitle')
                }
                wide
            >
                {dialog !== null && (
                    <ProviderForm
                        key={dialog === 'new' ? 'new' : dialog.id}
                        values={dialog === 'new' ? newValues : dialog.values}
                        isNew={dialog === 'new'}
                        keySaved={dialog !== 'new' && dialog.keySaved}
                        action={dialog === 'new' ? links.create : dialog.links.update}
                        onDone={close}
                    />
                )}
            </FormDialog>
        </div>
    );
}

Ai.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
