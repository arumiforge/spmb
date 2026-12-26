import { Dialog as DialogPrimitive } from 'radix-ui';
import { type FormEvent, type RefObject, useEffect, useRef, useState, useSyncExternalStore } from 'react';

import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { useIsMobile } from '@/hooks/use-mobile';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import type { AsistenChoice, AsistenProps } from '../types';
import { countChoice } from './api';
import { chat } from './chat';
import { AsistenAvatar, AssistantBubble, MessageList } from './MessageList';
import { PageLink } from './PageLink';

/** From this many characters left, the visitor sees how many remain. */
const COUNT_FROM = 40;

/** The server refuses anything shorter. */
const MIN_LENGTH = 2;

interface AsistenPanelProps {
    asisten: AsistenProps;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Gets the focus back when the panel closes. */
    launcher: RefObject<HTMLButtonElement | null>;
}

/**
 * The chat of Tanya Asisten; loaded on the first tap on its button. Phones: a sheet from the bottom that covers the
 * page (modal). From 768 px: a panel in the corner that leaves the page usable and stays open while the visitor
 * moves to a page from the chat. Escape and the close button close it.
 */
export default function AsistenPanel({ asisten, open, onOpenChange, launcher }: AsistenPanelProps) {
    const { texts, choices, maxLength } = asisten;
    const { items, busy } = useSyncExternalStore(chat.subscribe, chat.get, chat.get);
    const phone = useIsMobile();
    const [question, setQuestion] = useState('');
    const [refused, setRefused] = useState<'tooShort' | 'tooLong' | null>(null);
    const [showChoices, setShowChoices] = useState(false);
    const titleRef = useRef<HTMLHeadingElement>(null);
    const logRef = useRef<HTMLDivElement>(null);
    const inputRef = useRef<HTMLTextAreaElement>(null);

    // Shows the start of the newest message: a long answer is read from its first line.
    useEffect(() => {
        const log = logRef.current;
        const last = log?.querySelector<HTMLElement>('[data-from]:last-of-type');

        if (log && last && items.length > 0) {
            log.scrollTop = last.offsetTop - 64;
        }
    }, [items, open]);

    const left = maxLength - [...question].length;

    const submit = (event?: FormEvent) => {
        event?.preventDefault();

        if (busy) {
            return;
        }

        const typed = question.replace(/\s+/g, ' ').trim();
        const length = [...typed].length;

        if (length < MIN_LENGTH || length > maxLength) {
            setRefused(length < MIN_LENGTH ? 'tooShort' : 'tooLong');
            inputRef.current?.focus();

            return;
        }

        setRefused(null);
        setQuestion('');
        setShowChoices(false);
        void chat.ask(asisten, typed);
    };

    /** After an action whose button goes away, so the keyboard stays inside the chat. */
    const keepFocus = () => logRef.current?.focus({ preventScroll: true });

    // On a phone the sheet covers the page, so it closes when the visitor goes to one.
    const navigate = () => {
        if (phone) {
            onOpenChange(false);
        }
    };

    const answerInChat = (choice: AsistenChoice) => {
        setShowChoices(false);
        keepFocus();
        void chat.choose(asisten, choice);
    };

    const quickChoices = (
        <div role="group" aria-label={texts.choicesTitle} className="flex flex-wrap gap-2">
            {choices.map((choice) => (
                <Button
                    key={choice.id}
                    asChild={choice.url !== null}
                    variant="outline"
                    className="h-auto min-h-11 rounded-full px-4 text-start whitespace-normal text-primary"
                    {...(choice.url === null
                        ? { type: 'button' as const, disabled: busy, onClick: () => answerInChat(choice) }
                        : {})}
                >
                    {choice.url === null ? (
                        <bdi>{choice.label}</bdi>
                    ) : (
                        <PageLink
                            href={choice.url}
                            onNavigate={navigate}
                            onChoose={() => countChoice(asisten.choiceUrl, choice.id)}
                        >
                            {choice.kind === 'whatsapp' && <Icon name="whatsapp" className="size-4" />}
                            <bdi>{choice.label}</bdi>
                            {choice.kind === 'whatsapp' && <span className="sr-only"> {texts.newTab}</span>}
                        </PageLink>
                    )}
                </Button>
            ))}
        </div>
    );

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange} modal={phone}>
            <DialogPrimitive.Portal>
                {phone && <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/50 print:hidden" />}
                <DialogPrimitive.Content
                    data-testid="asisten-panel"
                    aria-describedby="asisten-notice"
                    onOpenAutoFocus={(event) => {
                        // The title, not the text box: a phone would open its keyboard over the choices.
                        event.preventDefault();
                        titleRef.current?.focus();
                    }}
                    onCloseAutoFocus={(event) => {
                        event.preventDefault();
                        launcher.current?.focus({ preventScroll: true });
                    }}
                    onInteractOutside={(event) => {
                        if (!phone) {
                            event.preventDefault();
                        }
                    }}
                    className={cn(
                        'fixed inset-x-0 bottom-0 z-50 flex h-[min(46rem,calc(100dvh-2rem))] flex-col rounded-t-2xl border-t bg-background text-foreground shadow-2xl outline-none print:hidden',
                        'md:inset-x-auto md:end-6 md:bottom-6 md:h-[min(40rem,calc(100dvh-7rem))] md:w-[26rem] md:rounded-2xl md:border',
                        'motion-safe:data-[state=open]:animate-in motion-safe:data-[state=open]:fade-in-0 motion-safe:data-[state=open]:slide-in-from-bottom-4',
                    )}
                >
                    <div className="flex items-center gap-3 border-b py-2 ps-4 pe-2">
                        <span className="grid size-10 shrink-0 place-items-center text-primary" aria-hidden="true">
                            <AsistenAvatar
                                picture={asisten.picture}
                                className={asisten.picture ? 'size-10' : 'size-7'}
                            />
                        </span>
                        <div className="min-w-0 flex-1">
                            <DialogPrimitive.Title asChild>
                                <h2
                                    ref={titleRef}
                                    tabIndex={-1}
                                    className="rounded-sm text-base font-semibold outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    {texts.title}
                                </h2>
                            </DialogPrimitive.Title>
                            <p className="text-xs text-muted-foreground">{texts.automatic}</p>
                        </div>
                        <DialogPrimitive.Close asChild>
                            <Button type="button" variant="ghost" size="icon" className="size-11 rounded-full">
                                <Icon name="cancel-01" className="size-5" />
                                <span className="sr-only">{texts.close}</span>
                            </Button>
                        </DialogPrimitive.Close>
                    </div>

                    <p
                        id="asisten-notice"
                        className="flex items-start gap-2 border-b bg-muted/50 px-4 py-2.5 text-xs leading-relaxed text-muted-foreground"
                    >
                        <Icon name="security-check" className="mt-0.5 size-4 shrink-0" />
                        {texts.notice}
                    </p>

                    <div
                        ref={logRef}
                        role="log"
                        aria-live="polite"
                        aria-relevant="additions"
                        aria-label={texts.title}
                        tabIndex={0}
                        className="relative flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto overscroll-contain px-4 py-4 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset"
                    >
                        <AssistantBubble asisten={asisten}>
                            <p dir="auto" className="whitespace-pre-line">
                                {asisten.greeting}
                            </p>
                        </AssistantBubble>
                        {items.length === 0 && choices.length > 0 && quickChoices}
                        <MessageList
                            items={items}
                            asisten={asisten}
                            busy={busy}
                            onAskAi={(item) => {
                                keepFocus();
                                void chat.askAi(asisten, item);
                            }}
                            onRetry={(item) => {
                                keepFocus();
                                void chat.retry(asisten, item);
                            }}
                            onNavigate={navigate}
                        />
                    </div>

                    <div role="status" className="px-4">
                        {busy && (
                            <p className="flex items-center gap-2 pb-2 text-xs text-muted-foreground">
                                <Icon name="loading" className="size-4 motion-safe:animate-spin" />
                                {texts.sending}
                            </p>
                        )}
                    </div>

                    <div className="border-t px-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] md:pb-3">
                        {items.length > 0 && (
                            <div className="flex flex-wrap items-center justify-between">
                                {choices.length > 0 && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className="h-11 px-2"
                                        aria-expanded={showChoices}
                                        aria-controls="asisten-choices"
                                        onClick={() => setShowChoices(!showChoices)}
                                    >
                                        <Icon
                                            name="arrow-up-01-round"
                                            className={cn('size-4', showChoices && 'rotate-180')}
                                        />
                                        {texts.choicesTitle}
                                    </Button>
                                )}
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="ms-auto h-11 px-2 text-muted-foreground"
                                    onClick={() => {
                                        setShowChoices(false);
                                        chat.clear();
                                        keepFocus();
                                    }}
                                >
                                    <Icon name="delete-02" className="size-4" />
                                    {texts.clear}
                                </Button>
                            </div>
                        )}
                        {items.length > 0 && showChoices && (
                            <div id="asisten-choices" className="max-h-44 overflow-y-auto p-1 pb-3">
                                {quickChoices}
                            </div>
                        )}
                        <form noValidate onSubmit={submit} className={cn(items.length === 0 && 'pt-3')}>
                            <label htmlFor="asisten-question" className="sr-only">
                                {texts.inputLabel}
                            </label>
                            <div className="flex items-end gap-2">
                                <Textarea
                                    ref={inputRef}
                                    id="asisten-question"
                                    rows={1}
                                    dir="auto"
                                    autoComplete="off"
                                    enterKeyHint="send"
                                    value={question}
                                    placeholder={texts.placeholder}
                                    aria-invalid={refused !== null || left < 0}
                                    aria-describedby="asisten-help"
                                    onChange={(event) => {
                                        setQuestion(event.target.value);
                                        setRefused(null);
                                    }}
                                    onKeyDown={(event) => {
                                        if (
                                            event.key === 'Enter' &&
                                            !event.shiftKey &&
                                            !event.nativeEvent.isComposing
                                        ) {
                                            submit(event);
                                        }
                                    }}
                                    className="max-h-32 min-h-11 flex-1 resize-none rounded-xl py-2.5"
                                />
                                <Button
                                    type="submit"
                                    size="icon"
                                    className="size-11 rounded-full aria-disabled:opacity-50"
                                    aria-disabled={busy}
                                >
                                    <Icon name="arrow-right-01-round" className="size-5" flipRtl />
                                    <span className="sr-only">{texts.send}</span>
                                </Button>
                            </div>
                            <p
                                id="asisten-help"
                                aria-live="polite"
                                className={cn(
                                    'text-xs text-muted-foreground [&:not(:empty)]:pt-1.5',
                                    (refused !== null || left < 0) && 'text-destructive',
                                )}
                            >
                                {refused === 'tooShort'
                                    ? texts.tooShort
                                    : left < 0
                                      ? texts.tooLong?.replace('{max}', String(maxLength))
                                      : left <= COUNT_FROM && texts.charsLeft?.replace('{count}', String(left))}
                            </p>
                        </form>
                    </div>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}
