import { StatusBadge } from '@/components/spmb';
import { useT } from '@/lib/i18n';

/** "Aktif" / "Tidak aktif", or the texts given (sessions say whether they take new participants). */
export function ActiveBadge({ active, on, off }: { active: boolean; on?: string; off?: string }) {
    const t = useT();

    return (
        <StatusBadge
            group="active"
            status={active ? 'active' : 'inactive'}
            label={active ? (on ?? t('TesJadwal.active')) : (off ?? t('TesJadwal.inactive'))}
            tone={active ? 'success' : 'neutral'}
        />
    );
}
