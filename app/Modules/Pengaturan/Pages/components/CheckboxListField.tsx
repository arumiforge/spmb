import type { ReactNode } from 'react';
import { useFormContext } from 'react-hook-form';

import { Checkbox } from '@/components/ui/checkbox';
import { FormField, FormItem, FormMessage } from '@/components/ui/form';

import { toggleValue } from '../keamanan-form';

export interface CheckboxChoice {
    value: string;
    label: ReactNode;
    description?: ReactNode;
    /** Shown on the right from the small breakpoint up, under the text on phones. */
    aside?: ReactNode;
}

/** Several tick boxes for one list value (string[]), each with a title and a short description. */
export function CheckboxListField({
    name,
    legend,
    choices,
}: {
    name: string;
    legend: string;
    choices: CheckboxChoice[];
}) {
    const { control } = useFormContext();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => {
                const selected: string[] = Array.isArray(field.value) ? field.value : [];

                return (
                    <FormItem>
                        <fieldset>
                            <legend className="sr-only">{legend}</legend>
                            <ul className="divide-y rounded-md border">
                                {choices.map((choice) => {
                                    const id = `${name}-${choice.value}`;

                                    return (
                                        <li key={choice.value} className="flex items-start gap-3 p-3">
                                            <Checkbox
                                                id={id}
                                                name={`${name}[]`}
                                                value={choice.value}
                                                checked={selected.includes(choice.value)}
                                                onCheckedChange={(checked) =>
                                                    field.onChange(
                                                        toggleValue(selected, choice.value, checked === true),
                                                    )
                                                }
                                                className="mt-0.5"
                                            />
                                            <div className="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                                                <label htmlFor={id} className="grid min-w-0 gap-0.5 text-sm">
                                                    <span className="font-medium">{choice.label}</span>
                                                    {choice.description && (
                                                        <span className="text-muted-foreground">
                                                            {choice.description}
                                                        </span>
                                                    )}
                                                </label>
                                                {choice.aside && (
                                                    <span className="shrink-0 text-xs text-muted-foreground">
                                                        {choice.aside}
                                                    </span>
                                                )}
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>
                        </fieldset>
                        <FormMessage />
                    </FormItem>
                );
            }}
        />
    );
}
