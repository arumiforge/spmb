/**
 * JSON calls of the public form (drafts API, lookups, uploads). Same-origin with the session cookie; Laravel's
 * XSRF-TOKEN cookie goes back as the X-XSRF-TOKEN header. Never called during render (SSR-safe).
 */

export interface ApiResult<T = unknown> {
    /** HTTP status; 0 when the network failed. */
    status: number;
    data: T | null;
}

/** Body of a 422 answer of the drafts API and the upload routes. */
export interface InvalidBody {
    message?: string;
    errors?: Record<string, string[]>;
}

/** The value of Laravel's XSRF-TOKEN cookie ('' outside the browser). */
export function xsrfToken(): string {
    if (typeof document === 'undefined') {
        return '';
    }

    const value = /(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1];

    return value ? decodeURIComponent(value) : '';
}

function headers(json: boolean): Record<string, string> {
    return {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': xsrfToken(),
        ...(json ? { 'Content-Type': 'application/json' } : {}),
    };
}

export async function requestJson<T = unknown>(
    method: 'GET' | 'POST' | 'PUT' | 'DELETE',
    url: string,
    body?: unknown,
    signal?: AbortSignal,
): Promise<ApiResult<T>> {
    try {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: headers(body !== undefined),
            body: body === undefined ? undefined : JSON.stringify(body),
            signal,
        });
        const text = await response.text();
        let data: T | null = null;

        try {
            data = text === '' ? null : (JSON.parse(text) as T);
        } catch {
            data = null;
        }

        return { status: response.status, data };
    } catch (error) {
        if (signal?.aborted) {
            throw error;
        }

        return { status: 0, data: null };
    }
}

/**
 * Sends one file as `file` (multipart) with upload progress (XMLHttpRequest: fetch reports no upload progress).
 * `onProgress` gets 0–100.
 */
export function uploadFile<T = unknown>(
    url: string,
    file: File,
    onProgress: (percent: number) => void,
): Promise<ApiResult<T>> {
    return new Promise((resolve) => {
        const xhr = new XMLHttpRequest();
        const body = new FormData();
        body.append('file', file);

        xhr.open('POST', url);
        xhr.withCredentials = true;
        Object.entries(headers(false)).forEach(([name, value]) => xhr.setRequestHeader(name, value));
        xhr.upload.onprogress = (event) => {
            if (event.lengthComputable && event.total > 0) {
                onProgress(Math.round((event.loaded / event.total) * 100));
            }
        };
        xhr.onload = () => {
            let data: T | null;

            try {
                data = xhr.responseText === '' ? null : (JSON.parse(xhr.responseText) as T);
            } catch {
                data = null;
            }

            resolve({ status: xhr.status, data });
        };
        xhr.onerror = () => resolve({ status: 0, data: null });
        xhr.send(body);
    });
}
