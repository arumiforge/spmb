import { useT } from '@/lib/i18n';

import { QnaQuestion } from './QnaQuestion';

type Topic = App.Modules.Situs.Data.TanyaJawabTopicData;

/** Contents list of the topics (links to their anchors); hidden when there is only one topic. */
export function QnaTopicNav({ topics }: { topics: Topic[] }) {
    const t = useT();

    if (topics.length < 2) {
        return null;
    }

    return (
        <nav aria-labelledby="qna-topics" className="rounded-xl border bg-card p-4 lg:sticky lg:top-24">
            <h2 id="qna-topics" className="mb-2 text-sm font-semibold text-muted-foreground">
                {t.or('SitusTanyaJawab.topics', 'Topik')}
            </h2>
            <ul className="flex flex-col gap-1">
                {topics.map((topic) => (
                    <li key={topic.anchor}>
                        <a
                            href={`#${topic.anchor}`}
                            className="flex items-center justify-between gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-muted hover:text-primary"
                        >
                            <span>{topic.title}</span>
                            <span className="ltr-isi text-xs text-muted-foreground">{topic.items.length}</span>
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

/** A topic with its questions in one card. */
export function QnaTopic({ topic }: { topic: Topic }) {
    return (
        <section id={topic.anchor} aria-labelledby={`${topic.anchor}-title`} className="scroll-mt-24">
            <h2 id={`${topic.anchor}-title`} className="mb-3 text-xl font-semibold tracking-tight">
                {topic.title}
            </h2>
            <div className="rounded-xl border bg-card">
                {topic.items.map((item) => (
                    <QnaQuestion key={item.id} item={item} />
                ))}
            </div>
        </section>
    );
}
