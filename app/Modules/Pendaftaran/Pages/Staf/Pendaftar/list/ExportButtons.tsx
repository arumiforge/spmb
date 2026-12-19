import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { stateFromMeta, tableParams, type TableMeta } from '@/lib/table-query';

/**
 * Download buttons of Data Pendaftar (pendaftar.export, D-252): the file holds the rows of the current search and
 * filters, so the links carry the table's query without page and page size. Plain links: the server streams a file.
 */
export function ExportButtons({ meta, exportUrl }: { meta: TableMeta; exportUrl: string }) {
    const t = useT();
    const params = tableParams({ ...stateFromMeta(meta), page: 1, perPage: meta.defaultPerPage }, meta);
    const href = (format: 'xlsx' | 'csv') => {
        const query = new URLSearchParams(format === 'csv' ? [...params, ['format', 'csv']] : params).toString();

        return query === '' ? exportUrl : `${exportUrl}?${query}`;
    };

    return (
        <div className="flex flex-wrap gap-2" title={t('PendaftaranStafDaftar.export.hint')}>
            <Button variant="outline" asChild>
                <a href={href('xlsx')} download>
                    <Icon name="file-export" aria-hidden />
                    {t('PendaftaranStafDaftar.export.excel')}
                </a>
            </Button>
            <Button variant="outline" asChild>
                <a href={href('csv')} download>
                    <Icon name="download-04" aria-hidden />
                    {t('PendaftaranStafDaftar.export.csv')}
                </a>
            </Button>
        </div>
    );
}
