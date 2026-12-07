import { usePage } from '@inertiajs/react';
import type { ComponentProps } from 'react';

import { Badge } from '@/components/ui/badge';
import { translate } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { statusTone, type StatusTone } from './status';

const toneClasses: Record<StatusTone, string> = {
    neutral: 'border-border bg-muted text-muted-foreground',
    info: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200',
    success:
        'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    warning: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200',
    danger: 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200',
};

export interface StatusBadgeProps extends Omit<ComponentProps<'span'>, 'children'> {
    /** Group in Status.php: applicant, documents, document, method, test, gender. */
    group: string;
    /** Status code as stored (e.g. "to_follow"). */
    status: string;
    /** Label to use when the `Status` translations are not loaded; defaults to the code itself. */
    label?: string;
    /** Overrides the tone of the map. */
    tone?: StatusTone;
}

/** Coloured label for a status code: `<StatusBadge group="document" status="valid" />`. */
export function StatusBadge({ group, status, label, tone, className, ...props }: StatusBadgeProps) {
    const { t } = usePage<SharedProps>().props;
    const key = `Status.${group}.${status}`;
    const translated = t ? translate(t, key) : key;
    const text = translated !== key ? translated : (label ?? status);
    const resolved = tone ?? statusTone(group, status);

    return (
        <Badge
            variant="outline"
            data-tone={resolved}
            data-status={status}
            className={cn(toneClasses[resolved], className)}
            {...props}
        >
            {text}
        </Badge>
    );
}
