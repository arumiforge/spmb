import type { SVGProps } from 'react';

import { cn } from '@/lib/utils';

import { icons, type IconName } from './icons.generated';

export type { IconName };

export interface IconProps extends Omit<SVGProps<SVGSVGElement>, 'name'> {
    /** Key in resources/icons.json ("hugeicons"): the name, plus ":<style>" for styles other than Rounded Stroke. */
    name: IconName;
    /** Accessible name; without it the icon is decorative and hidden from screen readers. */
    label?: string;
    /** Mirror in right-to-left languages (arrows, chevrons), D-109. */
    flipRtl?: boolean;
}

/** Hugeicons icon in the current text colour, 1em by default (size it with size-* classes). */
export function Icon({ name, label, flipRtl = false, className, ...props }: IconProps) {
    const icon = icons[name];

    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox={icon.viewBox}
            fill="none"
            width="1em"
            height="1em"
            data-icon={name}
            className={cn('shrink-0', flipRtl && 'rtl:-scale-x-100', className)}
            role={label ? 'img' : undefined}
            aria-label={label}
            aria-hidden={label ? undefined : true}
            focusable="false"
            {...props}
        >
            {icon.body}
        </svg>
    );
}
