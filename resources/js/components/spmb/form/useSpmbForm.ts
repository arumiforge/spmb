import { zodResolver } from '@hookform/resolvers/zod';
import { useForm, type DefaultValues, type FieldValues, type UseFormProps, type UseFormReturn } from 'react-hook-form';
import type { z } from 'zod';

import { idErrorMap } from '@/lib/zod-id';

export interface SpmbFormOptions<TSchema extends z.ZodType<FieldValues, FieldValues>> extends Omit<
    UseFormProps<z.input<TSchema>, unknown, z.output<TSchema>>,
    'resolver' | 'defaultValues'
> {
    /** Client checks; the server still validates (CI4) and its errors are shown on the same fields. */
    schema: TSchema;
    defaultValues: DefaultValues<z.input<TSchema>>;
}

export type SpmbFormReturn<TSchema extends z.ZodType<FieldValues, FieldValues>> = UseFormReturn<
    z.input<TSchema>,
    unknown,
    z.output<TSchema>
>;

/**
 * react-hook-form with zod and the Indonesian messages (lib/zod-id). Checks a field when it loses focus,
 * then again on every change once it has an error.
 */
export function useSpmbForm<TSchema extends z.ZodType<FieldValues, FieldValues>>({
    schema,
    defaultValues,
    ...options
}: SpmbFormOptions<TSchema>): SpmbFormReturn<TSchema> {
    return useForm<z.input<TSchema>, unknown, z.output<TSchema>>({
        resolver: zodResolver(schema, { error: idErrorMap }),
        defaultValues,
        mode: 'onTouched',
        ...options,
    });
}
