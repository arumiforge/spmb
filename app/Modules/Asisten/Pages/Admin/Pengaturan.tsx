import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, SortableList, StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { FormDialog } from './components/FormDialog';
import { saveOrder } from './components/reorder';
import { RowMenu } from './components/RowMenu';
import { ChoiceForm } from './pengaturan/ChoiceForm';
import { GeneralForm } from './pengaturan/GeneralForm';
import type { ChoiceKind, ChoiceRow, PengaturanProps } from './types';

const kindIcon: Record<ChoiceKind, IconName> = { link: 'link-01', answer: 'message-question', whatsapp: 'whatsapp' };

/**
 * Website → Tanya Asisten (asisten.atur): the widget switch, greeting and picture, then the quick choices,
 * put in order by dragging, added and edited in a dialog, deleted from each choice's menu.
 */
export default function Pengaturan() {
    const props = usePage<PengaturanProps>().props;
    const { choices, custom, full, max, editing, locales, limits, links } = props;
    const t = useT();
    const { confirm, dialog: confirmDialog } = useConfirm();
    const [dialog, setDialog] = useState<ChoiceRow | 'new' | null>(() =>
        editing === 'new' ? (full ? null : 'new') : (choices.find((choice) => choice.id === editing) ?? null),
    );
    const close = () => setDialog(null);

    const reset = async () => {
        const ok = await confirm({
            title: t('Asisten.choicesResetConfirm'),
            confirmLabel: t('Asisten.choicesResetButton'),
            cancelLabel: t('App.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(links.reset, {}, { preserveScroll: true });
        }
    };

    const addButton = (
        <Button type="button" onClick={() => setDialog('new')} disabled={full}>
            <Icon name="add-01" />
            {t('Asisten.choiceAdd')}
        </Button>
    );

    const detail = (choice: ChoiceRow) =>
        choice.kind === 'link' ? (
            <span dir="ltr">{choice.url}</span>
        ) : choice.kind === 'answer' ? (
            choice.preview
        ) : (
            t('Asisten.kindWhatsapp')
        );

    return (
        <div className="flex flex-col gap-4">
            <Notice tone={props.enabled ? 'success' : 'info'}>
                <span className="font-medium">{t(props.enabled ? 'Asisten.stateOn' : 'Asisten.stateOff')}</span>{' '}
                {t(props.aiOn ? 'Asisten.stateAiOn' : 'Asisten.stateAiOff')}{' '}
                {links.ai && (
                    <Link href={links.ai} className="font-medium underline underline-offset-4 hover:no-underline">
                        {t('Asisten.aiSettingsLink')}
                    </Link>
                )}
            </Notice>

            <Card>
                <CardHeader>
                    <CardTitle>
                        <h2>{t('Asisten.generalTitle')}</h2>
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <GeneralForm
                        values={props.values}
                        greetingDefault={props.greetingDefault}
                        picture={props.picture}
                        locales={locales}
                        limits={limits}
                        action={links.action}
                        removePicture={links.removePicture}
                    />
                </CardContent>
            </Card>

            <Card className="gap-0 py-0">
                <div className="flex flex-col gap-3 border-b px-4 py-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 className="font-semibold">{t('Asisten.choicesTitle')}</h2>
                        <p className="text-sm text-muted-foreground">{t('Asisten.choicesIntro')}</p>
                        {choices.length > 1 && (
                            <p className="mt-1 text-sm text-muted-foreground">{t('Asisten.orderHint')}</p>
                        )}
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {custom && (
                            <Button type="button" variant="outline" onClick={() => void reset()}>
                                <Icon name="refresh" />
                                {t('Asisten.choicesResetButton')}
                            </Button>
                        )}
                        {addButton}
                    </div>
                </div>
                {(!custom || full) && (
                    <div className="flex flex-col gap-2 border-b px-4 py-3">
                        {!custom && <Notice tone="info">{t('Asisten.choicesDefaultNote')}</Notice>}
                        {full && <Notice tone="info">{t('Asisten.choicesFull', [max])}</Notice>}
                    </div>
                )}
                {choices.length === 0 ? (
                    <EmptyState
                        icon="bubble-chat"
                        title={t('Asisten.choicesTitle')}
                        description={t('Asisten.choicesEmpty')}
                        action={addButton}
                    />
                ) : (
                    <SortableList
                        items={choices}
                        getId={(choice) => choice.id}
                        getLabel={(choice) => choice.label}
                        onReorder={(ids) => saveOrder(links.order, ids)}
                        label={t('Asisten.choicesTitle')}
                        className="divide-y"
                    >
                        {(choice, controls) => (
                            <div className="flex items-start gap-2 px-3 py-3 sm:px-4">
                                <div className="pt-0.5">{controls.handle}</div>
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium break-words">{choice.label}</p>
                                    <p className="mt-1 flex items-start gap-1.5 text-sm text-muted-foreground">
                                        <Icon name={kindIcon[choice.kind]} className="mt-0.5 size-4 shrink-0" />
                                        <span className="min-w-0 [overflow-wrap:anywhere]">{detail(choice)}</span>
                                    </p>
                                    {!choice.available && (
                                        <div className="mt-2 flex flex-wrap items-center gap-2">
                                            <StatusBadge
                                                group="choice"
                                                status="hidden"
                                                label={t('Asisten.choiceHidden')}
                                                tone="warning"
                                            />
                                            <span className="text-sm text-muted-foreground">
                                                {t(
                                                    choice.kind === 'whatsapp'
                                                        ? 'Asisten.choiceNoWhatsapp'
                                                        : 'Asisten.choiceUnavailable',
                                                )}
                                            </span>
                                        </div>
                                    )}
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    {controls.moveButtons}
                                    <RowMenu
                                        name={choice.label}
                                        onEdit={() => setDialog(choice)}
                                        deleteUrl={choice.links.delete}
                                        deleteTitle={t('Asisten.choiceDeleteConfirm', [choice.label])}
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
                            {t('Asisten.howTitle')}
                        </h2>
                    </CardTitle>
                </CardHeader>
                <CardContent className="flex flex-col gap-4">
                    <ol className="list-decimal space-y-2 ps-5 text-sm">
                        {props.how.map((item) => (
                            <li key={item}>{item}</li>
                        ))}
                    </ol>
                    {!props.hasWhatsapp && <Notice tone="warning">{t('Asisten.noWhatsappNote')}</Notice>}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog !== null}
                onOpenChange={(open) => !open && close()}
                title={dialog === 'new' || dialog === null ? t('Asisten.choiceAddTitle') : t('Asisten.choiceEditTitle')}
                wide
            >
                {dialog !== null && (
                    <ChoiceForm
                        key={dialog === 'new' ? 'new' : dialog.id}
                        values={dialog === 'new' ? null : dialog.values}
                        locales={locales}
                        limits={limits}
                        action={dialog === 'new' ? links.create : dialog.links.update}
                        onDone={close}
                    />
                )}
            </FormDialog>
            {confirmDialog}
        </div>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
