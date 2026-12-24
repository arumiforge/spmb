import { Link } from '@inertiajs/react';

import { useT } from '@/lib/i18n';

import type { SettingLink } from './tampilan';

/** Where the rest of a public page comes from, with links to the settings the reader may open. */
export function RestOfPage({ text, links }: { text: string; links: SettingLink[] }) {
    const t = useT();

    return (
        <div className="grid gap-2 rounded-lg border bg-muted/50 p-3 text-sm">
            <p>{text}</p>
            {links.length > 0 ? (
                <p className="flex flex-wrap items-baseline gap-x-4 gap-y-2">
                    <span className="text-muted-foreground">{t('SitusTampilan.halaman.restLinks')}</span>
                    {links.map((link) => (
                        <Link
                            key={link.url}
                            href={link.url}
                            className="font-medium text-primary underline underline-offset-4"
                        >
                            {link.label}
                        </Link>
                    ))}
                </p>
            ) : (
                <p className="text-muted-foreground">{t('SitusTampilan.halaman.restOther')}</p>
            )}
        </div>
    );
}
