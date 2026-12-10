import { useEffect, useRef, type ReactNode } from 'react';

import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import type { AsistenAnswer } from './api';
import type { Item } from './store';

type Texts = Record<string, string>;

/** A label of the widget (PublicProps::asisten() sends them resolved); a gap shows the key, never breaks. */
export function text(texts: Texts, key: string): string {
    return texts[key] ?? key;
}

/** The school's assistant picture, or a Hugeicons question bubble. Decorative: the names say who speaks. */
export function AsistenAvatar({ picture, className }: { picture: string | null; className?: string }) {
    if (picture) {
        return (
            <img
                src={picture}
                alt=""
                width={64}
                height={64}
                decoding="async"
                className={cn('rounded-full object-contain', className)}
            />
        );
    }

    return <Icon name="message-question" className={className} />;
}

const linkClass =
    'inline-flex items-center gap-1 rounded-sm font-medium text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

const actionClass =
    'inline-flex min-h-9 items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-1 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50';

/** Answer HTML the server already cleaned (AnswerRenderer); links to other websites open in a new tab. */
function AnswerHtml({ html }: { html: string }) {
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        ref.current?.querySelectorAll<HTMLAnchorElement>('a[href^="http"]').forEach((anchor) => {
            if (anchor.host !== window.location.host) {
                anchor.target = '_blank';
                anchor.rel = 'noopener';
            }
        });
    }, [html]);

    return (
        <div
            ref={ref}
            dir="auto"
            className="space-y-2 break-words [&_a]:font-medium [&_a]:text-primary [&_a]:underline [&_ol]:list-decimal [&_ol]:ps-5 [&_strong]:font-semibold [&_ul]:list-disc [&_ul]:ps-5"
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}

function NewTab({ texts }: { texts: Texts }) {
    return <span className="sr-only"> {text(texts, 'opensNewTab')}</span>;
}

/** A row of the assistant: its picture and a bubble. */
export function AssistantRow({ picture, children }: { picture: string | null; children: ReactNode }) {
    return (
        <div className="flex items-end gap-2">
            <span className="grid size-7 shrink-0 place-items-center text-primary" aria-hidden="true">
                <AsistenAvatar picture={picture} className="size-7" />
            </span>
            <div className="min-w-0 max-w-[85%] rounded-2xl rounded-es-sm bg-muted px-3.5 py-2.5 text-sm leading-relaxed text-foreground">
                {children}
            </div>
        </div>
    );
}

interface AnswerProps {
    item: Item;
    data: AsistenAnswer;
    texts: Texts;
    picture: string | null;
    busy: boolean;
    onRetry: (item: Item) => void;
    onAskAi: (item: Item) => void;
}

function Answer({ item, data, texts, picture, busy, onRetry, onAskAi }: AnswerProps) {
    const params = item.entry.k === 'asisten' ? item.entry.p : null;
    const canRetry = Boolean(data.retry && params);
    const canAskAi = Boolean(data.askAi && params?.pertanyaan);

    return (
        <AssistantRow picture={picture}>
            <p className="sr-only">{text(texts, 'assistant')}:</p>
            {data.auto ? (
                <p className="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                    <Icon name="sparkles" className="size-3.5" />
                    <span>{text(texts, 'autoAnswer')}</span>
                </p>
            ) : (
                data.type === 'qa' && (
                    <p className="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                        <Icon name="book-open-01" className="size-3.5" />
                        <span>{text(texts, 'fromQa')}</span>
                    </p>
                )
            )}
            {data.title && (
                <p dir="auto" className="mb-1 font-semibold">
                    {data.title}
                </p>
            )}
            {data.html ? (
                <AnswerHtml html={data.html} />
            ) : (
                data.message && <p dir="auto">{data.message}</p>
            )}
            {data.masked && <p className="mt-2 text-xs text-muted-foreground">{text(texts, 'maskedNote')}</p>}
            {data.source && (
                <p className="mt-2">
                    <a href={data.source.url} className={linkClass}>
                        <bdi dir="auto">{data.source.label}</bdi>
                        <Icon name="arrow-right-01-round" className="size-4" flipRtl />
                    </a>
                </p>
            )}
            {Array.isArray(data.related) && data.related.length > 0 && (
                <div className="mt-3 border-t pt-2">
                    <p className="text-xs font-medium text-muted-foreground">{text(texts, 'related')}</p>
                    <ul className="mt-1 space-y-1">
                        {data.related.map((related) => (
                            <li key={related.url}>
                                <a href={related.url} className={linkClass}>
                                    <bdi dir="auto">{related.label}</bdi>
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            {(canRetry || canAskAi || data.handover) && (
                <div className="mt-3 flex flex-wrap gap-2">
                    {canRetry && (
                        <button
                            type="button"
                            className={cn(actionClass, 'bg-background hover:bg-accent')}
                            disabled={item.used || busy}
                            onClick={() => onRetry(item)}
                        >
                            <Icon name="refresh" className="size-4" />
                            <span>{text(texts, 'retry')}</span>
                        </button>
                    )}
                    {canAskAi && (
                        <button
                            type="button"
                            className={cn(actionClass, 'bg-background hover:bg-accent')}
                            disabled={item.used || busy}
                            onClick={() => onAskAi(item)}
                        >
                            <Icon name="sparkles" className="size-4" />
                            <span>{text(texts, 'notThis')}</span>
                        </button>
                    )}
                    {data.handover && (
                        <a
                            href={data.handover.url}
                            target={data.handover.external ? '_blank' : undefined}
                            rel={data.handover.external ? 'noopener' : undefined}
                            data-prominent={data.handover.prominent ? '' : undefined}
                            className={cn(
                                actionClass,
                                data.handover.prominent
                                    ? 'border-primary bg-primary text-primary-foreground hover:bg-primary/90'
                                    : 'bg-background hover:bg-accent',
                            )}
                        >
                            <Icon name={data.handover.external ? 'whatsapp' : 'call'} className="size-4" />
                            <bdi dir="auto">{data.handover.label}</bdi>
                            {data.handover.external && <NewTab texts={texts} />}
                        </a>
                    )}
                </div>
            )}
        </AssistantRow>
    );
}

export interface MessageListProps {
    items: Item[];
    texts: Texts;
    picture: string | null;
    busy: boolean;
    onRetry: (item: Item) => void;
    onAskAi: (item: Item) => void;
}

/** The conversation after the greeting and the quick choices: the visitor's words, answers and notes. */
export function MessageList({ items, texts, picture, busy, onRetry, onAskAi }: MessageListProps) {
    return (
        <>
            {items.map((one) => {
                const entry = one.entry;

                if (entry.k === 'anda') {
                    return (
                        <div key={one.id} className="flex justify-end">
                            <div className="max-w-[85%] rounded-2xl rounded-ee-sm bg-primary px-3.5 py-2.5 text-sm leading-relaxed break-words text-primary-foreground">
                                <p className="sr-only">{text(texts, 'you')}:</p>
                                <p dir="auto">{entry.t}</p>
                            </div>
                        </div>
                    );
                }

                if (entry.k === 'catatan') {
                    return (
                        <p key={one.id} dir="auto" className="text-center text-xs text-muted-foreground">
                            {entry.t}
                        </p>
                    );
                }

                return (
                    <Answer
                        key={one.id}
                        item={one}
                        data={entry.d}
                        texts={texts}
                        picture={picture}
                        busy={busy}
                        onRetry={onRetry}
                        onAskAi={onAskAi}
                    />
                );
            })}
        </>
    );
}
