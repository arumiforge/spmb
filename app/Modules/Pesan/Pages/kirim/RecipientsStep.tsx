import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { draftParams } from './query';
import type { Draft, Filter, Mode, PickedChild } from './types';

const ALL = '__semua';

/**
 * Step 2: everyone who fits the chosen filters, or children picked one by one through a search (at least two
 * letters, asked from the server as the `found` prop).
 */
export function RecipientsStep({
    draft,
    filters,
    found,
    indexUrl,
    error,
    onChange,
}: {
    draft: Draft;
    filters: Filter[];
    found: PickedChild[] | undefined;
    indexUrl: string;
    error?: string;
    onChange: (draft: Draft) => void;
}) {
    const t = useT();
    const [q, setQ] = useState('');
    const [searched, setSearched] = useState('');
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(
        () => () => {
            if (timer.current) clearTimeout(timer.current);
        },
        [],
    );

    const search = (value: string) => {
        setQ(value);
        if (timer.current) clearTimeout(timer.current);
        if (value.trim().length < 2) return;
        timer.current = setTimeout(() => {
            router.get(
                indexUrl,
                { ...draftParams(draft), cari: value.trim() },
                {
                    only: ['found'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    onSuccess: () => setSearched(value.trim()),
                },
            );
        }, 300);
    };

    const pickedIds = new Set(draft.picked.map((child) => child.id));
    const pick = (child: PickedChild) => onChange({ ...draft, picked: [...draft.picked, child] });
    const unpick = (id: number) => onChange({ ...draft, picked: draft.picked.filter((child) => child.id !== id) });
    const setFilter = (key: string, value: string) =>
        onChange({ ...draft, filters: { ...draft.filters, [key]: value === ALL ? '' : value } });

    return (
        <div className="flex flex-col gap-4">
            <p className="text-sm text-muted-foreground">{t('Pesan.recipientsIntro')}</p>
            <RadioGroup
                value={draft.mode}
                onValueChange={(mode) => onChange({ ...draft, mode: mode as Mode })}
                className="flex flex-col gap-2 sm:flex-row sm:gap-6"
                aria-label={t('Pesan.recipientsTitle')}
            >
                <Label htmlFor="mode-filter" className="flex cursor-pointer items-center gap-2 font-normal">
                    <RadioGroupItem id="mode-filter" value="filter" />
                    {t('Pesan.modeFilter')}
                </Label>
                <Label htmlFor="mode-pick" className="flex cursor-pointer items-center gap-2 font-normal">
                    <RadioGroupItem id="mode-pick" value="pick" />
                    {t('Pesan.modePick')}
                </Label>
            </RadioGroup>

            {error && (
                <p className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}

            {draft.mode === 'filter' ? (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {filters.map((filter) => {
                        const id = `filter-${filter.key}`;
                        const value = draft.filters[filter.key] ?? '';

                        return (
                            <div key={filter.key} className="flex min-w-0 flex-col gap-2">
                                <Label htmlFor={id}>{filter.label}</Label>
                                <Select
                                    value={value === '' ? ALL : value}
                                    onValueChange={(next) => setFilter(filter.key, next)}
                                >
                                    <SelectTrigger id={id} className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>{t('Pesan.allOption')}</SelectItem>
                                        {filter.options.map((option) => (
                                            <SelectItem key={option.value} value={String(option.value)}>
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        );
                    })}
                </div>
            ) : (
                <div className="grid gap-4 lg:grid-cols-2">
                    <div className="flex min-w-0 flex-col gap-2">
                        <Label htmlFor="cari-anak">{t('Pesan.searchLabel')}</Label>
                        <div className="relative">
                            <Icon
                                name="search"
                                className="pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="cari-anak"
                                type="search"
                                value={q}
                                onChange={(event) => search(event.target.value)}
                                className="ps-8"
                                aria-describedby="cari-anak-hint"
                                autoComplete="off"
                            />
                        </div>
                        <p id="cari-anak-hint" className="text-xs text-muted-foreground">
                            {t('Pesan.searchHint')}
                        </p>
                        {searched !== '' && q.trim().length >= 2 && found !== undefined && (
                            <ul className="flex flex-col divide-y rounded-md border" data-slot="found">
                                {found.length === 0 && (
                                    <li className="p-3 text-sm text-muted-foreground">{t('Pesan.searchEmpty')}</li>
                                )}
                                {found.map((child) => (
                                    <li key={child.id} className="flex items-center justify-between gap-2 p-2">
                                        <ChildLabel child={child} />
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            disabled={pickedIds.has(child.id)}
                                            aria-label={t('Pesan.pickFor', [child.name])}
                                            onClick={() => pick(child)}
                                        >
                                            <Icon name="add-01" />
                                            {t('Pesan.pick')}
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                    <div className="flex min-w-0 flex-col gap-2">
                        <p className="text-sm font-medium">{t('Pesan.pickedTitle', [draft.picked.length])}</p>
                        {draft.picked.length === 0 ? (
                            <p className="rounded-md border border-dashed p-3 text-sm text-muted-foreground">
                                {t('Pesan.pickedNone')}
                            </p>
                        ) : (
                            <ul className="flex flex-col divide-y rounded-md border" data-slot="picked">
                                {draft.picked.map((child) => (
                                    <li key={child.id} className="flex items-center justify-between gap-2 p-2">
                                        <ChildLabel child={child} />
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            aria-label={t('Pesan.unpick', [child.name])}
                                            onClick={() => unpick(child.id)}
                                        >
                                            <Icon name="delete-02" />
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}

function ChildLabel({ child }: { child: PickedChild }) {
    const t = useT();

    return (
        <span className="flex min-w-0 flex-col gap-0.5">
            <span className="truncate font-medium">{child.name}</span>
            <span className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                {child.number}
                {child.className && <> · {child.className}</>}
                {!child.hasNumber && (
                    <Badge variant="outline" className="border-amber-300 text-amber-800 dark:text-amber-200">
                        {t('Pesan.noNumberBadge')}
                    </Badge>
                )}
            </span>
        </span>
    );
}
