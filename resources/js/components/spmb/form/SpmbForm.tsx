import { router, usePage } from '@inertiajs/react';
import { useEffect, useState, type ComponentProps, type ReactNode } from 'react';
import type { FieldValues, UseFormReturn } from 'react-hook-form';

import { Form } from '@/components/ui/form';
import type { SharedProps } from '@/types';

import { SpmbFormStatusContext } from './form-context';
import { applyServerErrors, hasFiles } from './server-errors';

type Method = 'post' | 'put' | 'patch' | 'delete';

type VisitOptions = NonNullable<Parameters<typeof router.visit>[1]>;

export interface SpmbFormProps<TInput extends FieldValues, TOutput> extends Omit<
    ComponentProps<'form'>,
    'action' | 'method' | 'onSubmit' | 'onError'
> {
    form: UseFormReturn<TInput, unknown, TOutput>;
    /** Address the values go to, e.g. `/admin/pengguna`. */
    action: string;
    method?: Method;
    /** Changes the checked values before sending (e.g. unwrap a single file). */
    transform?: (values: TOutput) => Record<string, unknown>;
    /** Extra Inertia visit options (only, preserveScroll, …). */
    visitOptions?: Omit<VisitOptions, 'method' | 'data'>;
    onSuccess?: () => void;
    children: ReactNode;
}

/**
 * Form kit root: checks the values on the client (zod via useSpmbForm), sends them with an Inertia visit and
 * shows the server's validation errors on the same fields.
 *
 * Why react-hook-form + `router.visit` and not Inertia's `useForm`: react-hook-form owns the field state,
 * validation and focus handling that FormField needs; Inertia's `useForm` would keep a second copy of the
 * values. The router still gives redirects, flash messages, the `errors` prop and upload progress.
 * State is kept only when the server answers with errors (`preserveState: 'errors'`), so a successful
 * save shows fresh page data.
 */
export function SpmbForm<TInput extends FieldValues, TOutput>({
    form,
    action,
    method = 'post',
    transform,
    visitOptions,
    onSuccess,
    children,
    noValidate = true,
    ...props
}: SpmbFormProps<TInput, TOutput>) {
    const { errors } = usePage<SharedProps>().props;
    const [processing, setProcessing] = useState(false);
    const [progress, setProgress] = useState<number | null>(null);
    const { setError } = form;

    // Errors already on the page (a full page load after a failed save) and after each visit.
    useEffect(() => {
        applyServerErrors(setError, errors);
    }, [errors, setError]);

    const submit = form.handleSubmit(
        (values) =>
            new Promise<void>((resolve) => {
                const data: Record<string, unknown> = transform
                    ? transform(values)
                    : { ...(values as Record<string, unknown>) };
                let visitMethod: Method = method;
                // PHP reads multipart bodies only on POST: send files with method spoofing (CI4 `_method`).
                if (method !== 'post' && hasFiles(data)) {
                    data._method = method.toUpperCase();
                    visitMethod = 'post';
                }

                router.visit(action, {
                    preserveScroll: true,
                    preserveState: 'errors',
                    ...visitOptions,
                    method: visitMethod,
                    data: data as VisitOptions['data'],
                    onStart: () => setProcessing(true),
                    onProgress: (event) => setProgress(event?.percentage ?? null),
                    onError: (serverErrors) => applyServerErrors(setError, serverErrors),
                    onSuccess: () => onSuccess?.(),
                    onFinish: () => {
                        setProcessing(false);
                        setProgress(null);
                        resolve();
                    },
                });
            }),
    );

    return (
        <Form {...form}>
            <SpmbFormStatusContext.Provider value={{ processing, progress }}>
                <form noValidate={noValidate} onSubmit={submit} aria-busy={processing || undefined} {...props}>
                    {children}
                </form>
            </SpmbFormStatusContext.Provider>
        </Form>
    );
}
