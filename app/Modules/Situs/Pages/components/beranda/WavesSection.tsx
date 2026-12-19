import type { SharedProps } from '@/types';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { Wave } from '../jadwal/types';
import { WaveCard } from '../jadwal/WaveCard';
import { HomeSection } from './HomeSection';

interface WavesSectionProps {
    title: string | null;
    waves: Wave[];
    locale: SharedProps['locale'];
    schedule: string | null;
    muted: boolean;
}

/** The waves of the current year as short cards, with a link to the full schedule. */
export function WavesSection({ title, waves, locale, schedule, muted }: WavesSectionProps) {
    const t = useT();

    if (waves.length === 0) {
        return null;
    }

    return (
        <HomeSection
            id="waves"
            title={title ?? t('SitusBeranda.waves.title')}
            intro={t('SitusBeranda.waves.intro')}
            muted={muted}
            action={
                schedule && (
                    <Button asChild variant="outline" className="h-11 self-start sm:self-auto">
                        <a href={schedule} data-testid="waves-schedule">
                            {t('SitusJadwal.actions.schedule')}
                            <Icon name="arrow-right-01-round" flipRtl className="size-4" />
                        </a>
                    </Button>
                )
            }
        >
            <ul className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                {waves.map((wave) => (
                    <li key={wave.id}>
                        <WaveCard wave={wave} locale={locale} />
                    </li>
                ))}
            </ul>
        </HomeSection>
    );
}
