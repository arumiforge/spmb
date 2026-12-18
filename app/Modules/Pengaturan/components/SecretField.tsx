import { useState, type ReactNode } from 'react';
import { useFormContext } from 'react-hook-form';

import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';

export interface SecretFieldProps {
    /** Form field for a new value; it starts empty and an empty value keeps the stored one. */
    name: string;
    label: ReactNode;
    description?: ReactNode;
    /** Whether a value is stored (the value itself is never sent to the page). */
    filled: boolean;
    /** Form field (a string list) that collects the secrets to clear. Default `forget`. */
    forgetName?: string;
    disabled?: boolean;
    className?: string;
}

type Mode = 'keep' | 'replace' | 'clear';

/**
 * A write-only secret (token, webhook code): shows only whether it is filled in. "Ganti" opens an input for a new
 * value, "Kosongkan" marks it to be cleared on save (its name joins the `forget` list); "Batal" undoes either.
 * The form needs `forget: string[]` in its default values.
 */
export function SecretField({ name, label, description, filled, forgetName = 'forget', disabled, className }: SecretFieldProps) {
    const t = useT();
    const { control, getValues, setValue } = useFormContext();
    const [mode, setMode] = useState<Mode>(filled ? 'keep' : 'replace');

    const setForget = (on: boolean) => {
        const current: unknown = getValues(forgetName);
        const list = Array.isArray(current) ? current.filter((item): item is string => typeof item === 'string') : [];
        const next = on ? [...new Set([...list, name])] : list.filter((item) => item !== name);
        setValue(forgetName, next, { shouldDirty: true });
    };

    const choose = (next: Mode) => {
        setMode(next);
        setForget(next === 'clear');
        if (next !== 'replace') {
            setValue(name, '', { shouldDirty: next === 'clear' });
        }
    };

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={className}>
                    <div className="flex flex-wrap items-center gap-2">
                        <FormLabel>{label}</FormLabel>
                        <Badge variant={filled && mode !== 'clear' ? 'secondary' : 'outline'}>
                            {filled ? t('Pengaturan.secret.filled') : t('Pengaturan.secret.empty')}
                        </Badge>
                    </div>
                    {mode === 'replace' ? (
                        <FormControl>
                            <Input
                                {...field}
                                value={field.value ?? ''}
                                type="password"
                                autoComplete="new-password"
                                spellCheck={false}
                                placeholder={t('Pengaturan.secret.placeholder')}
                                disabled={disabled}
                            />
                        </FormControl>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            {mode === 'clear' ? t('Pengaturan.secret.willClear') : t('Pengaturan.secret.hidden')}
                        </p>
                    )}
                    {filled && !disabled && (
                        <div className="flex flex-wrap gap-2">
                            {mode === 'keep' ? (
                                <>
                                    <Button type="button" variant="outline" size="sm" onClick={() => choose('replace')}>
                                        {t('Pengaturan.secret.replace')}
                                    </Button>
                                    <Button type="button" variant="ghost" size="sm" onClick={() => choose('clear')}>
                                        {t('Pengaturan.secret.clear')}
                                    </Button>
                                </>
                            ) : (
                                <Button type="button" variant="ghost" size="sm" onClick={() => choose('keep')}>
                                    {t('Pengaturan.secret.cancel')}
                                </Button>
                            )}
                        </div>
                    )}
                    {description && <FormDescription>{description}</FormDescription>}
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}
