import type { ReactNode } from 'react';
import { useFormContext, type FieldPath, type FieldValues } from 'react-hook-form';

import { Checkbox } from '@/components/ui/checkbox';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { cn } from '@/lib/utils';

import type { RoleOption } from '../types';

interface RoleChecklistProps<T extends FieldValues> {
    name: FieldPath<T>;
    label: ReactNode;
    description?: ReactNode;
    options: RoleOption[];
    /** Every option read-only (e.g. one's own account). */
    disabled?: boolean;
    /** Shown under a locked option. */
    lockedHint?: ReactNode;
}

/**
 * Roles as checkboxes with a short description each. Unlike CheckboxGroupField, an option can be locked: it is
 * shown with its current state but cannot be changed (Super Admin without `pengguna.kelola-admin`, D-208).
 */
export function RoleChecklist<T extends FieldValues>({
    name,
    label,
    description,
    options,
    disabled,
    lockedHint,
}: RoleChecklistProps<T>) {
    const { control } = useFormContext<T>();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => {
                const labelId = `${field.name}-label`;
                const value: string[] = Array.isArray(field.value) ? field.value : [];
                const toggle = (role: string, checked: boolean) => {
                    const next = new Set(value);
                    if (checked) {
                        next.add(role);
                    } else {
                        next.delete(role);
                    }
                    field.onChange(options.map((option) => option.value).filter((option) => next.has(option)));
                };

                return (
                    <FormItem>
                        <FormLabel id={labelId}>{label}</FormLabel>
                        {description && <FormDescription>{description}</FormDescription>}
                        <FormControl>
                            <div
                                ref={field.ref}
                                tabIndex={-1}
                                role="group"
                                aria-labelledby={labelId}
                                className="grid gap-3 outline-none sm:grid-cols-2"
                            >
                                {options.map((option) => {
                                    const id = `${field.name}-${option.value}`;
                                    const off = disabled || option.locked;

                                    return (
                                        <div
                                            key={option.value}
                                            className={cn(
                                                'flex items-start gap-3 rounded-lg border p-3',
                                                off && 'bg-muted/40',
                                            )}
                                        >
                                            <Checkbox
                                                id={id}
                                                checked={value.includes(option.value)}
                                                onCheckedChange={(checked) => toggle(option.value, checked === true)}
                                                onBlur={field.onBlur}
                                                disabled={off}
                                                className="mt-0.5"
                                            />
                                            <label htmlFor={id} className="grid gap-0.5 text-sm leading-snug">
                                                <span className="font-medium">{option.label}</span>
                                                {option.description && (
                                                    <span className="text-muted-foreground">{option.description}</span>
                                                )}
                                                {option.locked && lockedHint && (
                                                    <span className="text-muted-foreground italic">{lockedHint}</span>
                                                )}
                                            </label>
                                        </div>
                                    );
                                })}
                            </div>
                        </FormControl>
                        <FormMessage />
                    </FormItem>
                );
            }}
        />
    );
}
