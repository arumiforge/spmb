import { EmptyState } from '@/components/spmb';
import { useT } from '@/lib/i18n';

/**
 * Empty state of the "Berkas" tab while the page has no `documents` prop. When the Berkas module sends one, the page
 * renders its panel in this tab instead (Detail.tsx, `documents`).
 */
export function DocumentsEmpty() {
    const t = useT();

    return (
        <EmptyState
            compact
            icon="file-01"
            title={t('PendaftaranStafDetail.ui.documents.emptyTitle')}
            description={t('PendaftaranStafDetail.ui.documents.emptyBody')}
        />
    );
}
