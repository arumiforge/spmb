import { Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import type { VisitorRange } from './types';

/** The range as links (so a range can be bookmarked and shared) and two dates for a range of one's own. */
export function RangeFilter({ url, range }: { url: string; range: VisitorRange }) {
    const t = useT();
    const [from, setFrom] = useState(range.fields.from);
    const [until, setUntil] = useState(range.fields.until);
    const invalid = range.error !== null;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(url, { rentang: 'pilih', dari: from, sampai: until }, { preserveScroll: true });
    };

    const dates = [
        { id: 'pengunjung-dari', name: 'dari', label: t('AnalitikAdmin.range.from'), value: from, set: setFrom },
        { id: 'pengunjung-sampai', name: 'sampai', label: t('AnalitikAdmin.range.until'), value: until, set: setUntil },
    ];

    return (
        <section
            aria-label={t('AnalitikAdmin.range.label')}
            data-testid="pengunjung-rentang"
            className="flex flex-col gap-4 rounded-xl border bg-card p-4"
        >
            <nav aria-label={t('AnalitikAdmin.range.label')}>
                <ul className="flex flex-wrap gap-2">
                    {range.presets.map((preset) => {
                        const active = !invalid && preset === range.key;

                        return (
                            <li key={preset}>
                                <Link
                                    href={`${url}?rentang=${preset}`}
                                    preserveScroll
                                    aria-current={active ? 'true' : undefined}
                                    className={cn(
                                        'inline-flex min-h-11 items-center rounded-md border px-4 text-sm font-medium outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                        active
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-input hover:bg-muted',
                                    )}
                                >
                                    {/^\d+$/.test(preset)
                                        ? t('AnalitikAdmin.range.days', [preset])
                                        : t('AnalitikAdmin.range.year')}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <form
                onSubmit={submit}
                aria-label={t('AnalitikAdmin.range.custom')}
                className="flex flex-col gap-3 sm:flex-row sm:items-end"
            >
                {dates.map((date) => (
                    <div key={date.id} className="flex min-w-0 flex-col gap-1.5 sm:w-44">
                        <label htmlFor={date.id} className="text-sm font-medium">
                            {date.label}
                        </label>
                        <Input
                            id={date.id}
                            name={date.name}
                            type="date"
                            required
                            max={range.today}
                            value={date.value}
                            onChange={(event) => date.set(event.target.value)}
                            aria-invalid={invalid ? true : undefined}
                            aria-describedby={invalid ? 'pengunjung-rentang-salah' : undefined}
                            className="h-11"
                        />
                    </div>
                ))}
                <Button type="submit" variant="outline" className="h-11">
                    {t('AnalitikAdmin.range.apply')}
                </Button>
            </form>

            {invalid && (
                <p id="pengunjung-rentang-salah" role="alert" className="text-sm text-destructive">
                    {range.error}
                </p>
            )}
            <p className="text-sm text-muted-foreground">{t('AnalitikAdmin.range.yearHint')}</p>
        </section>
    );
}
