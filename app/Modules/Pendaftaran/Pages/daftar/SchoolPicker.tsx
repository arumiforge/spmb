import { useEffect, useId, useState, type KeyboardEvent } from 'react';
import { useFormContext, useFormState, useWatch } from 'react-hook-form';

import { InputField } from '@/components/spmb/form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { getJson, withQuery } from './http';
import type { FormValues } from './schema';

export interface School {
    id: number;
    npsn: string;
    name: string;
    level: string;
    district: string;
    regency: string;
    province: string;
}

type SearchStatus = 'idle' | 'searching' | 'done' | 'tooMany' | 'failed';

export const SEARCH_DELAY = 300;
export const SEARCH_MIN = 2;

/**
 * Previous school: an accessible combobox over the SD/MI list (type, arrow keys, Enter, Escape), or a plain
 * name when the school is not in the list. Picking sets origin_school_id and origin_school_name.
 */
export function SchoolPicker({ url, required }: { url: string; required: boolean }) {
    const t = useT();
    const { control, setValue } = useFormContext<FormValues>();
    const [schoolId = '', schoolName = ''] = useWatch({
        control,
        name: ['origin_school_id', 'origin_school_name'],
    }) as (string | undefined)[];
    const { errors } = useFormState({ control, name: ['origin_school_name', 'origin_school_id'] });
    const error = errors.origin_school_name?.message ?? errors.origin_school_id?.message;
    const [manualChosen, setManualChosen] = useState(false);
    const [picked, setPicked] = useState<School | null>(null);
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<School[]>([]);
    const [status, setStatus] = useState<SearchStatus>('idle');
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);
    const baseId = useId();
    const listId = `${baseId}-list`;
    const helpId = `${baseId}-help`;
    const statusId = `${baseId}-status`;
    const errorId = `${baseId}-error`;

    const manual = manualChosen || (schoolId === '' && schoolName !== '');
    const term = query.trim();

    useEffect(() => {
        if (manual || schoolId !== '' || term.length < SEARCH_MIN) {
            return;
        }
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setStatus('searching');
            getJson<School[]>(withQuery(url, 'q', term), controller.signal)
                .then((result) => {
                    if (result.ok && Array.isArray(result.data)) {
                        setResults(result.data);
                        setStatus('done');
                        setActive(result.data.length > 0 ? 0 : -1);
                        setOpen(true);
                    } else {
                        setResults([]);
                        setStatus(result.ok ? 'failed' : result.status === 429 ? 'tooMany' : 'failed');
                        setOpen(false);
                    }
                })
                .catch((problem: unknown) => {
                    if ((problem as { name?: string })?.name === 'AbortError') {
                        return;
                    }
                    setResults([]);
                    setStatus('failed');
                    setOpen(false);
                });
        }, SEARCH_DELAY);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [term, url, manual, schoolId]);

    const pick = (school: School) => {
        setPicked(school);
        setValue('origin_school_id', String(school.id), { shouldDirty: true });
        setValue('origin_school_name', school.name, { shouldDirty: true });
        setOpen(false);
        setQuery('');
        setResults([]);
        setStatus('idle');
    };

    const change = () => {
        setPicked(null);
        setValue('origin_school_id', '', { shouldDirty: true });
        setValue('origin_school_name', '', { shouldDirty: true });
    };

    const toManual = () => {
        setManualChosen(true);
        setPicked(null);
        setOpen(false);
        setValue('origin_school_id', '', { shouldDirty: true });
        setValue('origin_school_name', '', { shouldDirty: true });
    };

    const toList = () => {
        setManualChosen(false);
        setValue('origin_school_id', '', { shouldDirty: true });
        setValue('origin_school_name', '', { shouldDirty: true });
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (results.length > 0) {
                setOpen(true);
                setActive((index) => (index + 1) % results.length);
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (results.length > 0) {
                setOpen(true);
                setActive((index) => (index <= 0 ? results.length - 1 : index - 1));
            }
        } else if (event.key === 'Enter') {
            if (open && active >= 0 && results[active]) {
                event.preventDefault();
                pick(results[active] as School);
            }
        } else if (event.key === 'Escape') {
            if (open) {
                event.preventDefault();
                setOpen(false);
            }
        }
    };

    if (manual) {
        return (
            <div className="flex flex-col gap-2 sm:col-span-2">
                <InputField
                    name="origin_school_name"
                    label={t('Daftar.school.manualLabel')}
                    description={t('Daftar.school.manualHelp')}
                    required={required}
                    autoComplete="off"
                />
                <Button type="button" variant="link" className="h-auto self-start px-0" onClick={toList}>
                    <Icon name="search" />
                    {t('Daftar.school.backToList')}
                </Button>
            </div>
        );
    }

    if (schoolId !== '') {
        const where = picked ? [picked.district, picked.regency].filter(Boolean).join(', ') : '';

        return (
            <div className="flex flex-col gap-2 sm:col-span-2">
                <p className="text-sm font-medium">{t('Daftar.school.picked')}</p>
                <div className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex min-w-0 items-start gap-3">
                        <Icon name="school" className="mt-0.5 size-5 text-primary" />
                        <div className="min-w-0">
                            <p className="font-medium">
                                <bdi>{schoolName}</bdi>
                            </p>
                            {picked && (
                                <p className="text-sm text-muted-foreground">
                                    {t('Daftar.school.npsn', [picked.npsn])}
                                    {where && <> · {where}</>}
                                </p>
                            )}
                        </div>
                    </div>
                    <Button type="button" variant="outline" size="sm" onClick={change}>
                        <Icon name="repeat" />
                        {t('Daftar.school.change')}
                    </Button>
                </div>
            </div>
        );
    }

    const showStatus = term.length >= SEARCH_MIN ? status : 'idle';
    const statusText =
        showStatus === 'searching'
            ? t('Daftar.school.searching')
            : showStatus === 'done' && results.length === 0
              ? t('Daftar.school.noResult')
              : showStatus === 'tooMany'
                ? t('Daftar.school.tooMany')
                : showStatus === 'failed'
                  ? t('Daftar.school.failed')
                  : '';
    const expanded = open && results.length > 0 && term.length >= SEARCH_MIN;

    return (
        <div className="flex flex-col gap-2 sm:col-span-2">
            <Label htmlFor={`${baseId}-input`} className="gap-1">
                <span>{t('Daftar.school.searchLabel')}</span>
                {required && (
                    <span aria-hidden="true" className="text-destructive">
                        *
                    </span>
                )}
            </Label>
            <div className="relative">
                <Icon
                    name="search"
                    className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    id={`${baseId}-input`}
                    data-testid="daftar-school-search"
                    type="search"
                    role="combobox"
                    autoComplete="off"
                    aria-autocomplete="list"
                    aria-expanded={expanded}
                    aria-controls={listId}
                    aria-activedescendant={expanded && active >= 0 ? `${listId}-${active}` : undefined}
                    aria-describedby={[helpId, statusText ? statusId : null, error ? errorId : null]
                        .filter(Boolean)
                        .join(' ')}
                    aria-invalid={error ? true : undefined}
                    aria-required={required || undefined}
                    placeholder={t('Daftar.school.placeholder')}
                    className="ps-9"
                    value={query}
                    onChange={(event) => {
                        setQuery(event.target.value);
                        setOpen(true);
                        if (event.target.value.trim().length < SEARCH_MIN) {
                            setResults([]);
                            setStatus('idle');
                        }
                    }}
                    onKeyDown={onKeyDown}
                    onBlur={() => setOpen(false)}
                    onFocus={() => setOpen(results.length > 0)}
                />
                <ul
                    id={listId}
                    role="listbox"
                    aria-label={t('Daftar.school.searchLabel')}
                    hidden={!expanded}
                    className="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
                >
                    {results.map((school, index) => (
                        <li
                            key={school.id}
                            id={`${listId}-${index}`}
                            role="option"
                            aria-selected={index === active}
                            className={cn(
                                'cursor-pointer rounded-sm px-3 py-2 text-sm',
                                index === active && 'bg-accent text-accent-foreground',
                            )}
                            onMouseDown={(event) => event.preventDefault()}
                            onMouseEnter={() => setActive(index)}
                            onClick={() => pick(school)}
                        >
                            <span className="block font-medium">
                                <bdi>{school.name}</bdi>
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {t('Daftar.school.npsn', [school.npsn])}
                                {(school.district || school.regency) && (
                                    <> · {[school.district, school.regency].filter(Boolean).join(', ')}</>
                                )}
                            </span>
                        </li>
                    ))}
                </ul>
            </div>
            <p id={helpId} className="text-sm text-muted-foreground">
                {t('Daftar.school.help')}
            </p>
            <p id={statusId} role="status" aria-live="polite" className="text-sm text-muted-foreground empty:hidden">
                {statusText}
            </p>
            {error && (
                <p id={errorId} className="text-sm text-destructive">
                    {String(error)}
                </p>
            )}
            <Button
                type="button"
                variant="link"
                className="h-auto self-start px-0 text-start whitespace-normal"
                data-testid="daftar-school-manual"
                onClick={toManual}
            >
                <Icon name="edit-02" />
                {t('Daftar.school.manual')}
            </Button>
        </div>
    );
}
