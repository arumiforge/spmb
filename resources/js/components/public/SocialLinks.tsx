import { Icon, type IconName } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import type { SocialLink } from './types';

const ICONS: Record<string, IconName> = {
    instagram: 'instagram',
    facebook: 'facebook-01',
    youtube: 'youtube',
    tiktok: 'tiktok',
    whatsapp: 'whatsapp',
};

/** The school's social media links (Identitas Sekolah), icons without a background (D-070). */
export function SocialLinks({
    links,
    label,
    className,
    linkClassName,
}: {
    links: SocialLink[];
    label: string;
    className?: string;
    linkClassName?: string;
}) {
    if (links.length === 0) {
        return null;
    }

    return (
        <ul className={cn('flex flex-wrap items-center gap-1', className)} aria-label={label}>
            {links.map((link) => (
                <li key={link.network}>
                    <a
                        href={link.url}
                        target="_blank"
                        rel="noopener"
                        title={link.label}
                        className={cn(
                            'inline-flex size-10 items-center justify-center rounded-md transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                            linkClassName,
                        )}
                    >
                        <Icon name={ICONS[link.network] ?? 'link-01'} className="size-5" label={link.label} />
                    </a>
                </li>
            ))}
        </ul>
    );
}
