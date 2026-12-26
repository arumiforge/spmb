import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import type { IconName } from '@/icons/icons.generated';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatNumber, useDocumentLanguage } from '@/lib/locale';
import { asisten } from '@/routes';
import type { SharedProps } from '@/types';

import { ANSWER_KINDS, type AnswerKind, type LoggedQuestion, type QuestionLogProps } from './components/admin-types';
import { MostAsked } from './components/MostAsked';
import { ViewLinks } from './components/ViewLinks';

/** Questions nobody could answer, each kind apart in the note under the total. */
const OPEN: AnswerKind[] = ['none', 'ai_unknown', 'limit', 'error'];

/** The questions of visitors (`asisten.atur`, D-110): what was answered, what is missing, and the newest ones. */
export default function Pertanyaan() {
    const { abilities, range, ranges, top, retentionDays, recorded, totals, mostAsked, questions } = usePage<
        SharedProps & QuestionLogProps
    >().props;
    const t = useT();

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <p className="max-w-3xl text-sm text-muted-foreground">
                {t('AsistenAdmin.log.keep', [retentionDays])}{' '}
                <Link
                    href={asisten.url()}
                    className="inline-flex min-h-11 items-center font-medium text-primary underline underline-offset-4 md:min-h-0"
                >
                    {t('AsistenAdmin.log.keepLink')}
                </Link>
            </p>

            {recorded ? (
                <>
                    <ViewLinks
                        label={t('AsistenAdmin.log.range')}
                        name="rentang"
                        value={range}
                        options={ranges.map((value) => ({
                            value,
                            label: /^\d+$/.test(value)
                                ? t('AsistenAdmin.log.days', [value])
                                : t('AsistenAdmin.log.all'),
                        }))}
                    />
                    <Totals totals={totals} />
                    <MostAsked rows={mostAsked} top={top} mayAdd={abilities.qna} />
                    <section aria-labelledby="pertanyaan-terbaru" className="flex min-w-0 flex-col gap-3">
                        <h2 id="pertanyaan-terbaru" className="text-base font-semibold">
                            {t('AsistenAdmin.log.newest')}
                        </h2>
                        <DataTable
                            columns={columns(t)}
                            result={questions}
                            prop="questions"
                            caption={t('AsistenAdmin.log.newest')}
                            searchPlaceholder={t('AsistenAdmin.log.search')}
                            filters={[
                                {
                                    key: 'jenis',
                                    label: t('AsistenAdmin.log.kind'),
                                    allLabel: t('AsistenAdmin.log.allKinds'),
                                    options: ANSWER_KINDS.map((value) => ({
                                        value,
                                        label: t(`AsistenAdmin.log.kinds.${value}`),
                                    })),
                                },
                            ]}
                            empty={<p className="py-6 text-center text-sm">{t('AsistenAdmin.log.noMatch')}</p>}
                            getRowId={(row) => String(row.id)}
                        />
                    </section>
                </>
            ) : (
                <EmptyState
                    data-testid="pertanyaan-kosong"
                    icon="message-question"
                    title={t('AsistenAdmin.log.empty.title')}
                    description={t('AsistenAdmin.log.empty.description')}
                />
            )}
        </div>
    );
}

function Totals({ totals }: { totals: QuestionLogProps['totals'] }) {
    const t = useT();
    const { locale } = useDocumentLanguage();
    const open = OPEN.filter((kind) => totals[kind] > 0);
    const tiles: { key: string; icon: IconName; value: number; note?: string }[] = [
        {
            key: 'open',
            icon: 'message-question',
            value: OPEN.reduce((sum, kind) => sum + totals[kind], 0),
            note:
                open.length > 0
                    ? open
                          .map(
                              (kind) => `${t(`AsistenAdmin.log.kinds.${kind}`)}: ${formatNumber(totals[kind], locale)}`,
                          )
                          .join(' · ')
                    : t('AsistenAdmin.log.tiles.openNone'),
        },
        { key: 'qna', icon: 'message-multiple-01', value: totals.qna },
        { key: 'ai', icon: 'sparkles', value: totals.ai },
        { key: 'choice', icon: 'tick-02', value: totals.choice },
    ];

    return (
        <section aria-labelledby="pertanyaan-ringkasan">
            <h2 id="pertanyaan-ringkasan" className="sr-only">
                {t('AsistenAdmin.log.tiles.label')}
            </h2>
            <ul className="grid grid-cols-1 gap-3 min-[400px]:grid-cols-2 xl:grid-cols-4">
                {tiles.map((tile) => (
                    <li
                        key={tile.key}
                        data-testid={`tile-${tile.key}`}
                        className="flex items-start gap-3 rounded-xl border bg-card p-4"
                    >
                        <Icon name={tile.icon} className="mt-0.5 size-6 shrink-0 text-primary" aria-hidden />
                        <div className="flex min-w-0 flex-col">
                            <span className="text-sm text-muted-foreground">
                                {t(`AsistenAdmin.log.tiles.${tile.key}`)}
                            </span>
                            <span className="text-2xl font-semibold tabular-nums">
                                {formatNumber(tile.value, locale)}
                            </span>
                            {tile.note && <span className="text-xs text-muted-foreground">{tile.note}</span>}
                        </div>
                    </li>
                ))}
            </ul>
        </section>
    );
}

const columns = (t: TFunction): DataTableColumn<LoggedQuestion>[] => [
    {
        id: 'question',
        header: t('AsistenAdmin.log.question'),
        enableSorting: false,
        cell: ({ row }) => (
            <span className="block max-w-xl break-words whitespace-normal" dir="auto">
                {row.original.question}
                {row.original.locale !== 'id' && (
                    <span className="block text-xs font-normal text-muted-foreground" dir="ltr">
                        {t(`AsistenAdmin.log.languages.${row.original.locale}`)}
                    </span>
                )}
            </span>
        ),
        meta: { card: 'title' },
    },
    {
        id: 'kind',
        header: t('AsistenAdmin.log.kind'),
        enableSorting: false,
        cell: ({ row }) => (
            <Badge variant={OPEN.includes(row.original.kind) ? 'outline' : 'secondary'}>
                {t(`AsistenAdmin.log.kinds.${row.original.kind}`)}
            </Badge>
        ),
        meta: { card: 'field', cardLabel: t('AsistenAdmin.log.kind') },
    },
    {
        id: 'at',
        header: t('AsistenAdmin.log.at'),
        enableSorting: false,
        cell: ({ row }) => <span className="whitespace-nowrap">{row.original.at}</span>,
        meta: { card: 'field', cardLabel: t('AsistenAdmin.log.at') },
    },
];

Pertanyaan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
