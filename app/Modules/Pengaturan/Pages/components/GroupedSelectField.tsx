import type { ReactNode } from 'react';
import { useFormContext } from 'react-hook-form';

import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { cn } from '@/lib/utils';

export interface OptionGroup {
    label: string;
    options: Array<{ value: string; label: string }>;
}

/**
 * A long list with groups (500+ regencies by province): a native select, so typing jumps to a name and
 * phones show their own picker. Styled like the shadcn input.
 */
export function GroupedSelectField({
    name,
    label,
    groups,
    emptyLabel,
    description,
    optionalLabel,
}: {
    name: string;
    label: ReactNode;
    groups: OptionGroup[];
    emptyLabel: string;
    description?: ReactNode;
    optionalLabel?: string;
}) {
    const { control } = useFormContext();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem>
                    <FormLabel>
                        <span>{label}</span>
                        {optionalLabel && <span className="font-normal text-muted-foreground">({optionalLabel})</span>}
                    </FormLabel>
                    <FormControl>
                        <select
                            {...field}
                            value={typeof field.value === 'string' ? field.value : ''}
                            className={cn(
                                'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none md:text-sm dark:bg-input/30',
                                'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                'aria-invalid:border-destructive',
                            )}
                        >
                            <option value="">{emptyLabel}</option>
                            {groups.map((group) => (
                                <optgroup key={group.label} label={group.label}>
                                    {group.options.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </optgroup>
                            ))}
                        </select>
                    </FormControl>
                    {description && <FormDescription>{description}</FormDescription>}
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}
