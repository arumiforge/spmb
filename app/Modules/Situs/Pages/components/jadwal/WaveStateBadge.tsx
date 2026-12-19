import { StatusBadge } from '@/components/spmb/StatusBadge';
import type { StatusTone } from '@/components/spmb/status';
import { useT } from '@/lib/i18n';

import type { Wave } from './types';

const TONES: Record<Wave['state'], StatusTone> = {
    upcoming: 'info',
    open: 'success',
    closed: 'warning',
    finished: 'neutral',
};

/** State of a wave (SitusJadwal.state.*): open is green, coming blue, closed amber, finished grey. */
export function WaveStateBadge({ state }: { state: Wave['state'] }) {
    const t = useT();

    return (
        <StatusBadge
            group="wave"
            status={state}
            label={t(`SitusJadwal.state.${state}`)}
            tone={TONES[state]}
            data-testid="wave-state"
        />
    );
}
