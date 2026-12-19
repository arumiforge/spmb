import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { WaveLinks } from './types';

/** "Daftar sekarang" (once R11's form exists) and "Lihat persyaratan" (while Situs is on) under the schedule. */
export function ScheduleActions({ links }: { links: WaveLinks }) {
    const t = useT();

    if (!links.register && !links.requirements) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap" data-testid="schedule-actions">
            {links.register && (
                <Button asChild size="lg" className="h-12 px-7 text-base">
                    <a href={links.register} data-testid="action-register">
                        <Icon name="user-add-01" className="size-5" />
                        {t('SitusJadwal.actions.register')}
                    </a>
                </Button>
            )}
            {links.requirements && (
                <Button asChild size="lg" variant="outline" className="h-12 px-6 text-base">
                    <a href={links.requirements} data-testid="action-requirements">
                        <Icon name="clipboard" className="size-5" />
                        {t('SitusJadwal.actions.requirements')}
                    </a>
                </Button>
            )}
        </div>
    );
}
