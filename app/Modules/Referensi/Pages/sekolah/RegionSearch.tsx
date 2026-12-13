import { useEffect, useId, useState, type KeyboardEvent } from 'react';
import { useFormContext, type FieldValues, type Path, type PathValue } from 'react-hook-form';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { fetchJson, withQuery } from './fetch-json';
import type { RegionHit } from './types';

const DELAY = 300;
const MIN = 2;

type Level = 'province' | 'regency' | 'district' | 'village';

/**
 * Region search of the school forms (D-111): type a district or village, pick it, and the place fields
 * (province, regency, district and, when on the form, village) are filled with the official names from
 * GET /wilayah/cari. The fields stay editable; nothing but their text is posted (ref_sekolah stores names).
 */
export function RegionSearch<T extends FieldValues>({
    url,
    fields,
    className = '',
}: {
    url: string;
    fields: Level[];
    /** Extra classes of the wrapper, e.g. a column span inside the form's grid. */
    className?: string;
}) {
    const t = useT();
    const { setValue } = useFormContext<T>();
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<RegionHit[]>([]);
    const [status, setStatus] = useState<'idle' | 'searching' | 'done' | 'failed'>('idle');
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);
    const [chosen, setChosen] = useState('');
    const id = useId();
    const listId = `${id}-list`;
    const term = query.trim();

    useEffect(() => {
        if (term.length < MIN) {
            return;
        }
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setStatus('searching');
            fetchJson<RegionHit[]>(withQuery(url, 'q', term), controller.signal)
                .then((result) => {
                    const items = result.ok && Array.isArray(result.data) ? result.data : [];
                    setResults(items);
                    setStatus(result.ok ? 'done' : 'failed');
                    setActive(items.length > 0 ? 0 : -1);
                    setOpen(items.length > 0);
                })
                .catch((problem: unknown) => {
                    if ((problem as { name?: string })?.name !== 'AbortError') {
                        setStatus('failed');
                    }
                });
        }, DELAY);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [term, url]);

    const pick = (hit: RegionHit) => {
        for (const level of fields) {
            setValue(level as Path<T>, (hit.names[level] ?? '') as PathValue<T, Path<T>>, {
                shouldDirty: true,
                shouldValidate: true,
            });
        }
        setChosen(hit.path);
        setQuery('');
        setResults([]);
        setStatus('idle');
        setOpen(false);
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'ArrowDown' && results.length > 0) {
            event.preventDefault();
            setOpen(true);
            setActive((index) => (index + 1) % results.length);
        } else if (event.key === 'ArrowUp' && results.length > 0) {
            event.preventDefault();
            setOpen(true);
            setActive((index) => (index <= 0 ? results.length - 1 : index - 1));
        } else if (event.key === 'Enter' && open && results[active]) {
            event.preventDefault();
            pick(results[active]);
        } else if (event.key === 'Escape' && open) {
            event.preventDefault();
            setOpen(false);
        }
    };

    const expanded = open && results.length > 0 && term.length >= MIN;
    const statusText =
        term.length < MIN
            ? chosen && t('Referensi.regionFilled', [chosen])
            : status === 'searching'
              ? t('Referensi.searching')
              : status === 'failed'
                ? t('Referensi.searchFailed')
                : status === 'done' && results.length === 0
                  ? t('Referensi.regionSearchNoResult')
                  : '';

    return (
        <div className={`flex flex-col gap-2 ${className}`}>
            <Label htmlFor={`${id}-input`}>{t('Referensi.regionFillLabel')}</Label>
            <div className="relative">
                <Icon
                    name="map-pin"
                    className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    id={`${id}-input`}
                    type="search"
                    role="combobox"
                    autoComplete="off"
                    aria-autocomplete="list"
                    aria-expanded={expanded}
                    aria-controls={listId}
                    aria-activedescendant={expanded && active >= 0 ? `${listId}-${active}` : undefined}
                    aria-describedby={`${id}-help ${id}-status`}
                    placeholder={t('Referensi.regionFillPlaceholder')}
                    className="ps-9"
                    value={query}
                    onChange={(event) => {
                        setQuery(event.target.value);
                        if (event.target.value.trim().length < MIN) {
                            setResults([]);
                            setStatus('idle');
                            setOpen(false);
                        }
                    }}
                    onKeyDown={onKeyDown}
                    onBlur={() => setOpen(false)}
                    onFocus={() => setOpen(results.length > 0)}
                />
                <ul
                    id={listId}
                    role="listbox"
                    aria-label={t('Referensi.regionFillLabel')}
                    hidden={!expanded}
                    className="absolute inset-x-0 top-full z-50 mt-1 max-h-64 overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
                >
                    {results.map((hit, index) => (
                        <li
                            key={hit.code}
                            id={`${listId}-${index}`}
                            role="option"
                            aria-selected={index === active}
                            className={cn(
                                'cursor-pointer rounded-sm px-3 py-2 text-sm',
                                index === active && 'bg-accent text-accent-foreground',
                            )}
                            onMouseDown={(event) => event.preventDefault()}
                            onMouseEnter={() => setActive(index)}
                            onClick={() => pick(hit)}
                        >
                            <span className="block font-medium">{hit.name}</span>
                            <span className="block text-xs text-muted-foreground">{hit.path}</span>
                        </li>
                    ))}
                </ul>
            </div>
            <p id={`${id}-help`} className="text-sm text-muted-foreground">
                {t('Referensi.regionFillHelp')}
            </p>
            <p
                id={`${id}-status`}
                role="status"
                aria-live="polite"
                className="text-sm text-muted-foreground empty:hidden"
            >
                {statusText}
            </p>
        </div>
    );
}
