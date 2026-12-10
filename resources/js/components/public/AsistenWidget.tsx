import { Dialog as DialogPrimitive } from 'radix-ui';
import { useCallback, useEffect, useMemo, useRef, useState, useSyncExternalStore, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import { fetchToken, hasToken } from './asisten/api';
import { AsistenAvatar, AssistantRow, MessageList } from './asisten/MessageList';
import { asistenStore, mask, type Item, type SendOptions } from './asisten/store';
import { text } from './asisten/text';
import type { AsistenWidget as AsistenWidgetData } from './types';

/** Phones get a full-height modal sheet; from 40rem (Tailwind sm) a panel above the button. */
const WIDE = '(min-width: 40rem)';

/**
 * The last screen width the widget saw (set in an effect only). The next Inertia page starts from it, so a panel
 * left open on a wide screen does not flash as a modal sheet for one frame. Server and first render: false.
 */
let lastWide = false;

/**
 * "Tanya Asisten" (D-110) on the public React pages: a round button in the bottom corner (inline end, so it
 * mirrors on Arabic pages) that opens the chat. Phones: a full-height sheet (modal). From 40rem: a panel above
 * the button that leaves the page usable (it stays open while the visitor works on the page; Escape or the
 * close button closes it and focus returns to the button). The PHP pages keep
 * app/Modules/Asisten/Views/panels/public_end.php with resources/js/asisten.js; both keep the conversation in
 * sessionStorage under the same key and format, so it carries over between them.
 *
 * Questions and quick choices go to askUrl (asisten/store.ts, asisten/api.ts); the CSRF token comes from
 * startUrl when the chat is first opened, never on page load. Server text is rendered as text, except the
 * cleaned answer HTML. A page with a sticky bar at the bottom marks it with `data-asisten-raise` and the
 * button moves above it. Rendered on the server: reads only props during render.
 */
export function AsistenWidget({ asisten }: { asisten: AsistenWidgetData }) {
    const state = useSyncExternalStore(
        asistenStore.subscribe,
        asistenStore.getSnapshot,
        asistenStore.getServerSnapshot,
    );
    const { texts, picture, storageKey, startUrl, askUrl, maxLength } = asisten;
    const [wide, setWide] = useState(() => lastWide);
    const [question, setQuestion] = useState('');
    const titleRef = useRef<HTMLHeadingElement>(null);
    const inputRef = useRef<HTMLTextAreaElement>(null);
    const scrollRef = useRef<HTMLDivElement | null>(null);
    const chosen = useRef(false);

    const options = useMemo<SendOptions>(
        () => ({ startUrl, askUrl, storageKey, networkMessage: text(texts, 'errNetworkVisitor') }),
        [startUrl, askUrl, storageKey, texts],
    );

    useEffect(() => {
        asistenStore.load(storageKey);
    }, [storageKey]);

    useEffect(() => {
        if (typeof window.matchMedia !== 'function') {
            return;
        }

        const query = window.matchMedia(WIDE);
        const change = () => {
            lastWide = query.matches;
            setWide(query.matches);
        };
        change();

        // A panel left open on the previous page stays open on wide screens only.
        if (!query.matches && asistenStore.getSnapshot().open) {
            asistenStore.setOpen(false);
        }

        query.addEventListener?.('change', change);

        return () => query.removeEventListener?.('change', change);
    }, []);

    const scrollDown = useCallback(() => {
        const area = scrollRef.current;

        if (area) {
            area.scrollTop = area.scrollHeight;
        }
    }, []);

    useEffect(scrollDown, [scrollDown, state.items.length, state.busy, state.open]);

    const attachScroll = useCallback(
        (node: HTMLDivElement | null) => {
            scrollRef.current = node;
            scrollDown();
        },
        [scrollDown],
    );

    const changeOpen = (open: boolean) => {
        chosen.current = open;
        asistenStore.setOpen(open);

        // The token for the first question; a page view alone never starts a session.
        if (open && !hasToken()) {
            fetchToken(startUrl).catch(() => {});
        }
    };

    const send = (params: Record<string, string>, extra?: { echo?: boolean; label?: string | null }) => {
        void asistenStore.send(options, params, extra);
    };

    const submit = (event?: FormEvent) => {
        event?.preventDefault();
        const typed = mask(question.replace(/\s+/g, ' ').trim());

        if (typed === '' || state.busy) {
            inputRef.current?.focus();

            return;
        }

        setQuestion('');
        resize(inputRef.current, true);
        send({ pertanyaan: typed });
    };

    const restart = () => {
        asistenStore.restart(options, text(texts, 'restarted'));
        inputRef.current?.focus();
    };

    const retry = (item: Item) => {
        if (item.entry.k === 'asisten' && item.entry.p) {
            asistenStore.markUsed(item.id);
            send(item.entry.p, { echo: false });
        }
    };

    const askAi = (item: Item) => {
        if (item.entry.k === 'asisten' && item.entry.p?.pertanyaan) {
            asistenStore.markUsed(item.id);
            send({ pertanyaan: item.entry.p.pertanyaan, mode: 'ai' }, { echo: false });
        }
    };

    const left = maxLength - question.length;
    const chip =
        'inline-flex min-h-9 items-center gap-1.5 rounded-full border border-primary/40 bg-background px-3 py-1.5 text-start text-sm font-medium text-primary transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-1 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50';

    return (
        <DialogPrimitive.Root open={state.open} onOpenChange={changeOpen} modal={!wide}>
            <div className="print:hidden" data-asisten-widget="">
                <DialogPrimitive.Trigger asChild>
                    <button
                        type="button"
                        title={text(texts, 'launcher')}
                        data-testid="asisten-launcher"
                        className="fixed end-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-40 grid size-14 place-items-center rounded-full bg-primary text-primary-foreground shadow-lg ring-4 ring-background transition-colors hover:bg-primary/90 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-ring data-[state=open]:bg-primary/85 md:end-6 md:bottom-6 [body:has([data-asisten-raise])_&]:bottom-[calc(6rem+env(safe-area-inset-bottom))]"
                    >
                        <span
                            className="grid size-10 place-items-center overflow-hidden rounded-full"
                            aria-hidden="true"
                        >
                            <AsistenAvatar picture={picture} className={picture ? 'size-10' : 'size-7'} />
                        </span>
                        <span className="sr-only">{text(texts, 'launcher')}</span>
                    </button>
                </DialogPrimitive.Trigger>
            </div>
            <DialogPrimitive.Portal>
                {!wide && <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/50 print:hidden" />}
                <DialogPrimitive.Content
                    data-testid="asisten-panel"
                    aria-describedby="asisten-catatan"
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();

                        // A panel restored on the next page does not take the focus; one the visitor opened does.
                        if (chosen.current) {
                            titleRef.current?.focus();
                        }
                    }}
                    onInteractOutside={(event) => {
                        // From 40rem the page stays usable: working on it does not close the panel.
                        if (wide) {
                            event.preventDefault();
                        }
                    }}
                    className={cn(
                        'fixed inset-0 z-50 flex h-dvh flex-col bg-background text-foreground outline-none print:hidden',
                        'sm:inset-auto sm:end-4 sm:bottom-[calc(5.5rem+env(safe-area-inset-bottom))] sm:h-[min(38rem,calc(100dvh-11rem))] sm:w-96 sm:overflow-hidden sm:rounded-2xl sm:border sm:shadow-2xl',
                        'md:end-6 md:bottom-24 md:h-[min(40rem,calc(100dvh-13rem))]',
                        '[body:has([data-asisten-raise])_&]:sm:bottom-[calc(10.5rem+env(safe-area-inset-bottom))] [body:has([data-asisten-raise])_&]:sm:h-[min(38rem,calc(100dvh-17.5rem))]',
                        'motion-safe:data-[state=open]:animate-in motion-safe:data-[state=open]:fade-in-0 motion-safe:data-[state=open]:slide-in-from-bottom-3',
                    )}
                >
                    <div className="flex items-center gap-3 border-b px-4 py-3">
                        <span className="grid size-10 shrink-0 place-items-center text-primary" aria-hidden="true">
                            <AsistenAvatar picture={picture} className={picture ? 'size-10' : 'size-7'} />
                        </span>
                        <div className="min-w-0 flex-1">
                            <DialogPrimitive.Title asChild>
                                <h2
                                    ref={titleRef}
                                    tabIndex={-1}
                                    className="truncate rounded-sm text-base font-semibold outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    {text(texts, 'title')}
                                </h2>
                            </DialogPrimitive.Title>
                            <p className="truncate text-xs text-muted-foreground">{text(texts, 'subtitle')}</p>
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="rounded-full"
                            title={text(texts, 'restart')}
                            onClick={restart}
                        >
                            <Icon name="refresh" className="size-5" />
                            <span className="sr-only">{text(texts, 'restart')}</span>
                        </Button>
                        <DialogPrimitive.Close asChild>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="rounded-full"
                                title={text(texts, 'close')}
                            >
                                <Icon name="cancel-01" className="size-5" />
                                <span className="sr-only">{text(texts, 'close')}</span>
                            </Button>
                        </DialogPrimitive.Close>
                    </div>

                    <div
                        id="asisten-catatan"
                        className="space-y-1.5 border-b bg-muted/50 px-4 py-2.5 text-xs text-muted-foreground"
                    >
                        <p className="flex items-start gap-2">
                            <Icon name="security-check" className="mt-px size-4" />
                            <span>{text(texts, 'notice')}</span>
                        </p>
                        {asisten.whatsappUrl && (
                            <a
                                href={asisten.whatsappUrl}
                                target="_blank"
                                rel="noopener"
                                className="inline-flex items-center gap-1.5 rounded-sm font-medium text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <Icon name="whatsapp" className="size-4" />
                                <span>{text(texts, 'askOnWhatsapp')}</span>
                                <span className="sr-only"> {text(texts, 'opensNewTab')}</span>
                            </a>
                        )}
                    </div>

                    <div ref={attachScroll} className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-4">
                        <div
                            role="log"
                            aria-live="polite"
                            aria-relevant="additions"
                            aria-label={text(texts, 'conversation')}
                            className="flex flex-col gap-3"
                        >
                            <AssistantRow picture={picture}>
                                <p className="sr-only">{text(texts, 'assistant')}:</p>
                                <p dir="auto">
                                    <bdi>{asisten.greeting}</bdi>
                                </p>
                            </AssistantRow>
                            {asisten.choices.length > 0 && (
                                <div
                                    role="group"
                                    aria-label={text(texts, 'quickChoices')}
                                    className="flex flex-wrap gap-2 ps-9"
                                >
                                    {asisten.choices.map((choice) =>
                                        choice.kind === 'answer' || !choice.url ? (
                                            <button
                                                key={choice.position}
                                                type="button"
                                                className={chip}
                                                disabled={state.busy}
                                                onClick={() =>
                                                    send({ pilihan: String(choice.position) }, { label: choice.label })
                                                }
                                            >
                                                <bdi>{choice.label}</bdi>
                                            </button>
                                        ) : (
                                            <a
                                                key={choice.position}
                                                href={choice.url}
                                                rel={choice.external ? 'nofollow noopener' : 'nofollow'}
                                                target={choice.external ? '_blank' : undefined}
                                                className={chip}
                                            >
                                                {choice.kind === 'whatsapp' && (
                                                    <Icon name="whatsapp" className="size-4" />
                                                )}
                                                <bdi>{choice.label}</bdi>
                                                {choice.external && (
                                                    <span className="sr-only"> {text(texts, 'opensNewTab')}</span>
                                                )}
                                            </a>
                                        ),
                                    )}
                                </div>
                            )}
                            <MessageList
                                items={state.items}
                                texts={texts}
                                picture={picture}
                                busy={state.busy}
                                onRetry={retry}
                                onAskAi={askAi}
                            />
                        </div>
                    </div>

                    <div role="status" className="px-4">
                        {state.busy && (
                            <p className="flex items-center gap-2 pb-2 text-xs text-muted-foreground">
                                <span className="flex gap-1" aria-hidden="true">
                                    {[0, 150, 300].map((delay) => (
                                        <span
                                            key={delay}
                                            className="size-1.5 rounded-full bg-current motion-safe:animate-bounce"
                                            style={{ animationDelay: `${delay}ms` }}
                                        />
                                    ))}
                                </span>
                                <span>{text(texts, 'loading')}</span>
                            </p>
                        )}
                    </div>

                    <form
                        noValidate
                        onSubmit={submit}
                        className="border-t px-3 pt-3 pb-[calc(0.5rem+env(safe-area-inset-bottom))] sm:pb-2"
                    >
                        <label htmlFor="asisten-masukan" className="sr-only">
                            {text(texts, 'inputLabel')}
                        </label>
                        <div className="flex items-end gap-2">
                            <textarea
                                ref={inputRef}
                                id="asisten-masukan"
                                name="pertanyaan"
                                rows={1}
                                maxLength={maxLength}
                                dir="auto"
                                autoComplete="off"
                                value={question}
                                placeholder={text(texts, 'placeholder')}
                                aria-describedby="asisten-sisa"
                                onChange={(event) => {
                                    setQuestion(event.target.value);
                                    resize(event.target);
                                }}
                                onKeyDown={(event) => {
                                    if (event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing) {
                                        event.preventDefault();
                                        submit();
                                    }
                                }}
                                className="max-h-32 min-h-11 flex-1 resize-none rounded-xl border border-input bg-background px-3 py-2.5 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:text-sm dark:bg-input/30"
                            />
                            <Button type="submit" size="icon" className="size-11 rounded-full" disabled={state.busy}>
                                <Icon name="arrow-right-01-round" className="size-5" flipRtl />
                                <span className="sr-only">{text(texts, 'send')}</span>
                            </Button>
                        </div>
                        <p id="asisten-sisa" aria-live="polite" className="min-h-4 pt-1 text-xs text-muted-foreground">
                            {left <= 40 ? text(texts, 'charsLeft').replace('{0}', String(left)) : ''}
                        </p>
                    </form>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}

/** Grows the box with its text up to 8rem (event handlers only). */
function resize(input: HTMLTextAreaElement | null, reset = false): void {
    if (!input) {
        return;
    }

    input.style.height = 'auto';

    if (!reset) {
        input.style.height = `${Math.min(input.scrollHeight, 128)}px`;
    }
}
