import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { matching, sessionWhen, type SessionChoice } from './types';

export interface SessionPickerProps {
    id: string;
    choices: SessionChoice[];
    value: number | null;
    onChange: (choice: SessionChoice) => void;
    /** Staff who manage the schedule may pick a full session (and then tick the box). */
    canPickFull: boolean;
    error?: string;
}

/** Searchable list of test sessions with the free seats of each one. */
export function SessionPicker({ id, choices, value, onChange, canPickFull, error }: SessionPickerProps) {
    const t = useT();
    const [search, setSearch] = useState('');
    const shown = matching(choices, search, value);

    return (
        <div className="flex min-w-0 flex-col gap-2">
            <p id={`${id}-label`} className="text-sm font-medium">
                {t('TesJadwalPendaftar.ui.picker.label')}
            </p>
            <Input
                type="search"
                value={search}
                aria-label={t('TesJadwalPendaftar.ui.picker.search')}
                placeholder={t('TesJadwalPendaftar.ui.picker.placeholder')}
                onChange={(event) => setSearch(event.target.value)}
                onKeyDown={(event) => {
                    // Enter in the search box must not save the form.
                    if (event.key === 'Enter') event.preventDefault();
                }}
            />
            <p className="sr-only" role="status">
                {search === '' ? '' : t('TesJadwalPendaftar.ui.picker.count', { count: shown.length })}
            </p>
            {shown.length === 0 ? (
                <p className="rounded-md border border-dashed px-3 py-4 text-center text-sm text-muted-foreground">
                    {t('TesJadwalPendaftar.ui.picker.none')}
                </p>
            ) : (
                <RadioGroup
                    value={value === null ? '' : String(value)}
                    onValueChange={(next) => {
                        const choice = choices.find((item) => String(item.id) === next);
                        if (choice) onChange(choice);
                    }}
                    aria-labelledby={`${id}-label`}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? `${id}-error` : undefined}
                    className="max-h-64 gap-0 divide-y overflow-y-auto rounded-md border"
                >
                    {shown.map((choice) => {
                        const disabled = choice.full && !canPickFull;

                        return (
                            <Label
                                key={choice.id}
                                htmlFor={`${id}-${choice.id}`}
                                className={cn(
                                    'flex cursor-pointer items-start gap-3 px-3 py-2.5 font-normal has-data-[state=checked]:bg-primary/5',
                                    disabled && 'cursor-not-allowed opacity-60',
                                )}
                            >
                                <RadioGroupItem
                                    id={`${id}-${choice.id}`}
                                    value={String(choice.id)}
                                    disabled={disabled}
                                    className="mt-0.5"
                                />
                                <span className="flex min-w-0 flex-1 flex-col gap-1 leading-snug">
                                    <span className="font-medium break-words">{sessionWhen(choice)}</span>
                                    <span className="break-words text-muted-foreground">
                                        {[choice.label, choice.room, choice.location].filter(Boolean).join(' · ')}
                                    </span>
                                    <span className="flex flex-wrap items-center gap-2">
                                        <Badge variant={choice.full ? 'destructive' : 'secondary'}>
                                            {choice.full
                                                ? t('TesJadwalPendaftar.ui.picker.full', { quota: choice.quota })
                                                : t('TesJadwalPendaftar.ui.picker.free', {
                                                      free: choice.free,
                                                      quota: choice.quota,
                                                  })}
                                        </Badge>
                                        {choice.past ? (
                                            <Badge variant="outline">{t('TesJadwalPendaftar.ui.picker.past')}</Badge>
                                        ) : null}
                                    </span>
                                </span>
                            </Label>
                        );
                    })}
                </RadioGroup>
            )}
            {error ? (
                <p id={`${id}-error`} className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            ) : null}
        </div>
    );
}
