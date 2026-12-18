import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { Moment } from '../jadwal/Moment';
import { HomeSection } from './HomeSection';
import type { BerandaKeyDate } from './types';

const ICONS: Record<BerandaKeyDate['key'], IconName> = {
    opens: 'calendar-check-in-01',
    closes: 'time-04',
    announcement: 'megaphone-01',
    reregistration: 'note-edit',
};

/** The next few dates of the year (openings, closings, announcement, re-registration), soonest first. */
export function KeyDates({ title, dates, muted }: { title: string | null; dates: BerandaKeyDate[]; muted: boolean }) {
    const t = useT();

    if (dates.length === 0) {
        return null;
    }

    return (
        <HomeSection
            id="dates"
            title={title ?? t('SitusBeranda.dates.title')}
            intro={t('SitusBeranda.dates.intro')}
            muted={muted}
        >
            <ol className="grid gap-3 sm:grid-cols-2">
                {dates.map((date) => (
                    <li
                        key={`${date.key}-${date.wave}-${date.moment.iso}`}
                        className="flex items-start gap-3 rounded-xl border bg-card p-4"
                        data-testid="key-date"
                    >
                        <Icon name={ICONS[date.key]} className="mt-0.5 size-5 text-primary" />
                        <div className="flex flex-col gap-1">
                            <p className="font-medium">{t(`SitusBeranda.dates.${date.key}`, { wave: date.wave })}</p>
                            <p className="text-sm text-muted-foreground">
                                <Moment moment={date.moment} />
                            </p>
                        </div>
                    </li>
                ))}
            </ol>
        </HomeSection>
    );
}
