/**
 * The list address for the address the page shows now: `sekolah/tambah?q=…` and `sekolah/<id>/ubah` become
 * `sekolah?q=…`, keeping the table's search, filters and page. Null when the page already is the list.
 */
export function listUrl(current: string, index: string): string | null {
    const [path, query] = current.split('?', 2);
    const list = new URL(index, 'http://localhost').pathname;

    return path === list ? null : list + (query ? `?${query}` : '');
}
