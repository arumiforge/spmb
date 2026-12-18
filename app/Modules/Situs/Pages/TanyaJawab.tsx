import { Head, usePage } from '@inertiajs/react';

import type { PublicPageProps } from '@/components/public/types';
import { EmptyState } from '@/components/spmb/EmptyState';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { QnaTopic, QnaTopicNav } from './components/tanya-jawab/QnaTopics';

type Props = PublicPageProps<{ qna: App.Modules.Situs.Data.TanyaJawabPageData }>;

/**
 * /tanya-jawab (D-072, D-235): published questions grouped by topic, each a native <details> (opens without
 * JavaScript, rendered on the server), a contents list of the topics, an empty state, and the FAQPage JSON-LD for
 * search engines. Title, description and the other head tags come from the `seo` prop (SeoHead).
 */
export default function TanyaJawab() {
    const { qna } = usePage<Props>().props;
    const t = useT();
    const links = (
        <>
            {qna.requirementsUrl && (
                <Button asChild variant="outline">
                    <a href={qna.requirementsUrl}>
                        <Icon name="clipboard" />
                        {t.or('SitusTanyaJawab.seeRequirements', 'Lihat persyaratan')}
                    </a>
                </Button>
            )}
            {qna.scheduleUrl && (
                <Button asChild variant="outline">
                    <a href={qna.scheduleUrl}>
                        <Icon name="calendar-03" />
                        {t.or('SitusTanyaJawab.seeSchedule', 'Lihat jadwal')}
                    </a>
                </Button>
            )}
        </>
    );

    return (
        <PublicLayout>
            {qna.faqJsonLd && (
                <Head>
                    <script
                        head-key="ld-faq"
                        type="application/ld+json"
                        dangerouslySetInnerHTML={{ __html: qna.faqJsonLd }}
                    />
                </Head>
            )}
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <header className="flex max-w-3xl flex-col gap-2">
                    <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">
                        {t.or('SitusTanyaJawab.title', 'Tanya jawab')}
                    </h1>
                    <p className="text-lg text-muted-foreground">
                        {t.or(
                            'SitusTanyaJawab.intro',
                            'Jawaban atas pertanyaan yang sering ditanyakan calon murid dan orang tua.',
                        )}
                    </p>
                </header>

                {qna.topics.length === 0 ? (
                    <EmptyState
                        icon="message-question"
                        className="rounded-xl border bg-card"
                        title={t.or('SitusTanyaJawab.emptyTitle', 'Belum ada tanya jawab')}
                        description={t.or('SitusTanyaJawab.emptyText', 'Panitia belum menambahkan pertanyaan.')}
                        action={(qna.requirementsUrl || qna.scheduleUrl) && links}
                        data-testid="qna-empty"
                    />
                ) : (
                    <div className="grid gap-8 lg:grid-cols-[16rem_minmax(0,1fr)] lg:items-start">
                        {qna.topics.length > 1 ? (
                            <QnaTopicNav topics={qna.topics} />
                        ) : (
                            <div className="hidden lg:block" />
                        )}
                        <div className="flex flex-col gap-8">
                            {qna.topics.map((topic) => (
                                <QnaTopic key={topic.anchor} topic={topic} />
                            ))}
                            <aside className="flex flex-col gap-3 rounded-xl border bg-muted/40 p-5 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-start gap-3">
                                    <Icon name="help-circle" className="mt-0.5 size-6 shrink-0 text-primary" />
                                    <div>
                                        <p className="font-semibold">
                                            {t.or('SitusTanyaJawab.moreTitle', 'Pertanyaan Anda belum terjawab?')}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {t.or(
                                                'SitusTanyaJawab.moreText',
                                                'Hubungi panitia lewat kontak di bagian bawah halaman ini.',
                                            )}
                                        </p>
                                    </div>
                                </div>
                                {(qna.requirementsUrl || qna.scheduleUrl) && (
                                    <div className="flex shrink-0 flex-wrap gap-2">{links}</div>
                                )}
                            </aside>
                        </div>
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}
