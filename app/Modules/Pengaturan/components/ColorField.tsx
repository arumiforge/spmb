import type { ReactNode } from 'react';
import { useFormContext, useWatch } from 'react-hook-form';

import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export interface ColorFieldProps {
    /** Form field holding a `#rrggbb` colour. */
    name: string;
    label: ReactNode;
    description?: ReactNode;
    /** Shown in the preview while the field is empty (the catalogue default). */
    fallback?: string;
    disabled?: boolean;
    className?: string;
}

const HEX = /^#[0-9a-f]{6}$/i;

/** Relative luminance of a `#rrggbb` colour (WCAG 2). */
function luminance(hex: string): number {
    const channels = [1, 3, 5].map((start) => parseInt(hex.slice(start, start + 2), 16) / 255);
    const [r, g, b] = channels.map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)) as [
        number,
        number,
        number,
    ];

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

/** Contrast ratio of white text on `hex` (1 to 21). */
export function contrastWithWhite(hex: string): number {
    return 1.05 / (luminance(hex) + 0.05);
}

/**
 * A brand colour: colour picker plus hex input, a sample button in that colour and a hint whether white text on
 * it is easy to read (WCAG AA, 4.5:1). The hint only advises; the server accepts any valid colour.
 */
export function ColorField({ name, label, description, fallback = '#2563eb', disabled, className }: ColorFieldProps) {
    const t = useT();
    const { control } = useFormContext();
    const value: unknown = useWatch({ control, name });
    const colour = typeof value === 'string' && HEX.test(value) ? value : fallback;
    const readable = contrastWithWhite(colour) >= 4.5;

    return (
        <FormField
            control={control}
            name={name}
            render={({ field }) => (
                <FormItem className={className}>
                    <FormLabel>{label}</FormLabel>
                    <div className="flex flex-wrap items-center gap-3">
                        <div className="flex items-center gap-3">
                            <input
                            type="color"
                            aria-label={t('Pengaturan.color.pick')}
                            value={colour}
                            disabled={disabled}
                            onChange={(event) => field.onChange(event.target.value)}
                            className="h-10 w-14 shrink-0 cursor-pointer rounded-md border bg-background p-1 disabled:cursor-not-allowed"
                        />
                        <FormControl>
                            <Input
                                {...field}
                                value={field.value ?? ''}
                                placeholder={fallback}
                                disabled={disabled}
                                spellCheck={false}
                                autoComplete="off"
                                dir="ltr"
                                className="w-32 font-mono uppercase"
                            />
                            </FormControl>
                        </div>
                        <span
                            aria-hidden="true"
                            className="inline-flex h-9 items-center rounded-md px-4 text-sm font-medium text-white"
                            // The school's own colour, previewed as the visitor will see it.
                            style={{ backgroundColor: colour }}
                        >
                            {t('Pengaturan.color.preview')}
                        </span>
                    </div>
                    {description && <FormDescription>{description}</FormDescription>}
                    <p
                        aria-live="polite"
                        className={cn('text-sm', readable ? 'text-muted-foreground' : 'text-amber-800 dark:text-amber-200')}
                    >
                        {readable ? t('Pengaturan.color.contrastGood') : t('Pengaturan.color.contrastLow')}
                    </p>
                    <FormMessage />
                </FormItem>
            )}
        />
    );
}
