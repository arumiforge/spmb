/**
 * Small fetch helpers of the registration form: uploads, the SD/MI search and the region list. Browser only
 * (called from event handlers and effects, never during render).
 */

/** The XSRF-TOKEN cookie (set by App\Libraries\Inertia\Factory), decoded; '' when missing. */
export function xsrfToken(cookie: string): string {
    for (const part of cookie.split(';')) {
        const [name, ...rest] = part.trim().split('=');
        if (name === 'XSRF-TOKEN') {
            try {
                return decodeURIComponent(rest.join('='));
            } catch {
                return rest.join('=');
            }
        }
    }

    return '';
}

function headers(): Record<string, string> {
    const token = typeof document === 'undefined' ? '' : xsrfToken(document.cookie);

    return {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(token ? { 'X-XSRF-TOKEN': token } : {}),
    };
}

export type PostResult<T> = { ok: true; data: T } | { ok: false; status: number; message: string | null };

async function readMessage(response: Response): Promise<string | null> {
    try {
        const body = (await response.json()) as { message?: unknown } | null;

        return body && typeof body.message === 'string' && body.message.trim() !== '' ? body.message : null;
    } catch {
        return null;
    }
}

/** POST multipart form data with the CSRF header; a JSON `message` comes back on failure. */
export async function postForm<T>(url: string, body: FormData): Promise<PostResult<T>> {
    let response: Response;
    try {
        response = await fetch(url, { method: 'POST', body, headers: headers(), credentials: 'same-origin' });
    } catch {
        return { ok: false, status: 0, message: null };
    }
    if (!response.ok) {
        return { ok: false, status: response.status, message: await readMessage(response) };
    }
    try {
        return { ok: true, data: (await response.json()) as T };
    } catch {
        return { ok: false, status: response.status, message: null };
    }
}

export type GetResult<T> = { ok: true; data: T } | { ok: false; status: number };

/** GET JSON; aborted requests reject with the AbortError so callers can ignore them. */
export async function getJson<T>(url: string, signal?: AbortSignal): Promise<GetResult<T>> {
    const response = await fetch(url, { headers: headers(), credentials: 'same-origin', signal });
    if (!response.ok) {
        return { ok: false, status: response.status };
    }

    return { ok: true, data: (await response.json()) as T };
}

/** Adds a query parameter to an address that may already have one. */
export function withQuery(url: string, name: string, value: string): string {
    return `${url}${url.includes('?') ? '&' : '?'}${encodeURIComponent(name)}=${encodeURIComponent(value)}`;
}
