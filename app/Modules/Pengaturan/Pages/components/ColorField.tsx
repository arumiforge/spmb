import type { ReactNode } from 'react';
import { useFormContext } from 'react-hook-form';

import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';

/** A colour: the browser's colour picker beside a text box for the #RRGGBB code (both edit the same value). */
export function ColorField({
    name,
    label,
    pickerLabel,
    description,
    required,
}: {
    name: string;
    label: ReactNode;
    pickerLabel: string;
    description?: ReactNode;
    required?: boolean;
}) {
    const { control } = useFormContext();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => {
                const value = typeof field.value === 'string' ? field.value : '';
                const valid = /^#[0-9a-fA-F]{6}$/.test(value);

                return (
                    <FormItem>
                        <FormLabel>
                            <span>{label}</span>
                            {required && (
                                <span aria-hidden="true" className="text-destructive">
                                    *
                                </span>
                            )}
                        </FormLabel>
                        <div className="flex items-center gap-2">
                            <input
                                type="color"
                                aria-label={pickerLabel}
                                value={valid ? value.toLowerCase() : '#000000'}
                                onChange={(event) => field.onChange(event.target.value)}
                                className="h-9 w-12 shrink-0 cursor-pointer rounded-md border bg-transparent p-1"
                            />
                            <FormControl>
                                <Input
                                    {...field}
                                    value={value}
                                    maxLength={7}
                                    spellCheck={false}
                                    autoComplete="off"
                                    aria-required={required || undefined}
                                    className="max-w-36 font-mono uppercase"
                                />
                            </FormControl>
                        </div>
                        {description && <FormDescription>{description}</FormDescription>}
                        <FormMessage />
                    </FormItem>
                );
            }}
        />
    );
}
