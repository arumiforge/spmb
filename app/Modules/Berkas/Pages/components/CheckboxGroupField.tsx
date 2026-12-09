import type { ReactNode } from 'react';
import { useFormContext, type FieldPath, type FieldValues } from 'react-hook-form';

import { Checkbox } from '@/components/ui/checkbox';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { cn } from '@/lib/utils';

export interface CheckboxOption {
    value: string;
    label: ReactNode;
}

export interface CheckboxGroupFieldProps<T extends FieldValues> {
    name: FieldPath<T>;
    label: ReactNode;
    description?: ReactNode;
    options: CheckboxOption[];
    required?: boolean;
    disabled?: boolean;
    className?: string;
}

/**
 * Several checkboxes for one list value (string[]), e.g. allowed file formats or statuses. The form kit has
 * no group field yet (stage 4 candidate for `@/components/spmb`); the value keeps the options' order.
 */
export function CheckboxGroupField<T extends FieldValues>({
    name,
    label,
    description,
    options,
    required,
    disabled,
    className,
}: CheckboxGroupFieldProps<T>) {
    const { control } = useFormContext<T>();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => {
                const labelId = `${field.name}-label`;
                const value: string[] = Array.isArray(field.value) ? field.value : [];
                const toggle = (option: string, checked: boolean) => {
                    const next = new Set(value);
                    if (checked) {
                        next.add(option);
                    } else {
                        next.delete(option);
                    }
                    field.onChange(options.map((o) => o.value).filter((v) => next.has(v)));
                };

                return (
                    <FormItem className={className}>
                        <FormLabel id={labelId}>
                            <span>{label}</span>
                            {required && (
                                <span aria-hidden="true" className="text-destructive">
                                    *
                                </span>
                            )}
                        </FormLabel>
                        {description && <FormDescription>{description}</FormDescription>}
                        <FormControl>
                            <div
                                ref={field.ref}
                                tabIndex={-1}
                                role="group"
                                aria-labelledby={labelId}
                                className={cn('flex flex-col gap-3 outline-none sm:flex-row sm:flex-wrap sm:gap-x-6')}
                            >
                                {options.map((option) => {
                                    const id = `${field.name}-${option.value}`;

                                    return (
                                        <div key={option.value} className="flex items-center gap-2">
                                            <Checkbox
                                                id={id}
                                                checked={value.includes(option.value)}
                                                onCheckedChange={(checked) => toggle(option.value, checked === true)}
                                                onBlur={field.onBlur}
                                                disabled={disabled}
                                            />
                                            <label htmlFor={id} className="text-sm">
                                                {option.label}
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
