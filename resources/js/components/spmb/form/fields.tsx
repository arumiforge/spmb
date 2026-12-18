import type { ComponentProps, ReactNode } from 'react';
import { useFormContext, type FieldPath, type FieldValues } from 'react-hook-form';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import { FileDrop, type FileDropProps } from '../FileDrop';
import { useKitText } from '../kit-text';
import { useSpmbFormStatus } from './form-context';

interface BaseFieldProps<T extends FieldValues> {
    name: FieldPath<T>;
    label: ReactNode;
    description?: ReactNode;
    /** Shows the required marker and sets aria-required; the rule itself lives in the zod schema. */
    required?: boolean;
    disabled?: boolean;
    className?: string;
}

function RequiredMark() {
    const k = useKitText();

    return (
        <>
            <span aria-hidden="true" className="text-destructive">
                *
            </span>
            <span className="sr-only">({k('form.required')})</span>
        </>
    );
}

function FieldLabel({ label, required, id }: { label: ReactNode; required?: boolean; id?: string }) {
    return (
        <FormLabel id={id}>
            <span>{label}</span>
            {required && <RequiredMark />}
        </FormLabel>
    );
}

export interface InputFieldProps<T extends FieldValues>
    extends BaseFieldProps<T>, Pick<ComponentProps<'input'>, 'type' | 'placeholder' | 'autoComplete' | 'inputMode'> {}

