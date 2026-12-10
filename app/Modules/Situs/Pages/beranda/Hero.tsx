import { usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { heroGuideLink } from '../situs/logic';
import { RegistrationNotice } from '../situs/RegistrationNotice';
import type { BerandaProps } from '../situs/types';
import { HeroSlides } from './HeroSlides';

/**
 * Home hero: the school's name (the page's h1), the tagline and slogan, the intro for the registration state,
 * the state notice and the main actions. The visual side shows the school's own photos, or its logo on a soft
 * brand-tinted panel; nothing heavy otherwise, so the first paint stays light (Lighthouse mobile ≥ 85).
 */
export function Hero() {
    const { school, site, hero, links } = usePage<BerandaProps>().props;
    const t = useT();
    const third = heroGuideLink(links);
    const visual = hero.slides.length > 0 || Boolean(school.logo);

    return (
        <section aria-labelledby="beranda-title" data-testid="hero" className="border-b bg-primary/[0.03]">
            <div
                className={cn(
                    'mx-auto grid max-w-7xl items-center gap-10 px-4 py-10 sm:px-6 sm:py-14 lg:py-20',
                    visual && 'lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-14',
                )}
            >
                <div className={cn('flex flex-col gap-5', !visual && 'mx-auto max-w-3xl items-center text-center')}>
                    <div className="flex flex-col gap-3">
                        <h1
                            id="beranda-title"
                            className="text-3xl font-bold tracking-tight text-balance sm:text-4xl lg:text-5xl"
                        >
                            <bdi>{school.name}</bdi>
                        </h1>
                        {site.tagline && (
                            <p className="text-lg font-semibold text-primary sm:text-xl">
                                <bdi>{site.tagline}</bdi>
                            </p>
                        )}
                        {site.motto && (
                            <p className="text-muted-foreground italic" data-testid="hero-motto">
                                <bdi>{site.motto}</bdi>
                            </p>
                        )}
                    </div>
                    {hero.intro && <p className="max-w-2xl text-base sm:text-lg">{hero.intro}</p>}
                    {hero.banner && <RegistrationNotice banner={hero.banner} className="w-full max-w-2xl" />}
                    <div
                        className={cn(
                            'flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center',
                            !visual && 'sm:justify-center',
                        )}
                    >
                        {links.register && (
                            <Button asChild size="lg" className="h-12 px-7 text-base" data-testid="hero-register">
                                <a href={links.register}>
                                    <Icon name="user-add-01" className="size-5" />
                                    {t('SitusPublik.common.register')}
                                </a>
                            </Button>
                        )}
                        {links.checkStatus && (
                            <Button asChild size="lg" variant="outline" className="h-12 px-6 text-base">
                                <a href={links.checkStatus} data-testid="hero-check-status">
                                    <Icon name="search" className="size-5" />
                                    {t('SitusPublik.common.checkStatus')}
                                </a>
                            </Button>
                        )}
                        {third && (
                            <Button
                                asChild
                                size="lg"
                                variant={links.register || links.checkStatus ? 'ghost' : 'default'}
                                className="h-12 px-6 text-base"
                            >
                                <a href={third.url} data-testid={`hero-${third.kind}`}>
                                    <Icon
                                        name={third.kind === 'guide' ? 'book-open-01' : 'clipboard'}
                                        className="size-5"
                                    />
                                    {third.kind === 'guide'
                                        ? t('SitusPublik.common.readGuide')
                                        : t('SitusPublik.common.seeRequirements')}
                                </a>
                            </Button>
                        )}
                    </div>
                </div>

                {hero.slides.length > 0 ? (
                    <HeroSlides slides={hero.slides} />
                ) : (
                    school.logo && (
                        <div
                            data-testid="hero-logo"
                            className="grid aspect-[4/3] w-full place-items-center rounded-2xl bg-gradient-to-br from-primary/10 via-primary/5 to-transparent max-lg:hidden"
                        >
                            <img
                                src={school.logo}
                                alt=""
                                width={240}
                                height={240}
                                className="size-40 object-contain sm:size-48 lg:size-56"
                            />
                        </div>
                    )
                )}
            </div>
        </section>
    );
}
