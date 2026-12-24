import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';

import type { Applicant } from './types';

/** Name and registration number; the name opens the applicant's data for staff who may read it. */
export function ApplicantName({ row }: { row: Applicant }) {
    return (
        <span className="flex min-w-0 flex-col gap-0.5">
            {row.urls.detail ? (
                <Link
                    href={row.urls.detail}
                    className="font-medium wrap-break-word underline-offset-4 hover:underline focus-visible:underline"
                >
                    {row.name}
                </Link>
            ) : (
                <span className="font-medium wrap-break-word">{row.name}</span>
            )}
            <span className="text-xs font-normal break-all text-muted-foreground tabular-nums">{row.number}</span>
        </span>
    );
}

/** Opens the applicant's test schedule page. */
export function ScheduleLink({ row, seated }: { row: Applicant; seated: boolean }) {
    const t = useT();

    if (!row.urls.schedule) {
        return null;
    }

    return (
        <Button asChild size="sm" variant="outline">
            <Link
                href={row.urls.schedule}
                aria-label={t(seated ? 'TesPeserta.list.openScheduleFor' : 'TesPeserta.list.giveSeatFor', {
                    name: row.name,
                })}
            >
                {t(seated ? 'TesPeserta.list.openSchedule' : 'TesPeserta.list.giveSeat')}
            </Link>
        </Button>
    );
}
