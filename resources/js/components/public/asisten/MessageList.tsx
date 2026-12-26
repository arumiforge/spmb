import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import type { AsistenProps } from '../types';
import { AnswerText } from './AnswerText';
import type { ChatItem } from './chat';
import { safeHref } from './links';
import { PageLink } from './PageLink';

type AssistantItem = Extract<ChatItem, { from: 'assistant' }>;
type ProblemItem = Extract<ChatItem, { from: 'problem' }>;

interface MessageListProps {
    items: ChatItem[];
    asisten: AsistenProps;
    busy: boolean;
    onAskAi: (item: AssistantItem) => void;
    onRetry: (item: AssistantItem | ProblemItem) => void;
    onNavigate: () => void;
}

const linkClass =
    'inline-flex min-h-11 items-center gap-1.5 rounded-sm py-1 font-medium text-primary underline-offset-4 hover:underline dark:text-foreground dark:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

/** The school's picture of the assistant, or a chat bubble. Decorative: the texts say who speaks. */
export function AsistenAvatar({ picture, className }: { picture: string | null; className?: string }) {
    return picture ? (
        <img
            src={picture}
            alt=""
            width={40}
            height={40}
            decoding="async"
            className={cn('rounded-full object-cover', className)}
        />
    ) : (
        <Icon name="message-question" className={className} />
    );
}

/** A message of the assistant. */
export function AssistantBubble({ asisten, children }: { asisten: AsistenProps; children: ReactNode }) {
    return (
        <div
            data-from="assistant"
            className="me-6 rounded-2xl rounded-es-sm bg-muted px-3.5 py-2.5 text-sm leading-relaxed text-foreground"
        >
            <p className="sr-only">{asisten.texts.assistant}:</p>
            {children}
        </div>
    );
}

export function WhatsappButton({ asisten, className }: { asisten: AsistenProps; className?: string }) {
    if (!asisten.whatsappUrl) {
        return null;
    }

    return (
        <Button asChild className={cn('h-auto min-h-11 whitespace-normal', className)}>
            <a href={asisten.whatsappUrl} target="_blank" rel="noopener">
                <Icon name="whatsapp" className="size-4" />
                {asisten.texts.whatsapp}
                <span className="sr-only"> {asisten.texts.newTab}</span>
            </a>
        </Button>
    );
}

/** The chat after the greeting: the visitor's words, the answers, and what went wrong. */
export function MessageList({ items, asisten, busy, onAskAi, onRetry, onNavigate }: MessageListProps) {
    const { texts } = asisten;

    return items.map((item) => {
        if (item.from === 'visitor') {
            return (
                <div key={item.id} data-from="visitor" className="ms-6 flex flex-col items-end gap-1">
                    <div className="max-w-full rounded-2xl rounded-ee-sm bg-primary px-3.5 py-2.5 text-sm leading-relaxed break-words text-primary-foreground">
                        <p className="sr-only">{texts.you}:</p>
                        <p dir="auto">{item.text}</p>
                    </div>
                    {item.masked && (
                        <p className="flex items-start gap-1.5 text-xs text-muted-foreground">
                            <Icon name="security-check" className="mt-px size-3.5 shrink-0" />
                            {texts.masked}
                        </p>
                    )}
                </div>
            );
        }

        if (item.from === 'problem') {
            return (
                <AssistantBubble key={item.id} asisten={asisten}>
                    <p>{(texts[item.problem] ?? '').replace('{max}', String(asisten.maxLength))}</p>
                    {item.problem === 'off' ? (
                        <WhatsappButton asisten={asisten} className="mt-3" />
                    ) : (
                        item.problem !== 'tooLong' && (
                            <RetryButton label={texts.retry} busy={busy} onClick={() => onRetry(item)} />
                        )
                    )}
                </AssistantBubble>
            );
        }

        return (
            <Answer
                key={item.id}
                item={item}
                asisten={asisten}
                busy={busy}
                onAskAi={onAskAi}
                onRetry={onRetry}
                onNavigate={onNavigate}
            />
        );
    });
}

function RetryButton({ label, busy, onClick }: { label: string | undefined; busy: boolean; onClick: () => void }) {
    return (
        <Button type="button" variant="outline" className="mt-3 h-11" disabled={busy} onClick={onClick}>
            <Icon name="refresh" className="size-4" />
            {label}
        </Button>
    );
}

function Answer({
    item,
    asisten,
    busy,
    onAskAi,
    onRetry,
    onNavigate,
}: Omit<MessageListProps, 'items'> & { item: AssistantItem }) {
    const { answer } = item;
    const { texts } = asisten;
    const ai = answer.kind === 'ai' || answer.kind === 'ai_unknown';
    const sourceHref = safeHref(answer.source?.url, null);
    const related = answer.related.flatMap((one) => {
        const href = safeHref(one.url, null);

        return href ? [{ href, title: one.title }] : [];
    });
    const askAi = answer.canAskAi && item.ask.type === 'question' && !item.done;

    return (
        <AssistantBubble asisten={asisten}>
            {ai && (
                <p className="mb-1.5 flex items-start gap-1.5 text-xs font-medium text-muted-foreground">
                    <Icon name="sparkles" className="mt-px size-3.5 shrink-0" />
                    {texts.aiLabel}
                </p>
            )}
            {answer.source && (
                <p className="mb-1.5">
                    <span className="block text-xs text-muted-foreground">{texts.source}</span>
                    <span dir="auto" className="block font-semibold">
                        {answer.source.title}
                    </span>
                </p>
            )}
            <AnswerText text={answer.text} whatsappUrl={asisten.whatsappUrl} onNavigate={onNavigate} />
            {answer.masked && <p className="mt-2 text-xs text-muted-foreground">{texts.masked}</p>}
            {sourceHref && (
                <PageLink href={sourceHref} onNavigate={onNavigate} className={cn(linkClass, 'mt-1')}>
                    {texts.openSource}
                    <Icon name="arrow-right-01-round" className="size-4" flipRtl />
                </PageLink>
            )}
            {related.length > 0 && (
                <div className="mt-1 border-t pt-2">
                    <p className="text-xs font-medium text-muted-foreground">{texts.related}</p>
                    <ul>
                        {related.map((one) => (
                            <li key={one.href}>
                                <PageLink href={one.href} onNavigate={onNavigate} className={linkClass}>
                                    <bdi>{one.title}</bdi>
                                </PageLink>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            {askAi && (
                <Button
                    type="button"
                    variant="outline"
                    className="mt-3 h-auto min-h-11 whitespace-normal"
                    disabled={busy}
                    onClick={() => onAskAi(item)}
                >
                    <Icon name="sparkles" className="size-4" />
                    {texts.askAi}
                </Button>
            )}
            {answer.kind === 'error' && <RetryButton label={texts.retry} busy={busy} onClick={() => onRetry(item)} />}
            {answer.showWhatsapp && <WhatsappButton asisten={asisten} className="mt-3" />}
        </AssistantBubble>
    );
}