/** Text, email, number, date… input with label, description and error. */
export function InputField<T extends FieldValues>({
    name,
    label,
    description,
    required,
    disabled,
    className,
    type = 'text',
    ...input
}: InputFieldProps<T>) {
    const { control } = useFormContext<T>();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={className}>
                    <FieldLabel label={label} required={required} />
                    <FormControl>
                        <Input
                            type={type}
                            {...input}
                            {...field}
                            value={field.value ?? ''}
                            disabled={disabled}
                            aria-required={required || undefined}
                        />
                    </FormControl>
                    {description && <FormDescription>{description}</FormDescription>}
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

export interface TextareaFieldProps<T extends FieldValues>
    extends BaseFieldProps<T>, Pick<ComponentProps<'textarea'>, 'placeholder' | 'rows'> {}

export function TextareaField<T extends FieldValues>({
    name,
    label,
    description,
    required,
    disabled,
    className,
    ...textarea
}: TextareaFieldProps<T>) {
    const { control } = useFormContext<T>();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={className}>
                    <FieldLabel label={label} required={required} />
                    <FormControl>
                        <Textarea
                            {...textarea}
                            {...field}
                            value={field.value ?? ''}
                            disabled={disabled}
                            aria-required={required || undefined}
                        />
                    </FormControl>
                    {description && <FormDescription>{description}</FormDescription>}
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

export interface SelectOption {
    value: string;
    label: ReactNode;
    disabled?: boolean;
}

export interface SelectFieldProps<T extends FieldValues> extends BaseFieldProps<T> {
    options: SelectOption[];
    placeholder?: string;
}

export function SelectField<T extends FieldValues>({
    name,
    label,
    description,
    required,
    disabled,
    className,
    options,
    placeholder,
}: SelectFieldProps<T>) {
    const { control } = useFormContext<T>();
    const k = useKitText();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={className}>
                    <FieldLabel label={label} required={required} />
                    <Select
                        name={field.name}
                        value={field.value ?? ''}
                        onValueChange={field.onChange}
                        disabled={disabled}
                    >
                        <FormControl>
                            <SelectTrigger
                                ref={field.ref}
                                onBlur={field.onBlur}
                                className="w-full"
                                aria-required={required || undefined}
                            >
                                <SelectValue placeholder={placeholder ?? k('form.select')} />
                            </SelectTrigger>
                        </FormControl>
                        <SelectContent>
                            {options.map((option) => (
                                <SelectItem key={option.value} value={option.value} disabled={option.disabled}>
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {description && <FormDescription>{description}</FormDescription>}
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

export interface RadioOption extends SelectOption {
    description?: ReactNode;
}

export interface RadioGroupFieldProps<T extends FieldValues> extends BaseFieldProps<T> {
    options: RadioOption[];
    /** `row` puts the choices side by side from the small breakpoint up (short labels). */
    orientation?: 'column' | 'row';
}

/** A few choices that all stay visible (kind upload/paper, required/optional/hidden). Value: string. */
export function RadioGroupField<T extends FieldValues>({
    name,
    label,
    description,
    required,
    disabled,
    className,
    options,
    orientation = 'column',
}: RadioGroupFieldProps<T>) {
    const { control } = useFormContext<T>();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={className}>
                    <FieldLabel id={`${field.name}-label`} label={label} required={required} />
                    {description && <FormDescription>{description}</FormDescription>}
                    <FormControl>
                        <RadioGroup
                            aria-labelledby={`${field.name}-label`}
                            ref={field.ref}
                            name={field.name}
                            value={field.value ?? ''}
                            onValueChange={field.onChange}
                            disabled={disabled}
                            aria-required={required || undefined}
                            className={cn(orientation === 'row' && 'sm:flex sm:flex-wrap sm:gap-x-6')}
                        >
                            {options.map((option) => {
                                const id = `${field.name}-${option.value}`;

                                return (
                                    <div key={option.value} className="flex items-start gap-2">
                                        <RadioGroupItem
                                            id={id}
                                            value={option.value}
                                            disabled={option.disabled}
                                            className="mt-0.5"
                                        />
                                        <label htmlFor={id} className="grid gap-0.5 text-sm leading-snug">
                                            <span className="font-medium">{option.label}</span>
                                            {option.description && (
                                                <span className="text-muted-foreground">{option.description}</span>
                                            )}
                                        </label>
                                    </div>
                                );
                            })}
                        </RadioGroup>
                    </FormControl>
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

type ToggleFieldProps<T extends FieldValues> = BaseFieldProps<T>;

function ToggleField<T extends FieldValues>({
    kind,
    name,
    label,
    description,
    required,
    disabled,
    className,
}: ToggleFieldProps<T> & { kind: 'checkbox' | 'switch' }) {
    const { control } = useFormContext<T>();
    const Control = kind === 'checkbox' ? Checkbox : Switch;

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={cn('flex items-start gap-3', className)}>
                    <FormControl>
                        <Control
                            ref={field.ref}
                            name={field.name}
                            checked={!!field.value}
                            onCheckedChange={(checked) => field.onChange(checked === true)}
                            onBlur={field.onBlur}
                            disabled={disabled}
                            aria-required={required || undefined}
                            className="mt-0.5"
                        />
                    </FormControl>
                    <div className="grid gap-1.5">
                        <FieldLabel label={label} required={required} />
                        {description && <FormDescription>{description}</FormDescription>}
                        <FormMessage />
                    </div>
                </FormItem>
            )}
        />
    );
}

/** One checkbox with its label beside it (agreements, statements). Value: boolean. */
export function CheckboxField<T extends FieldValues>(props: ToggleFieldProps<T>) {
    return <ToggleField kind="checkbox" {...props} />;
}

/** On/off switch with its label beside it (settings). Value: boolean. */
export function SwitchField<T extends FieldValues>(props: ToggleFieldProps<T>) {
    return <ToggleField kind="switch" {...props} />;
}

export interface FileFieldProps<T extends FieldValues>
    extends BaseFieldProps<T>, Pick<FileDropProps, 'accept' | 'maxSize' | 'maxFiles' | 'multiple' | 'hint'> {}

/** FileDrop as a form field. Value: File[]; the form's upload progress shows under it. */
export function FileField<T extends FieldValues>({
    name,
    label,
    description,
    required,
    disabled,
    className,
    ...drop
}: FileFieldProps<T>) {
    const { control } = useFormContext<T>();
    const { progress } = useSpmbFormStatus();

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={className}>
                    <FieldLabel label={label} required={required} />
                    <FormControl>
                        <FileDrop
                            {...drop}
                            name={field.name}
                            value={field.value ?? []}
                            onChange={field.onChange}
                            onBlur={field.onBlur}
                            disabled={disabled}
                            progress={progress}
                        />
                    </FormControl>
                    {description && <FormDescription>{description}</FormDescription>}
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}

/** Submit button that shows a spinner and "Menyimpan…" while the form is sent. */
export function SubmitButton({ children, disabled, ...props }: ComponentProps<typeof Button>) {
    const { processing } = useSpmbFormStatus();
    const k = useKitText();

    return (
        <Button type="submit" disabled={processing || disabled} aria-busy={processing || undefined} {...props}>
            {processing && <Icon name="loading" className="animate-spin" />}
            {processing ? k('form.saving') : (children ?? k('form.submit'))}
        </Button>
    );
}
