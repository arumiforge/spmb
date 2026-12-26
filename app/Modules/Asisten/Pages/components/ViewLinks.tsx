import { Link, usePage } from '@inertiajs/react';

import { cn } from '@/lib/utils';

export interface ViewLinksProps {
    /** What the links choose, for screen readers. */
    label: string;
    /** URL parameter; the other parameters stay, only the page of the table starts again. */
    name: string;
    value: string;
    options: { value: string; label: string }[];
}

/** One choice of a view as links, so it can be shared, bookmarked and used without a form. */
export function ViewLinks({ label, name, value, options }: ViewLinksProps) {
    const { url } = usePage();
    const [path, query = ''] = url.split('?');

    const target = (option: string) => {
        const params = new URLSearchParams(query);
        params.set(name, option);
        params.delete('page');

        return `${path}?${params.toString()}`;
    };

    return (
        <nav aria-label={label}>
            <ul className="flex flex-wrap gap-2">
                {options.map((option) => (
                    <li key={option.value}>
                        <Link
                            href={target(option.value)}
                            preserveScroll
                            aria-current={option.value === value ? 'true' : undefined}
                            className={cn(
                                'inline-flex min-h-11 items-center rounded-md border px-4 text-sm font-medium outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                option.value === value
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-input hover:bg-muted',
                            )}
                        >
                            {option.label}
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
