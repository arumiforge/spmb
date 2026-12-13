/**
 * The current address with `dari` / `sampai` replaced (empty removes them) and the page reset, keeping the
 * table's search and filters. `currentUrl` may be relative (Inertia's `page.url`).
 */
export function rangeUrl(currentUrl: string, range: { dari: string; sampai: string }): string {
    const url = new URL(currentUrl, 'http://localhost');
    url.searchParams.delete('page');

    for (const key of ['dari', 'sampai'] as const) {
        if (range[key]) {
            url.searchParams.set(key, range[key]);
        } else {
            url.searchParams.delete(key);
        }
    }

    const search = url.searchParams.toString();

    return `${url.pathname}${search ? `?${search}` : ''}`;
}
