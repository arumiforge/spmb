import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { Wave, WaveLinks } from '../jadwal/types';
import type { BerandaHero } from './types';

interface HeroProps {
    hero: BerandaHero;
    waves: Wave[];
    academicYear: string | null;
    links: WaveLinks;
}

/**
 * The top of the home page: school name, tagline and motto, the state of registration and the calls to action, next
 * to the first branding photo (eager, high priority: it is the largest paint) or a logo panel in the brand colour.
 */
export function Hero({ hero, waves, academicYear, links }: HeroProps) {
    const t = useT();
    const open = waves.find((wave) => wave.state === 'open');
    const upcoming = waves.find((wave) => wave.state === 'upcoming');
    const notice = open
        ? t('SitusBeranda.notice.open', { wave: open.name, date: open.closes.date })
        : upcoming
          ? t('SitusBeranda.notice.upcoming', { wave: upcoming.name, date: upcoming.opens.date })
          : null;

    return (
        <section className="mx-auto grid max-w-7xl items-center gap-8 px-4 py-8 sm:px-6 sm:py-12 lg:grid-cols-2 lg:gap-12">
            <div className="flex flex-col gap-5">
                {academicYear && (
                    <p className="text-sm font-semibold text-primary" data-testid="hero-year">
                        {t('SitusJadwal.year', { year: academicYear })}
                    </p>
                )}
                <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-5xl">
                    <bdi>{hero.name}</bdi>
                </h1>
                {hero.tagline && (
                    <p className="text-lg text-muted-foreground sm:text-xl" dir="auto" data-testid="hero-tagline">
                        {hero.tagline}
                    </p>
                )}
                {hero.motto && (
                    <p className="text-sm font-medium text-foreground/80 italic" dir="auto" data-testid="hero-motto">
                        {hero.motto}
                    </p>
                )}
                {notice && (
                    <p
                        className="flex items-start gap-2 rounded-lg border border-primary/30 bg-primary/5 p-3 text-sm"
                        data-testid="hero-notice"
                    >
                        <Icon name="megaphone-01" className="mt-0.5 size-4 text-primary" />
                        <span>{notice}</span>
                    </p>
                )}
                <HeroActions links={links} />
            </div>
            <HeroArt hero={hero} />
        </section>
    );
}

/** "Daftar sekarang" once the registration form exists (R11); until then the requirements and the schedule. */
function HeroActions({ links }: { links: WaveLinks }) {
    const t = useT();
    const secondary: Array<'requirements' | 'schedule'> = links.register ? ['schedule'] : ['requirements', 'schedule'];
    const items = secondary.filter((key) => links[key] !== null);

    if (!links.register && items.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap" data-testid="hero-actions">
            {links.register && (
                <Button asChild size="lg" className="h-12 px-7 text-base">
                    <a href={links.register} data-testid="cta-register">
                        <Icon name="user-add-01" className="size-5" />
                        {t('SitusJadwal.actions.register')}
                    </a>
                </Button>
            )}
            {items.map((key, index) => (
                <Button
                    key={key}
                    asChild
                    size="lg"
                    variant={links.register || index > 0 ? 'outline' : 'default'}
                    className="h-12 px-6 text-base"
                >
                    <a href={links[key] ?? ''} data-testid={`cta-${key}`}>
                        <Icon name={key === 'requirements' ? 'clipboard' : 'calendar-03'} className="size-5" />
                        {t(`SitusJadwal.actions.${key}`)}
                    </a>
                </Button>
            ))}
        </div>
    );
}

function HeroArt({ hero }: { hero: BerandaHero }) {
    const t = useT();

    if (hero.photo) {
        return (
            <img
                src={hero.photo.src}
                width={hero.photo.width}
                height={hero.photo.height}
                sizes="(min-width: 1024px) 50vw, 100vw"
                alt={t('SitusBeranda.photoAlt', { school: hero.name })}
                loading="eager"
                fetchPriority="high"
                decoding="async"
                className="aspect-[3/2] w-full rounded-2xl object-cover shadow-sm"
                data-testid="hero-photo"
            />
        );
    }

    return (
        <div
            className="flex aspect-[3/2] w-full items-center justify-center rounded-2xl bg-primary text-primary-foreground"
            data-testid="hero-logo-panel"
        >
            {hero.logo ? (
                <img
                    src={hero.logo}
                    width={192}
                    height={192}
                    alt={t('SitusBeranda.logoAlt', { school: hero.name })}
                    loading="eager"
                    fetchPriority="high"
                    decoding="async"
                    className="size-32 rounded-2xl bg-white object-contain p-3 sm:size-48"
                />
            ) : (
                <Icon name="school" className="size-24 sm:size-32" />
            )}
        </div>
    );
}
