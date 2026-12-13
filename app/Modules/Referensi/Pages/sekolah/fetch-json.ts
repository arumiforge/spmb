export type JsonResult<T> = { ok: true; data: T } | { ok: false; status: number };

/** GET a JSON lookup (school or region search); 429 means "too many searches, wait a moment". */
export async function fetchJson<T>(url: string, signal?: AbortSignal): Promise<JsonResult<T>> {
    const response = await fetch(url, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal,
    });

    if (!response.ok) {
        return { ok: false, status: response.status };
    }

    return { ok: true, data: (await response.json()) as T };
}

/** `url` with `name=value` added to its query string. */
export function withQuery(url: string, name: string, value: string): string {
    return `${url}${url.includes('?') ? '&' : '?'}${encodeURIComponent(name)}=${encodeURIComponent(value)}`;
}
