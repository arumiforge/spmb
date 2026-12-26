import { type AsistenAnswer, AsistenProblem, type Problem, requestAnswer } from './api';
import { maskPersonalData } from './mask';

/** What was sent, kept so it can be sent again. */
export type Ask = { type: 'question'; question: string; ai: boolean } | { type: 'choice'; id: string };

export type ChatItem =
    | { id: number; from: 'visitor'; text: string; masked: boolean }
    | { id: number; from: 'assistant'; ask: Ask; answer: AsistenAnswer; done: boolean }
    | { id: number; from: 'problem'; ask: Ask; problem: Problem };

export interface ChatState {
    items: ChatItem[];
    busy: boolean;
}

export interface ChatUrls {
    askUrl: string;
    choiceUrl: string;
}

const EMPTY: ChatState = { items: [], busy: false };

/**
 * The chat of this browser tab, in the page's memory only: it survives moving between pages without a reload and is
 * gone after a reload or "clear". Nothing is written to cookies or browser storage (children's data, shared devices).
 * This module is loaded with the panel, so it never runs on the server.
 */
let state = EMPTY;
let conversation: string | null = null;
let nextId = 1;
/** Counts the clears: an answer that arrives after a clear is dropped. */
let round = 0;

const listeners = new Set<() => void>();

function change(next: Partial<ChatState>): void {
    state = { ...state, ...next };
    listeners.forEach((listener) => listener());
}

function without(id: number): ChatItem[] {
    return state.items.filter((item) => item.id !== id);
}

async function send(urls: ChatUrls, ask: Ask): Promise<void> {
    const started = round;
    let item: ChatItem;

    change({ busy: true });

    try {
        const answer =
            ask.type === 'choice'
                ? await requestAnswer(urls.choiceUrl, { id: ask.id })
                : await requestAnswer(urls.askUrl, {
                      question: ask.question,
                      ...(conversation ? { conversation } : {}),
                      ...(ask.ai ? { ai: true } : {}),
                  });

        item = { id: nextId++, from: 'assistant', ask, answer, done: false };
    } catch (error) {
        const problem = error instanceof AsistenProblem ? error.problem : 'failed';

        item = { id: nextId++, from: 'problem', ask, problem };
    }

    if (started !== round) {
        return;
    }

    if (item.from === 'assistant' && item.answer.conversation) {
        conversation = item.answer.conversation;
    }

    change({ busy: false, items: [...state.items, item] });
}

export const chat = {
    get: (): ChatState => state,

    subscribe(listener: () => void): () => void {
        listeners.add(listener);

        return () => listeners.delete(listener);
    },

    /** Masks and sends a question. The visitor sees the masked text, so what is shown is what was sent. */
    ask(urls: ChatUrls, typed: string): Promise<void> {
        const { text, hidden } = maskPersonalData(typed);

        change({ items: [...state.items, { id: nextId++, from: 'visitor', text, masked: hidden }] });

        return send(urls, { type: 'question', question: text, ai: false });
    },

    /** A quick choice that is answered in the chat. */
    choose(urls: ChatUrls, choice: { id: string; label: string }): Promise<void> {
        change({ items: [...state.items, { id: nextId++, from: 'visitor', text: choice.label, masked: false }] });

        return send(urls, { type: 'choice', id: choice.id });
    },

    /** "Not this one": the same question again, now for the AI. */
    askAi(urls: ChatUrls, item: Extract<ChatItem, { from: 'assistant' }>): Promise<void> {
        change({ items: state.items.map((one) => (one.id === item.id ? { ...item, done: true } : one)) });

        return send(urls, item.ask.type === 'question' ? { ...item.ask, ai: true } : item.ask);
    },

    /** Sends the same thing again; the message about the problem goes away. */
    retry(urls: ChatUrls, item: Exclude<ChatItem, { from: 'visitor' }>): Promise<void> {
        change({ items: without(item.id) });

        return send(urls, item.ask);
    },

    clear(): void {
        round += 1;
        conversation = null;
        change(EMPTY);
    },
};
