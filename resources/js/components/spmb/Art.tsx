import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

import { isSafeSvg, placeholderSvg } from './art-svg';

const sizes = {
    xs: 'w-16',
    sm: 'w-28',
    md: 'w-44',
    lg: 'w-64',
    xl: 'w-96',
    full: 'w-full',
} as const;

export type ArtSize = keyof typeof sizes;

export interface ArtProps extends Omit<ComponentProps<'span'>, 'children' | 'dangerouslySetInnerHTML'> {
    /**
     * The SVG markup, imported at build time with Vite: `import kosong from '@/../img/art/kosong.svg?raw'`.
     * Never pass text from the server, the database or a user: the markup is inserted as is (D-141).
     * Defaults to the neutral placeholder block.
     */
    svg?: string;
    /** Width class; the height follows the viewBox. */
    size?: ArtSize;
    /** Accessible description; without it the art is decorative and hidden from screen readers. */
    label?: string;
}

/**
 * Isometric art inlined as SVG so the `--art-*` tokens in resources/css/art.css recolour it for the school's
 * brand and the dark theme (D-141). An `<img>` cannot be recoloured.
 */
export function Art({ svg = placeholderSvg, size = 'md', label, className, ...props }: ArtProps) {
    if (!isSafeSvg(svg)) {
        if (import.meta.env.DEV) {
            console.warn('Art: the SVG was rejected; import art files with ?raw only.');
        }

        return null;
    }

    return (
        <span
            data-slot="art"
            className={cn('inline-block shrink-0 [&>svg]:block [&>svg]:h-auto [&>svg]:w-full', sizes[size], className)}
            role={label ? 'img' : undefined}
            aria-label={label}
            aria-hidden={label ? undefined : true}
            dangerouslySetInnerHTML={{ __html: svg }}
            {...props}
        />
    );
}
