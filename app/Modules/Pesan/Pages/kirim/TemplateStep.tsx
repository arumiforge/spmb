import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import type { Template } from './types';

/** Step 1: one switched-on template, with its text shown so the user knows what goes out. */
export function TemplateStep({
    templates,
    value,
    onChange,
    error,
    templatesUrl,
}: {
    templates: Template[];
    value: number | null;
    onChange: (id: number) => void;
    error?: string;
    templatesUrl: string | null;
}) {
    const t = useT();

    if (templates.length === 0) {
        return (
            <EmptyState
                compact
                icon="message-multiple-01"
                title={t('Pesan.templateNone')}
                description={t('Pesan.templateNoneText')}
                action={
                    templatesUrl ? (
                        <Button asChild variant="outline">
                            <a href={templatesUrl}>{t('Pesan.templateLink')}</a>
                        </Button>
                    ) : undefined
                }
            />
        );
    }

    return (
        <fieldset className="flex flex-col gap-3">
            <legend className="sr-only">{t('Pesan.templateTitle')}</legend>
            <p className="text-sm text-muted-foreground">{t('Pesan.templateIntro')}</p>
            {error && (
                <p className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}
            <RadioGroup
                value={value === null ? '' : String(value)}
                onValueChange={(next) => onChange(Number(next))}
                className="grid gap-3 lg:grid-cols-2"
                aria-invalid={error ? true : undefined}
            >
                {templates.map((template) => {
                    const id = `templat-${template.id}`;
                    const checked = value === template.id;

                    return (
                        <Label
                            key={template.id}
                            htmlFor={id}
                            className={cn(
                                'flex min-w-0 cursor-pointer items-start gap-3 rounded-md border p-3 font-normal',
                                checked && 'border-primary bg-primary/5',
                            )}
                        >
                            <RadioGroupItem id={id} value={String(template.id)} className="mt-0.5" />
                            <span className="flex min-w-0 flex-col gap-1">
                                <span className="font-medium">{template.name}</span>
                                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                    <Icon name={template.manual ? 'mail-01' : 'notification-01'} className="size-3.5" />
                                    {template.manual
                                        ? t('Pesan.templateManual')
                                        : t('Pesan.templateEvent', [template.event ?? ''])}
                                </span>
                                <span className="line-clamp-3 text-sm break-words whitespace-pre-line text-muted-foreground">
                                    {template.body}
                                </span>
                            </span>
                        </Label>
                    );
                })}
            </RadioGroup>
        </fieldset>
    );
}
