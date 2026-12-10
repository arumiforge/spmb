/**
 * Requests of the "Tanya Asisten" widget (D-110), as resources/js/asisten.js makes them for the PHP pages:
 * - GET startUrl (asisten/mulai) gives the CSRF token; it is fetched the first time the chat is used, so an
 *   ordinary page view starts no session.
 * - POST askUrl (asisten/tanya) as a form with the token (field and header); every answer carries the next
 *   token. A refused token (403) is fetched again once.
 * The token lives in this module, so it survives Inertia page visits.
 */

/** CSRF token as Widget::json() sends it. */
export interface CsrfToken {
    name: string;
    header: string;
    hash: string;
}

/** One answer of asisten/tanya (Modules\Asisten\Libraries\Assistant). */
export interface AsistenAnswer {
    ok?: boolean;
    type: string;
    title?: string;
    /** Safe HTML from the server (AnswerRenderer). */
    html?: string;
    /** Plain text. */
    message?: string;
    /** Painted picture of the "limit" answer (HTML); not shown in the React widget (no paintings, D-135). */
    image?: string;
    auto?: boolean;
    masked?: boolean;
    source?: { label: string; url: string };
    related?: Array<{ label: string; url: string }>;
    askAi?: boolean;
    retry?: boolean;
    handover?: { url: string; label: string; prominent: boolean; external: boolean };
    /** type "link": the page a quick choice opens. */
    url?: string;
    csrf?: CsrfToken;
}

export type AskParams = Record<string, string>;

export interface AsistenUrls {
    startUrl: string;
    askUrl: string;
}

let token: CsrfToken | null = null;

const headers = (): Record<string, string> => ({ 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' });

/** Whether a token was fetched (a session exists, so "start again" must tell the server). */
export function hasToken(): boolean {
    return token !== null;
}

/** Forgets the token (tests). */
export function resetToken(): void {
    token = null;
}

export async function fetchToken(startUrl: string): Promise<CsrfToken | null> {
    const response = await fetch(startUrl, { headers: headers(), credentials: 'same-origin' });
    const data = (await response.json()) as { csrf?: CsrfToken };
    token = data.csrf ?? null;

    return token;
}

/**
 * Posts a question, a quick choice or ulang=1. Answers with an error status (422 invalid, 429 slow) still
 * carry JSON with a message, so they resolve; only a missing JSON body (network, server error page) throws.
 */
export async function ask(urls: AsistenUrls, params: AskParams, retried = false): Promise<AsistenAnswer> {
    if (!token) {
        await fetchToken(urls.startUrl);
    }

    const body = new URLSearchParams(params);
    const extra = headers();

    if (token) {
        body.set(token.name, token.hash);
        extra[token.header] = token.hash;
    }

    const response = await fetch(urls.askUrl, { method: 'POST', body, headers: extra, credentials: 'same-origin' });
    let data: AsistenAnswer | null = null;

    try {
        data = (await response.json()) as AsistenAnswer;
    } catch {
        data = null;
    }

    if (data?.csrf) {
        token = data.csrf;
    }

    if (response.status === 403 && !retried) {
        token = null;

        return ask(urls, params, true);
    }

    if (!data) {
        throw new Error(`HTTP ${response.status}`);
    }

    return data;
}
