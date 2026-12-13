import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, SortableList, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { FormDialog } from './components/FormDialog';
import { saveOrder } from './components/reorder';
import { RowMenu } from './components/RowMenu';
import { QuestionForm } from './tanya-jawab/QuestionForm';
import type { QuestionRow, TanyaJawabProps, TopicGroup } from './types';

type Dialog = { kind: 'new'; topic: string; question: string } | { kind: 'edit'; question: QuestionRow } | null;

/**
 * Website → Tanya jawab (situs.kelola): the questions of the public /tanya-jawab page grouped by topic. Topics
 * and the questions inside a topic are put in order by dragging (or the move buttons); add and edit in a
 * dialog; show, hide and delete from each question's menu.
 */
export default function TanyaJawab() {
    const { groups, incomplete, editing, prefill, locales, limits, links } = usePage<TanyaJawabProps>().props;
    const t = useT();
    const [dialog, setDialog] = useState<Dialog>(() => {
        if (editing === 'new') {
            return { kind: 'new', topic: prefill.topic, question: prefill.question };
        }
        const question = groups.flatMap((group) => group.items).find((row) => row.id === editing);
        return question ? { kind: 'edit', question } : null;
    });
    const close = () => setDialog(null);
    const topics = groups.map((group) => group.topic);
    const total = groups.reduce((sum, group) => sum + group.items.length, 0);

    const addButton = (
        <Button type="button" onClick={() => setDialog({ kind: 'new', topic: '', question: '' })}>
            <Icon name="add-01" />
            {t('Situs.qaAdd')}
        </Button>
    );

    const question = (row: QuestionRow, handle: ReactNode, moveButtons: ReactNode) => (
        <div id={`pertanyaan-${row.id}`} className="flex scroll-mt-24 items-start gap-2 px-3 py-3 sm:px-4">
            <div className="pt-0.5">{handle}</div>
            <div className="min-w-0 flex-1">
                <p className="font-medium break-words">{row.question}</p>
                <p className="mt-1 line-clamp-2 text-sm break-words text-muted-foreground">{row.preview}</p>
                <div className="mt-2 flex flex-wrap gap-1.5">
                    <StatusBadge
                        group="published"
                        status={row.published ? 'shown' : 'hidden'}
                        label={row.published ? t('Situs.qaBadgeShown') : t('Situs.qaBadgeHidden')}
                        tone={row.published ? 'success' : 'neutral'}
                    />
                    {row.incomplete && (
                        <StatusBadge
                            group="published"
                            status="incomplete"
                            label={t('Situs.qaBadgeIncomplete')}
                            tone="warning"
                        />
                    )}
                </div>
            </div>
            <div className="flex shrink-0 items-center gap-1">
                {moveButtons}
                <RowMenu
                    name={row.question}
                    onEdit={() => setDialog({ kind: 'edit', question: row })}
                    toggle={
                        row.published || !row.incomplete
                            ? {
                                  label: row.published ? t('Situs.qaHide') : t('Situs.qaShow'),
                                  icon: row.published ? 'view-off' : 'eye',
                                  url: row.links.publish,
                                  data: { tampil: row.published ? '0' : '1' },
                              }
                            : null
                    }
                    deleteUrl={row.links.delete}
                    deleteTitle={t('Situs.qaDeleteConfirm', [row.question])}
                />
            </div>
        </div>
    );

    const topic = (group: TopicGroup, handle: ReactNode, moveButtons: ReactNode) => (
        <Card className="gap-0 overflow-hidden py-0">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-2 border-b bg-muted/40 px-3 py-3 sm:px-4">
                {handle}
                <div className="min-w-0 flex-1">
                    <h2 className="font-semibold break-words">{group.topic}</h2>
                    <p className="text-sm text-muted-foreground">{t('Situs.qaQuestionCount', [group.items.length])}</p>
                </div>
                {moveButtons}
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setDialog({ kind: 'new', topic: group.topic, question: '' })}
                >
                    <Icon name="add-01" />
                    {t('Situs.qaAddToTopic')}
                </Button>
            </div>
            <SortableList
                items={group.items}
                getId={(row) => row.id}
                getLabel={(row) => row.question}
                onReorder={(ids) => saveOrder(links.order, ids)}
                label={t('Situs.qaQuestionsOf', [group.topic])}
                className="divide-y"
            >
                {(row, controls) => question(row, controls.handle, controls.moveButtons)}
            </SortableList>
        </Card>
    );

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    {total > 0 && t('Situs.qaSummary', [total, groups.length])}
                </p>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <a href={links.site} target="_blank" rel="noopener">
                            <Icon name="eye" />
                            {t('Situs.qaViewPage')}
                            <span className="sr-only">{t('Situs.opensNewTab')}</span>
                        </a>
                    </Button>
                    {addButton}
                </div>
            </div>

            {incomplete > 0 && <Notice tone="warning">{t('Situs.qaIncomplete', [incomplete])}</Notice>}

            {groups.length === 0 ? (
                <Card className="py-0">
                    <EmptyState
                        icon="message-question"
                        title={t('Situs.qaAdminEmptyTitle')}
                        description={t('Situs.qaAdminEmptyText')}
                        action={addButton}
                    />
                </Card>
            ) : (
                <>
                    {groups.length > 1 && <p className="text-sm text-muted-foreground">{t('Situs.qaOrderHint')}</p>}
                    <SortableList
                        items={groups}
                        getId={(group) => group.topic}
                        getLabel={(group) => group.topic}
                        onReorder={(ids) => saveOrder(links.topicOrder, ids)}
                        label={t('Situs.qaTopicsList')}
                        className="flex flex-col gap-4"
                        itemClassName="rounded-xl bg-transparent"
                        texts={{
                            moveUp: `${t('Situs.qaTopicMoveUp')}: {label}`,
                            moveDown: `${t('Situs.qaTopicMoveDown')}: {label}`,
                        }}
                    >
                        {(group, controls) => topic(group, controls.handle, controls.moveButtons)}
                    </SortableList>
                </>
            )}

            <FormDialog
                open={dialog !== null}
                onOpenChange={(open) => !open && close()}
                title={dialog?.kind === 'edit' ? t('Situs.qaEditTitle') : t('Situs.qaAddTitle')}
                wide
            >
                {dialog !== null && (
                    <QuestionForm
                        key={dialog.kind === 'edit' ? dialog.question.id : `new-${dialog.topic}`}
                        values={dialog.kind === 'edit' ? dialog.question.values : null}
                        prefill={dialog.kind === 'new' ? dialog : prefill}
                        topics={topics}
                        locales={locales}
                        limits={limits}
                        action={dialog.kind === 'edit' ? dialog.question.links.update : links.create}
                        onDone={close}
                    />
                )}
            </FormDialog>
        </div>
    );
}

TanyaJawab.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
