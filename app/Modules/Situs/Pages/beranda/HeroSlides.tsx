import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { nextIndex } from '../situs/logic';
import { textOr, useReducedMotion } from '../situs/text';

/** Milliseconds between two photos. */
export const SLIDE_INTERVAL = 6000;

function PauseGlyph() {
    return (
        <svg viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" className="size-4">
            <rect x="6" y="5" width="4" height="14" rx="1" />
            <rect x="14" y="5" width="4" height="14" rx="1" />
        </svg>
    );
}

function PlayGlyph() {
    return (
        <svg
            viewBox="0 0 24 24"
            width="1em"
            height="1em"
            fill="currentColor"
            aria-hidden="true"
            className="size-4 rtl:-scale-x-100"
        >
            <path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z" />
        </svg>
    );
}

/**
 * The school's own hero photos (Identitas Sekolah) as a simple slideshow: a fixed 4:3 frame (no layout shift),
 * the first photo loaded eagerly with high priority and the others lazily. It moves on by itself every few
 * seconds, stops on hover and focus, has a pause button (WCAG 2.2.2) and dots, and does not move by itself under
 * reduced motion or in a hidden tab. The server renders the first photo.
 */
export function HeroSlides({ slides }: { slides: { src: string; alt: string }[] }) {
    const t = useT();
    const reduced = useReducedMotion();
    const [index, setIndex] = useState(0);
    const [paused, setPaused] = useState(false);
    const [hold, setHold] = useState(false);
    const count = slides.length;
    const moving = count > 1 && !paused && !hold && !reduced;

    useEffect(() => {
        if (!moving) {
            return;
        }

        const timer = window.setInterval(() => {
            if (!document.hidden) {
                setIndex((i) => nextIndex(i, count));
            }
        }, SLIDE_INTERVAL);

        return () => window.clearInterval(timer);
    }, [moving, count]);

    return (
        <section
            aria-roledescription="carousel"
            aria-label={t('SitusPublik.home.slidesLabel')}
            data-testid="hero-slides"
            className="relative aspect-[4/3] w-full overflow-hidden rounded-2xl bg-muted shadow-sm"
            onMouseEnter={() => setHold(true)}
            onMouseLeave={() => setHold(false)}
            onFocus={() => setHold(true)}
            onBlur={() => setHold(false)}
        >
            {slides.map((slide, i) => (
                <div
                    key={slide.src}
                    role={count > 1 ? 'group' : undefined}
                    aria-roledescription={count > 1 ? 'slide' : undefined}
                    aria-label={count > 1 ? `${i + 1} / ${count}` : undefined}
                    aria-hidden={i !== index ? true : undefined}
                    className={cn(
                        'absolute inset-0 transition-opacity duration-700 motion-reduce:transition-none',
                        i === index ? 'opacity-100' : 'pointer-events-none opacity-0',
                    )}
                >
                    <img
                        src={slide.src}
                        alt={slide.alt}
                        width={1200}
                        height={900}
                        loading={i === 0 ? 'eager' : 'lazy'}
                        fetchPriority={i === 0 ? 'high' : undefined}
                        decoding={i === 0 ? 'sync' : 'async'}
                        className="size-full object-cover"
                    />
                </div>
            ))}
            {count > 1 && (
                <div className="absolute inset-x-0 bottom-0 flex items-center justify-between gap-2 bg-gradient-to-t from-black/50 to-transparent px-3 pt-8 pb-2">
                    <div className="flex items-center gap-0.5">
                        {slides.map((slide, i) => (
                            <button
                                key={slide.src}
                                type="button"
                                aria-current={i === index ? 'true' : undefined}
                                onClick={() => setIndex(i)}
                                className="group grid size-8 place-items-center rounded-full focus-visible:ring-[3px] focus-visible:ring-white/70 focus-visible:outline-none"
                            >
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'block h-2 rounded-full bg-white transition-all motion-reduce:transition-none',
                                        i === index ? 'w-5' : 'w-2 opacity-60 group-hover:opacity-90',
                                    )}
                                />
                                <span className="sr-only">
                                    {textOr(t, 'SitusPublik.home.slideShow', 'Tampilkan foto {0}', [i + 1])}
                                </span>
                            </button>
                        ))}
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        aria-pressed={paused}
                        onClick={() => setPaused((p) => !p)}
                        className="text-white hover:bg-white/20 hover:text-white"
                        data-testid="hero-slides-pause"
                    >
                        {paused ? <PlayGlyph /> : <PauseGlyph />}
                        <span className="sr-only">
                            {paused
                                ? textOr(t, 'SitusPublik.home.slidesPlay', 'Putar pergantian foto')
                                : textOr(t, 'SitusPublik.home.slidesPause', 'Hentikan pergantian foto')}
                        </span>
                    </Button>
                </div>
            )}
        </section>
    );
}
