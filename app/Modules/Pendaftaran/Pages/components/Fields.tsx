import { useEffect, useId, useState, type ReactNode } from 'react';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { companionKeys, regionChildren, regionParent, schoolType } from './answers';
import { requestJson } from './api';
import type { ClassOption, FormFieldProps, StepAnswers } from './types';

export interface FieldInputProps {
    field: FormFieldProps;
    /** Answers of the field's step (own value and companions). */
    answers: StepAnswers;
    /** The value shown (with a controlling yes/no defaulting to "no"). */
    value: unknown;
    /** The other public fields of the step (region parents and children). */
    stepFields: FormFieldProps[];
    classes: ClassOption[];
    /** Public form: a class whose quota is reached cannot be chosen (D-255). Staff may still choose it. */
    blockFullClasses?: boolean;
    error?: string;
    onChange: (patch: StepAnswers) => void;
}

const selectClass =
    'h-11 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive md:text-sm';

function text(value: unknown): string {
    return typeof value === 'string' || typeof value === 'number' ? String(value) : '';
}

/** Label, help line and error of one field; the input comes as children. */
function FieldShell({
    field,
    id,
    error,
    children,
    group = false,
}: {
    field: FormFieldProps;
    id: string;
    error?: string;
    children: ReactNode;
    group?: boolean;
}) {
    const t = useT();
    const label = (
        <>
            {field.label}
            {field.required ? (
                <span className="text-destructive" aria-hidden="true">
                    {' '}
                    *
                </span>
            ) : (
                <span className="font-normal text-muted-foreground"> {t('Pendaftaran.page.optional')}</span>
            )}
        </>
    );

    return (
        <div className="flex flex-col gap-2" data-field={field.key}>
            {group ? (
                <p id={`${id}-label`} className="text-sm leading-snug font-medium">
                    {label}
                </p>
            ) : (
                <Label htmlFor={id} className="leading-snug">
                    {label}
                </Label>
            )}
            {field.help && (
                <p id={`${id}-help`} className="text-sm text-muted-foreground">
                    {field.help}
                </p>
            )}
            {children}
            {error && (
                <p id={`${id}-error`} className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}
        </div>
    );
}

function describedBy(id: string, field: FormFieldProps, error?: string): string | undefined {
    const ids = [field.help ? `${id}-help` : null, error ? `${id}-error` : null].filter(Boolean);

    return ids.length > 0 ? ids.join(' ') : undefined;
}

interface Option {
    value: string;
    label: string;
    help?: string | null;
    /** A short tag after the label, such as "Penuh". */
    badge?: string | null;
    disabled?: boolean;
}

/** The "Penuh" tag of a class whose quota is reached (D-255). */
export function FullBadge({ children }: { children: ReactNode }) {
    return (
        <span className="rounded-full border border-destructive/40 bg-destructive/10 px-2 py-0.5 text-xs font-medium text-destructive">
            {children}
        </span>
    );
}

function RadioChoices({
    id,
    fieldKey,
    options,
    value,
    error,
    onChange,
    cards = false,
}: {
    id: string;
    fieldKey: string;
    options: Option[];
    value: string;
    error?: string;
    onChange: (value: string) => void;
    cards?: boolean;
}) {
    return (
        <RadioGroup
            value={value}
            onValueChange={onChange}
            aria-labelledby={`${id}-label`}
            aria-invalid={error ? true : undefined}
            data-testid={`daftar-field-${fieldKey}`}
            className={cn('gap-2', cards ? 'grid' : 'flex flex-wrap')}
        >
            {options.map((option) => {
                const itemId = `${id}-${option.value}`;

                return (
                    <label
                        key={option.value}
                        htmlFor={itemId}
                        className={cn(
                            'flex min-h-11 cursor-pointer items-start gap-3 rounded-md border px-3 py-2.5 text-sm transition-colors has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5',
                            !cards && 'items-center',
                            option.disabled && 'cursor-not-allowed opacity-60',
                        )}
                    >
                        <RadioGroupItem
                            id={itemId}
                            value={option.value}
                            disabled={option.disabled}
                            className="mt-0.5"
                            data-testid={`daftar-field-${fieldKey}-${option.value}`}
                        />
                        <span className="flex flex-col gap-0.5">
                            <span className="flex flex-wrap items-center gap-2">
                                <span className="font-medium">{option.label}</span>
                                {option.badge && <FullBadge>{option.badge}</FullBadge>}
                            </span>
                            {option.help && <span className="text-muted-foreground">{option.help}</span>}
                        </span>
                    </label>
                );
            })}
        </RadioGroup>
    );
}

/** One field of the form by its type (FieldType). */
export function FieldInput({
    field,
    answers,
    value,
    stepFields,
    classes,
    blockFullClasses = false,
    error,
    onChange,
}: FieldInputProps) {
    const t = useT();
    const id = `daftar-${field.key}`;
    const common = {
        id,
        name: field.key,
        'aria-invalid': error ? true : undefined,
        'aria-describedby': describedBy(id, field, error),
        'aria-required': field.required || undefined,
        'data-testid': `daftar-field-${field.key}`,
    } as const;
    const set = (next: unknown) => onChange({ [field.key]: next });

    switch (field.type) {
        case 'long_text':
            return (
                <FieldShell field={field} id={id} error={error}>
                    <Textarea
                        {...common}
                        rows={4}
                        maxLength={field.max ?? undefined}
                        value={text(value)}
                        onChange={(event) => set(event.target.value)}
                    />
                </FieldShell>
            );
        case 'choice':
            if (field.choices.length <= 4) {
                return (
                    <FieldShell field={field} id={id} error={error} group>
                        <RadioChoices
                            id={id}
                            fieldKey={field.key}
                            options={field.choices}
                            value={text(value)}
                            error={error}
                            onChange={set}
                        />
                    </FieldShell>
                );
            }

            return (
                <FieldShell field={field} id={id} error={error}>
                    <select
                        {...common}
                        className={selectClass}
                        value={text(value)}
                        onChange={(event) => set(event.target.value === '' ? null : event.target.value)}
                    >
                        <option value="">{t('Pendaftaran.page.pick')}</option>
                        {field.choices.map((choice) => (
                            <option key={choice.value} value={choice.value}>
                                {choice.label}
                            </option>
                        ))}
                    </select>
                </FieldShell>
            );
        case 'yes_no':
            return (
                <FieldShell field={field} id={id} error={error} group>
                    <RadioChoices
                        id={id}
                        fieldKey={field.key}
                        options={[
                            { value: '1', label: t('Pendaftaran.page.yes') },
                            { value: '0', label: t('Pendaftaran.page.no') },
                        ]}
                        value={value === true ? '1' : value === false ? '0' : ''}
                        error={error}
                        onChange={(next) => set(next === '1')}
                    />
                </FieldShell>
            );
        case 'class':
            return (
                <FieldShell field={field} id={id} error={error} group>
                    <RadioChoices
                        id={id}
                        fieldKey={field.key}
                        cards
                        options={classes.map((option) => ({
                            value: String(option.id),
                            label: option.name,
                            help: option.description,
                            badge: option.full ? t('Pendaftaran.page.choose.full') : null,
                            disabled: blockFullClasses && option.full === true,
                        }))}
                        value={text(value)}
                        error={error}
                        onChange={(next) => set(Number(next))}
                    />
                </FieldShell>
            );
        case 'region':
            return (
                <FieldShell field={field} id={id} error={error}>
                    <RegionInput
                        field={field}
                        answers={answers}
                        stepFields={stepFields}
                        common={common}
                        onChange={onChange}
                    />
                </FieldShell>
            );
        case 'school':
            return (
                <FieldShell field={field} id={id} error={error}>
                    <SchoolInput field={field} answers={answers} common={common} onChange={onChange} />
                </FieldShell>
            );
        default: {
            const numeric = field.type === 'digits' || field.type === 'number' || field.type === 'year';
            const type =
                field.type === 'date'
                    ? 'date'
                    : field.type === 'email'
                      ? 'email'
                      : field.type === 'phone'
                        ? 'tel'
                        : 'text';

            return (
                <FieldShell field={field} id={id} error={error}>
                    <Input
                        {...common}
                        type={type}
                        className="h-11"
                        inputMode={numeric ? 'numeric' : field.type === 'phone' ? 'tel' : undefined}
                        autoComplete={field.type === 'phone' ? 'tel' : field.type === 'email' ? 'email' : 'off'}
                        maxLength={field.digits ?? field.max ?? undefined}
                        dir={numeric || type !== 'text' ? 'ltr' : undefined}
                        value={text(value)}
                        onChange={(event) => set(event.target.value)}
                    />
                </FieldShell>
            );
        }
    }
}

type CommonProps = Record<string, unknown> & { id: string };

interface RegionItem {
    code: string;
    name: string;
    path?: string;
}

/**
 * Province → village picker (D-111). With the parent level in the form: a list of the parent's children (the
 * provinces for the top level); without it: a search. The name is the answer, `<key>_code` the region code.
 */
function RegionInput({
    field,
    answers,
    stepFields,
    common,
    onChange,
}: {
    field: FormFieldProps;
    answers: StepAnswers;
    stepFields: FormFieldProps[];
    common: CommonProps;
    onChange: (patch: StepAnswers) => void;
}) {
    const t = useT();
    const codeKey = companionKeys(field)[0] ?? `${field.key}_code`;
    const level = field.lookup?.level ?? 1;
    const parent = regionParent(field, stepFields);
    const parentCode = parent ? text(answers[companionKeys(parent)[0] ?? '']) : '';
    const listed = level === 1 || parent !== undefined;
    const code = text(answers[codeKey]);
    const waiting = parent !== undefined && parentCode === '';
    const listUrl =
        listed && field.lookup?.list && !waiting
            ? parentCode
                ? `${field.lookup.list}?${new URLSearchParams({ induk: parentCode })}`
                : field.lookup.list
            : null;
    const [loaded, setLoaded] = useState<{ url: string; items: RegionItem[]; failed: boolean } | null>(null);
    const items = loaded && loaded.url === listUrl ? loaded.items : [];
    const state = listUrl === null ? 'idle' : loaded?.url !== listUrl ? 'loading' : loaded.failed ? 'failed' : 'idle';

    const clearChildren = (): StepAnswers =>
        Object.fromEntries(
            regionChildren(field, stepFields).flatMap((child) => [
                [child.key, null],
                [companionKeys(child)[0] ?? `${child.key}_code`, null],
            ]),
        );

    useEffect(() => {
        if (listUrl === null) {
            return;
        }
        const controller = new AbortController();
        requestJson<{ data: RegionItem[] }>('GET', listUrl, undefined, controller.signal)
            .then((result) => {
                if (!controller.signal.aborted) {
                    setLoaded({ url: listUrl, items: result.data?.data ?? [], failed: result.status !== 200 });
                }
            })
            .catch(() => undefined);

        return () => controller.abort();
    }, [listUrl]);

    if (listed) {
        return (
            <>
                <select
                    {...common}
                    className={selectClass}
                    disabled={waiting || state === 'loading'}
                    value={code}
                    onChange={(event) => {
                        const item = items.find((option) => option.code === event.target.value);
                        onChange({
                            [field.key]: item?.name ?? null,
                            [codeKey]: item?.code ?? null,
                            ...clearChildren(),
                        });
                    }}
                >
                    <option value="">
                        {state === 'loading'
                            ? t('Pendaftaran.page.loading')
                            : waiting && parent
                              ? t('Pendaftaran.page.region.parentFirst', { parent: parent.label })
                              : t('Pendaftaran.page.pick')}
                    </option>
                    {code !== '' && !items.some((item) => item.code === code) && (
                        <option value={code}>{text(answers[field.key])}</option>
                    )}
                    {items.map((item) => (
                        <option key={item.code} value={item.code}>
                            {item.name}
                        </option>
                    ))}
                </select>
                {state === 'failed' && <p className="text-sm text-destructive">{t('Pendaftaran.page.loadFailed')}</p>}
            </>
        );
    }

    return (
        <SearchBox<RegionItem>
            common={common}
            value={text(answers[field.key])}
            chosen={code !== ''}
            url={(query) =>
                `${field.lookup?.search ?? ''}?${new URLSearchParams({ q: query, tingkat: String(level) })}`
            }
            itemKey={(item) => item.code}
            itemLabel={(item) => item.path ?? item.name}
            onType={(value) => onChange({ [field.key]: value, [codeKey]: null, ...clearChildren() })}
            onPick={(item) => onChange({ [field.key]: item.name, [codeKey]: item.code, ...clearChildren() })}
        />
    );
}

interface SchoolItem {
    key: string;
    source: 'local' | 'reference' | string;
    npsn: string | null;
    name: string;
    level: string | null;
    district: string | null;
    regency: string | null;
}

/**
 * Origin school: a search in the school's own list and the national one; a picked school fills its name, NPSN and
 * level (and the national id); a school not in the list is typed by name only.
 */
function SchoolInput({
    field,
    answers,
    common,
    onChange,
}: {
    field: FormFieldProps;
    answers: StepAnswers;
    common: CommonProps;
    onChange: (patch: StepAnswers) => void;
}) {
    const t = useT();
    const npsn = text(answers.origin_school_npsn);
    const picked = npsn !== '' || text(answers.origin_school_reference_id) !== '';

    return (
        <>
            <SearchBox<SchoolItem>
                common={common}
                value={text(answers[field.key])}
                chosen={picked}
                url={(query) => `${field.lookup?.search ?? ''}?${new URLSearchParams({ q: query })}`}
                itemKey={(item) => item.key}
                itemLabel={(item) =>
                    [item.name, item.npsn ? `NPSN ${item.npsn}` : null, item.district, item.regency]
                        .filter(Boolean)
                        .join(' · ')
                }
                onType={(value) =>
                    onChange({
                        [field.key]: value,
                        origin_school_reference_id: null,
                        origin_school_npsn: null,
                        origin_school_type: null,
                    })
                }
                onPick={(item) => {
                    const reference = /^ref:(\d+)$/.exec(item.key)?.[1];
                    onChange({
                        [field.key]: item.name,
                        origin_school_reference_id: reference ? Number(reference) : null,
                        origin_school_npsn: item.npsn,
                        origin_school_type: schoolType(item.level),
                    });
                }}
            />
            <p className="text-sm text-muted-foreground" data-testid="daftar-school-state">
                {picked
                    ? npsn !== ''
                        ? t('Pendaftaran.page.school.picked', { npsn })
                        : t('Pendaftaran.page.school.pickedNoNpsn')
                    : t('Pendaftaran.page.school.hint')}
            </p>
        </>
    );
}

/** A text box with search results under it (at least 3 letters, debounced). */
function SearchBox<T>({
    common,
    value,
    chosen,
    url,
    itemKey,
    itemLabel,
    onType,
    onPick,
}: {
    common: CommonProps;
    value: string;
    chosen: boolean;
    url: (query: string) => string;
    itemKey: (item: T) => string;
    itemLabel: (item: T) => string;
    onType: (value: string) => void;
    onPick: (item: T) => void;
}) {
    const t = useT();
    const listId = useId();
    const [query, setQuery] = useState('');
    const [found, setFound] = useState<{ url: string; items: T[] } | null>(null);
    const searchUrl = query.trim().length >= 3 ? url(query.trim()) : null;
    const items = found && found.url === searchUrl ? found.items : null;

    useEffect(() => {
        if (searchUrl === null) {
            return;
        }
        const controller = new AbortController();
        const timer = setTimeout(() => {
            requestJson<{ data: T[] }>('GET', searchUrl, undefined, controller.signal)
                .then((result) => {
                    if (!controller.signal.aborted) {
                        setFound({ url: searchUrl, items: result.data?.data ?? [] });
                    }
                })
                .catch(() => undefined);
        }, 300);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [searchUrl]);

    return (
        <div className="relative flex flex-col gap-1">
            <Input
                {...common}
                className="h-11"
                autoComplete="off"
                role="combobox"
                aria-expanded={items !== null && items.length > 0}
                aria-controls={listId}
                aria-autocomplete="list"
                placeholder={t('Pendaftaran.page.searchPlaceholder')}
                value={value}
                onChange={(event) => {
                    setQuery(event.target.value);
                    onType(event.target.value);
                }}
                onKeyDown={(event) => {
                    const first = items?.[0];
                    if (event.key === 'Enter' && first !== undefined && !chosen) {
                        event.preventDefault();
                        setQuery('');
                        onPick(first);
                    }
                }}
            />
            {items !== null && !chosen && (
                <ul
                    id={listId}
                    role="listbox"
                    className="flex max-h-64 flex-col overflow-y-auto rounded-md border bg-popover"
                >
                    {items.length === 0 && (
                        <li className="px-3 py-2 text-sm text-muted-foreground">{t('Pendaftaran.page.noResults')}</li>
                    )}
                    {items.map((item) => (
                        <li key={itemKey(item)} role="option" aria-selected={false}>
                            <button
                                type="button"
                                className="w-full px-3 py-2.5 text-start text-sm hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                                data-testid="daftar-lookup-option"
                                onClick={() => {
                                    setQuery('');
                                    onPick(item);
                                }}
                            >
                                {itemLabel(item)}
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
