import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import {
    EmptyState,
    PageLayout,
    SelectField,
    SortableList,
    SpmbForm,
    SwitchField,
    useSpmbForm,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { tanyaJawab } from '@/routes/situs-admin';
import * as routes from '@/routes/situs-admin/tanya-jawab';
import type { SharedProps } from '@/types';
import { TranslationFields } from '@modules/Pengaturan/components';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';
import { RowActions, type RowAction } from '@modules/Pengaturan/Pages/Pendaftaran/RowActions';
import { translated } from '@modules/Pengaturan/Pages/Pendaftaran/types';

import { FormDialog } from './components/FormDialog';
import { OpenSiteButton } from './components/OpenSiteButton';
import { SiteSettingsCard } from './components/SiteSettingsCard';
import { groupByTopic, moveTopic, reorderTopic, type Topic } from './components/topics';
import type { SiteQnaItemData, TanyaJawabProps } from './components/types';
import { useFormDialog } from './components/useFormDialog';

const QUESTION_FORM = 'pertanyaan-form';
const TOPIC_FORM = 'topik-form';
/** Select value for "write a new topic"; a topic itself never starts with this sign. */
const NEW_TOPIC = '+baru';

/** Rules live in SaveQnaItem / RenameQnaTopic on the server; their messages land on the same fields. */
const schema = z.looseObject({});

type Editing =
    { kind: 'question'; row: SiteQnaItemData | null; topic: string | null } | { kind: 'topic'; topic: Topic } | null;

const saveOrder = (ids: number[]) =>
    router.put(routes.reorder.url(), { ids }, { preserveScroll: true, preserveState: true });

/**
 * "Tanya jawab" (`situs.kelola`, D-104, D-264): the questions of the public page per topic. Questions are ordered
 * within their topic, topics as a whole; both with buttons, questions also by dragging.
 */
export default function TanyaJawab() {
    const { items, adding, settings, publicUrl } = usePage<SharedProps & TanyaJawabProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<Editing>(adding ? { kind: 'question', row: null, topic: null } : null);
    const topics = groupByTopic(items);

    const close = () => {
        setEditing(null);
        if (adding) {
            router.visit(tanyaJawab.url(), { replace: true, preserveState: true, preserveScroll: true });
        }
    };

    const add = (topic: string | null, label: string, variant: 'default' | 'outline' = 'default') => (
        <Button
            type="button"
            variant={variant}
            size={topic === null ? 'default' : 'sm'}
            onClick={() => setEditing({ kind: 'question', row: null, topic })}
        >
            <Icon name="add-01" aria-hidden />
            {label}
        </Button>
    );

    const actions = (row: SiteQnaItemData): RowAction[] => [
        {
            key: 'edit',
            label: t('PengaturanPendaftaran.common.edit'),
            icon: 'edit-02',
            onSelect: () => setEditing({ kind: 'question', row, topic: row.topic }),
        },
        {
            key: 'published',
            label: t(row.isPublished ? 'SitusAdmin.hide' : 'SitusAdmin.show'),
            icon: row.isPublished ? 'view-off' : 'view',
            visit: { method: 'put', url: routes.published.url(row.id), data: { active: !row.isPublished } },
        },
        {
            key: 'delete',
            label: t('PengaturanPendaftaran.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('SitusAdmin.qna.deleteTitle', { name: row.question }),
                description: t('SitusAdmin.qna.deleteBody'),
                destructive: true,
            },
            visit: { method: 'delete', url: routes.destroy.url(row.id) },
        },
    ];

    return (
        <PageLayout>
            <div className="flex flex-col gap-6">
                <SiteSettingsCard
                    id="tampilan-halaman"
                    title={t('SitusAdmin.qna.settingsTitle')}
                    settings={settings}
                    action={routes.settings.url()}
                    texts={{
                        enabled: {
                            label: t('SitusAdmin.qna.enabled'),
                            description: t('SitusAdmin.qna.enabledHelp'),
                        },
                    }}
                />

                <ListCard
                    id="daftar-pertanyaan"
                    title={t('SitusAdmin.qna.listTitle')}
                    intro={items.length > 0 ? t('SitusAdmin.qna.listIntro') : undefined}
                    icon="message-question"
                    action={
                        items.length > 0 && (
                            <>
                                {settings.values.enabled === true && (
                                    <OpenSiteButton href={publicUrl} label={t('SitusAdmin.openPage')} />
                                )}
                                {add(null, t('SitusAdmin.qna.add'))}
                            </>
                        )
                    }
                >
                    {items.length === 0 ? (
                        <EmptyState
                            icon="message-question"
                            title={t('SitusAdmin.qna.emptyTitle')}
                            description={t('SitusAdmin.qna.emptyBody')}
                            action={add(null, t('SitusAdmin.qna.add'))}
                            compact
                        />
                    ) : (
                        <div className="flex flex-col gap-8">
                            {settings.values.enabled !== true && (
                                <p className="rounded-lg border bg-muted/50 p-3 text-sm">{t('SitusAdmin.qna.off')}</p>
                            )}
                            {topics.map((topic, index) => (
                                <section key={topic.name} aria-label={topic.name} className="grid gap-3">
                                    <div className="flex items-center gap-1">
                                        <h3 className="me-auto min-w-0 font-semibold break-words">{topic.name}</h3>
                                        {topics.length > 1 && (
                                            <>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    disabled={index === 0}
                                                    aria-label={t('SitusAdmin.qna.topicUp', { topic: topic.name })}
                                                    onClick={() => saveOrder(moveTopic(topics, index, -1))}
                                                >
                                                    <Icon name="arrow-up-01-round" aria-hidden />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    disabled={index === topics.length - 1}
                                                    aria-label={t('SitusAdmin.qna.topicDown', { topic: topic.name })}
                                                    onClick={() => saveOrder(moveTopic(topics, index, 1))}
                                                >
                                                    <Icon name="arrow-down-01-round" aria-hidden />
                                                </Button>
                                            </>
                                        )}
                                        <RowActions
                                            name={topic.name}
                                            actions={[
                                                {
                                                    key: 'topic',
                                                    label: t('SitusAdmin.qna.topicEdit'),
                                                    icon: 'edit-02',
                                                    onSelect: () => setEditing({ kind: 'topic', topic }),
                                                },
                                            ]}
                                        />
                                    </div>
                                    <SortableList
                                        items={topic.items}
                                        getId={(row) => row.id}
                                        getLabel={(row) => row.question}
                                        label={t('SitusAdmin.qna.listLabel', { topic: topic.name })}
                                        onReorder={(ids) =>
                                            saveOrder(reorderTopic(topics, topic.name, ids.map(Number)))
                                        }
                                        className="divide-y rounded-lg border"
                                        itemClassName="bg-card first:rounded-t-lg last:rounded-b-lg"
                                    >
                                        {(row, { handle, moveButtons }) => (
                                            <div className="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:gap-3">
                                                <div className="hidden sm:block">{handle}</div>
                                                <div className="grid min-w-0 flex-1 gap-1">
                                                    <span className="font-medium break-words">{row.question}</span>
                                                    <span className="line-clamp-2 text-sm break-words text-muted-foreground">
                                                        {row.answer}
                                                    </span>
                                                </div>
                                                <div className="flex shrink-0 items-center gap-1">
                                                    <Badge
                                                        variant={row.isPublished ? 'secondary' : 'outline'}
                                                        className="me-auto sm:me-2"
                                                    >
                                                        {t(
                                                            row.isPublished
                                                                ? 'SitusAdmin.qna.badgeShown'
                                                                : 'SitusAdmin.qna.badgeHidden',
                                                        )}
                                                    </Badge>
                                                    {moveButtons}
                                                    <RowActions name={row.question} actions={actions(row)} />
                                                </div>
                                            </div>
                                        )}
                                    </SortableList>
                                    <div>{add(topic.name, t('SitusAdmin.qna.addToTopic'), 'outline')}</div>
                                </section>
                            ))}
                        </div>
                    )}
                </ListCard>
            </div>

            {editing?.kind === 'question' && (
                <QuestionForm
                    key={editing.row?.id ?? 'baru'}
                    row={editing.row}
                    topic={editing.topic}
                    topics={topics.map((topic) => topic.name)}
                    onClose={close}
                />
            )}
            {editing?.kind === 'topic' && <TopicForm topic={editing.topic} onClose={() => setEditing(null)} />}
        </PageLayout>
    );
}

function QuestionForm({
    row,
    topic,
    topics,
    onClose,
}: {
    row: SiteQnaItemData | null;
    topic: string | null;
    topics: string[];
    onClose: () => void;
}) {
    const t = useT();
    const dialog = useFormDialog(onClose);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            topic_choice: topic ?? topics[0] ?? NEW_TOPIC,
            topic: translated(''),
            question: translated(row?.question, row?.questionEn, row?.questionAr),
            answer: translated(row?.answer, row?.answerEn, row?.answerAr),
            is_published: row?.isPublished ?? true,
        },
    });
    const isNew = form.watch('topic_choice') === NEW_TOPIC;

    return (
        <FormDialog
            {...dialog}
            title={t(row ? 'SitusAdmin.qna.edit' : 'SitusAdmin.qna.add')}
            description={t('SitusAdmin.qna.formIntro')}
            formId={QUESTION_FORM}
            saveLabel={t('SitusAdmin.qna.save')}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={QUESTION_FORM}
                form={form}
                action={row ? routes.update.url(row.id) : routes.store.url()}
                method={row ? 'put' : 'post'}
                transform={({ topic_choice, ...values }) => ({
                    ...values,
                    topic: topic_choice === NEW_TOPIC ? values.topic : { id: topic_choice, en: '', ar: '' },
                })}
                visitOptions={{ preserveScroll: true, preserveState: true }}
                onSuccess={() => dialog.onOpenChange(false)}
                className="flex flex-col gap-5"
            >
                {topics.length > 0 && (
                    <SelectField
                        name="topic_choice"
                        label={t('SitusAdmin.qna.topicChoice')}
                        description={t('SitusAdmin.qna.topicHelp')}
                        options={[
                            ...topics.map((name) => ({ value: name, label: name })),
                            { value: NEW_TOPIC, label: t('SitusAdmin.qna.topicNew') },
                        ]}
                        required
                    />
                )}
                {isNew && (
                    <TranslationFields
                        name="topic"
                        label={t('SitusAdmin.qna.topicName')}
                        description={topics.length === 0 ? t('SitusAdmin.qna.topicHelp') : undefined}
                        required
                    />
                )}
                <TranslationFields
                    name="question"
                    label={t('SitusAdmin.qna.question')}
                    description={t('SitusAdmin.qna.questionHelp')}
                    required
                />
                <TranslationFields
                    name="answer"
                    label={t('SitusAdmin.qna.answer')}
                    description={t('SitusAdmin.qna.answerHelp')}
                    required
                    multiline
                />
                <SwitchField name="is_published" label={t('SitusAdmin.qna.published')} />
            </SpmbForm>
        </FormDialog>
    );
}

function TopicForm({ topic, onClose }: { topic: Topic; onClose: () => void }) {
    const t = useT();
    const dialog = useFormDialog(onClose);
    const first = topic.items[0];
    const form = useSpmbForm({
        schema,
        defaultValues: { current: topic.name, topic: translated(topic.name, first?.topicEn, first?.topicAr) },
    });

    return (
        <FormDialog
            {...dialog}
            title={t('SitusAdmin.qna.topicEdit')}
            description={t('SitusAdmin.qna.topicEditBody')}
            formId={TOPIC_FORM}
            saveLabel={t('SitusAdmin.qna.topicSave')}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={TOPIC_FORM}
                form={form}
                action={routes.topic.url()}
                method="put"
                visitOptions={{ preserveScroll: true, preserveState: true }}
                onSuccess={() => dialog.onOpenChange(false)}
                className="flex flex-col gap-5"
            >
                <TranslationFields name="topic" label={t('SitusAdmin.qna.topicName')} required />
            </SpmbForm>
        </FormDialog>
    );
}

TanyaJawab.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
