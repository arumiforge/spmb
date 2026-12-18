import { usePage } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { rememberLanguage } from './language-memory';

type Variant = 'bar' | 'menu' | 'footer';

const STYLES: Record<Variant, { link: string; current: string }> = {
    bar: {
        link: 'rounded-md px-2 py-1 text-primary-foreground/85 hover:text-primary-foreground hover:underline',
        current: 'rounded-md bg-primary-foreground/15 px-2 py-1 font-semibold text-primary-foreground',
    },
    menu: {
        link: 'inline-flex min-h-11 items-center rounded-md px-3 hover:bg-accent',
        current: 'inline-flex min-h-11 items-center rounded-md bg-accent px-3 font-semibold',
    },
    footer: {
        link: 'inline-flex min-h-9 items-center rounded-md px-2 text-muted-foreground hover:text-foreground hover:underline',
        current: 'inline-flex min-h-9 items-center rounded-md px-2 font-semibold text-foreground',
    },
};

/**
 * "ID · EN · العربية" (D-109). Plain links to this page in each language, never a redirect: a full page load
 * renders it in that language, and the browser remembers the choice for the "Lanjutkan dalam bahasa …" offer.
 * Hidden when only Indonesian is switched on.
 */
export function LanguageSwitcher({ variant = 'footer', className }: { variant?: Variant; className?: string }) {
    const { languages, locale } = usePage<SharedProps>().props;
    const t = useT();
    const style = STYLES[variant];

    if (languages.length < 2) {
        return null;
    }

    return (
        <nav aria-label={t('App.languageLabel')} className={className}>
            <ul className="flex flex-wrap items-center gap-1 text-sm">
                {variant !== 'bar' && (
                    <li className="me-1 text-muted-foreground">
                        <Icon name="globe" className="size-4" />
                    </li>
                )}
                {languages.map((language) => (
                    <li key={language.code}>
                        {language.code === locale ? (
                            <span className={style.current} aria-current="true" lang={language.code} dir={language.dir}>
                                <span className="sr-only">{language.name}</span>
                                <span aria-hidden="true">{language.label}</span>
                            </span>
                        ) : (
                            <a
                                href={language.url}
                                hrefLang={language.code}
                                lang={language.code}
                                dir={language.dir}
                                onClick={() => rememberLanguage(language.code)}
                                className={cn(
                                    style.link,
                                    'focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                )}
                            >
                                <span className="sr-only">{language.name}</span>
                                <span aria-hidden="true">{language.label}</span>
                            </a>
                        )}
                    </li>
                ))}
            </ul>
        </nav>
    );
}
