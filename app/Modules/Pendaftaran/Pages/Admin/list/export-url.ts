/**
 * Address of the Excel download for the list as it is now: the same year, filters, search and sort as the
 * current address, without the page and page size (the file holds every matching row).
 * `currentUrl` may be relative (Inertia's `page.url`).
 */
export function exportUrl(base: string, currentUrl: string): string {
    const current = new URL(currentUrl, 'http://localhost');
    const params = new URLSearchParams(
        [...current.searchParams.entries()].filter(([key]) => key !== 'page' && key !== 'per_page'),
    );
    const query = params.toString();

    return query === '' ? base : `${base}${base.includes('?') ? '&' : '?'}${query}`;
}
