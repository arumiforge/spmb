import { Icon } from '@/icons/Icon';

import { answerParagraphs } from './answer';

/**
 * One question as a native <details>: the summary is a real button for keyboards and screen readers (expanded
 * state announced by the browser) and the answer opens without JavaScript, so the server-rendered page works as is.
 */
export function QnaQuestion({ item }: { item: App.Modules.Situs.Data.TanyaJawabItemData }) {
    return (
        <details id={item.anchor} className="group scroll-mt-24 border-b last:border-b-0" data-testid="qna-question">
            <summary className="flex cursor-pointer list-none items-start justify-between gap-4 px-4 py-4 text-start font-medium text-foreground transition-colors outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring sm:px-6 [&::-webkit-details-marker]:hidden">
                <span>{item.question}</span>
                <Icon
                    name="arrow-down-01-round"
                    className="mt-0.5 size-5 shrink-0 text-muted-foreground transition-transform group-open:rotate-180"
                />
            </summary>
            <div className="space-y-3 px-4 pb-5 leading-relaxed whitespace-pre-line text-muted-foreground sm:px-6">
                {answerParagraphs(item.answer).map((paragraph, index) => (
                    <p key={index}>{paragraph}</p>
                ))}
            </div>
        </details>
    );
}
