import { Link } from '@inertiajs/react';

import { useT } from '@/lib/i18n';

import type { Found } from './types';

/** The list to choose from when a search or number matches several people. */
export function FoundList({ found, preserveState = false }: { found: Found; preserveState?: boolean }) {
    const t = useT();

    return (
        <section aria-label={t('TesKehadiran.ui.findMany')} className="flex flex-col gap-2">
            <h3 className="text-sm font-medium">{t('TesKehadiran.ui.findMany')}</h3>
            <ul className="divide-y rounded-md border">
                {found.rows.map((row) => (
                    <li key={row.id}>
                        <Link
                            href={row.url}
                            preserveState={preserveState}
                            preserveScroll={preserveState}
                            className="flex min-h-12 flex-col justify-center gap-0.5 px-3 py-2 hover:bg-accent"
                        >
                            <span className="font-medium break-words">{row.name}</span>
                            <span className="text-sm text-muted-foreground">
                                {[row.number, row.note].filter(Boolean).join(' · ')}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
            {found.more && <p className="text-sm text-muted-foreground">{t('TesKehadiran.ui.findMore')}</p>}
        </section>
    );
}
