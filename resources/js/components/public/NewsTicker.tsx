import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { SiteChrome } from './types';

/** Small glyphs for the pause/play button (no Hugeicons key for them yet). */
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
 * "Berita singkat" under the navbar (shadcn studio announcement-banner, adapted; Situs module). One item at a
 * time, changing every `interval` ms; it stops on hover and focus and has a pause button (WCAG 2.2.2). With
 * reduced motion it does not change by itself. The server renders the first item, so the HTML is complete.
 */
export function NewsTicker({ ticker }: { ticker: NonNullable<SiteChrome['ticker']> }) {
    const t = useT();
    const [index, setIndex] = useState(0);
    const [paused, setPaused] = useState(false);
    const [hold, setHold] = useState(false);
    const count = ticker.items.length;

    useEffect(() => {
        if (count < 2 || paused || hold || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const timer = window.setInterval(() => setIndex((i) => (i + 1) % count), ticker.interval);

        return () => window.clearInterval(timer);
    }, [count, paused, hold, ticker.interval]);

    const item = ticker.items[index] ?? ticker.items[0];

    if (!item) {
        return null;
    }

    return (
        <section
            aria-label={t('Publik.news.region')}
            className="border-b bg-primary/5 print:hidden"
            onMouseEnter={() => setHold(true)}
            onMouseLeave={() => setHold(false)}
            onFocus={() => setHold(true)}
            onBlur={() => setHold(false)}
        >
            <div className="mx-auto flex max-w-7xl items-center gap-2 px-4 py-1.5 text-sm sm:gap-3 sm:px-6">
                <p className="inline-flex shrink-0 items-center gap-1.5 font-semibold text-primary">
                    <Icon name="megaphone-01" className="size-4" />
                    <span className="sr-only sm:not-sr-only">{t('Publik.news.label')}</span>
                </p>
                <div className="min-w-0 flex-1" aria-live={paused ? 'polite' : 'off'}>
                    {item.url ? (
                        <a
                            href={item.url}
                            target={item.external ? '_blank' : undefined}
                            rel={item.external ? 'noopener' : undefined}
                            className="inline-flex max-w-full items-center gap-1 rounded-sm underline decoration-primary/40 underline-offset-2 hover:decoration-current focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        >
                            <span className="line-clamp-3 sm:line-clamp-1">
                                <bdi>{item.text}</bdi>
                            </span>
                            <Icon
                                name={item.external ? 'link-01' : 'arrow-right-01-round'}
                                className="size-3.5"
                                flipRtl={!item.external}
                            />
                            {item.external && <span className="sr-only">{t('Publik.news.newTab')}</span>}
                        </a>
                    ) : (
                        <span className="line-clamp-3 sm:line-clamp-1">
                            <bdi>{item.text}</bdi>
                        </span>
                    )}
                </div>
                {count > 1 && (
                    <div className="flex shrink-0 items-center">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            className="max-sm:hidden"
                            onClick={() => setIndex((i) => (i - 1 + count) % count)}
                        >
                            <Icon name="arrow-left-01-round" flipRtl />
                            <span className="sr-only">{t('Publik.news.prev')}</span>
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            aria-pressed={paused}
                            onClick={() => setPaused((p) => !p)}
                        >
                            {paused ? <PlayGlyph /> : <PauseGlyph />}
                            <span className="sr-only">{paused ? t('Publik.news.play') : t('Publik.news.pause')}</span>
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            onClick={() => setIndex((i) => (i + 1) % count)}
                        >
                            <Icon name="arrow-right-01-round" flipRtl />
                            <span className="sr-only">{t('Publik.news.next')}</span>
                        </Button>
                    </div>
                )}
            </div>
        </section>
    );
}
