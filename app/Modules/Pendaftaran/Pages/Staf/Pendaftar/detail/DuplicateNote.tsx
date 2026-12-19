import { Link } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { Duplicates } from './types';

/** A quiet note when another registration this year looks like the same child (D-243), with links to check. */
export function DuplicateNote({ duplicates }: { duplicates: Duplicates }) {
    const t = useT();

    if (duplicates.registrations.length === 0) {
        return null;
    }

    const matches = duplicates.matches.map((match) => t(`PendaftaranStafDetail.duplicates.match.${match}`)).join(', ');

    return (
        <aside
            aria-labelledby="duplicate-note-title"
            className="flex gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100"
            data-testid="duplicate-note"
        >
            <Icon name="information-circle" className="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <div className="flex min-w-0 flex-col gap-1">
                <h2 id="duplicate-note-title" className="font-semibold">
                    {t('PendaftaranStafDetail.ui.duplicates.title')}
                </h2>
                <p>{t('PendaftaranStafDetail.ui.duplicates.body', { matches })}</p>
                <ul className="flex flex-col gap-1">
                    {duplicates.registrations.map((other) => (
                        <li key={other.id}>
                            <Link href={other.url} className="font-medium underline underline-offset-4">
                                {other.name}
                            </Link>{' '}
                            <span className="text-amber-800 dark:text-amber-200">({other.number})</span>
                        </li>
                    ))}
                </ul>
            </div>
        </aside>
    );
}
