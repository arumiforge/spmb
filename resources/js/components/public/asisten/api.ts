/** What the server answers (App\Modules\Asisten\Answers\Answer); `text` is Markdown. */
export interface AsistenAnswer {
    kind: 'choice' | 'qna' | 'ai' | 'ai_unknown' | 'none' | 'limit' | 'error';
    text: string;
    source: AnswerLink | null;
    related: AnswerLink[];
    canAskAi: boolean;
    showWhatsapp: boolean;
    masked: boolean;
    conversation: string | null;
}

export interface AnswerLink {
    title: string;
    url: string | null;
}

/** Why there is no answer: asked too fast, refused as too long, switched off meanwhile, or no connection. */
export type Problem = 'tooFast' | 'tooLong' | 'off' | 'failed';

export class AsistenProblem extends Error {
    constructor(public readonly problem: Problem) {
        super(problem);
    }
}

/** An AI answer may take a while; after this the visitor gets "try again" instead of an endless wait. */
const TIMEOUT_MS = 60_000;

const PROBLEMS: Record<number, Problem> = { 404: 'off', 422: 'tooLong', 429: 'tooFast' };

function request(url: string, body: object, init: RequestInit = {}): Promise<Response> {
    return fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
        ...init,
    });
}

/** Sends a question or a quick choice. The endpoints keep no session, so there is no CSRF token. */
export async function requestAnswer(url: string, body: object): Promise<AsistenAnswer> {
    let response: Response;

    try {
        response = await request(url, body, { signal: AbortSignal.timeout(TIMEOUT_MS) });
    } catch {
        throw new AsistenProblem('failed');
    }

    if (!response.ok) {
        throw new AsistenProblem(PROBLEMS[response.status] ?? 'failed');
    }

    try {
        return (await response.json()) as AsistenAnswer;
    } catch {
        throw new AsistenProblem('failed');
    }
}

/** Counts a tap on a choice that opens a page or WhatsApp; it survives leaving the page and never gets in the way. */
export function countChoice(url: string, id: string): void {
    void request(url, { id }, { keepalive: true }).catch(() => undefined);
}
