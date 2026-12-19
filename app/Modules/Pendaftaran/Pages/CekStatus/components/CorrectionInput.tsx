import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Textarea } from '@/components/ui/textarea';

import type { CorrectionField } from './types';

interface Props {
    field: CorrectionField;
    value: string;
    error?: string;
    regionHint: string;
    onChange: (value: string) => void;
}

const selectClass =
    'h-11 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm';

/**
 * One field of the corrections page. Region names are plain text here (the code is cleared on the server when a
 * name changes), so no region lists are loaded.
 */
export function CorrectionInput({ field, value, error, regionHint, onChange }: Props) {
    const id = `cek-status-ubah-${field.key}`;
    const help = field.type === 'region' ? (field.help ?? regionHint) : field.help;
    const describedBy =
        [help ? `${id}-help` : null, error ? `${id}-error` : null].filter(Boolean).join(' ') || undefined;
    const common = {
        id,
        name: field.key,
        'aria-invalid': error ? true : undefined,
        'aria-describedby': describedBy,
        'aria-required': field.required || undefined,
        'data-testid': id,
    } as const;

    return (
        <div className="flex flex-col gap-2">
            <Label htmlFor={field.type === 'choice' && field.choices.length <= 4 ? undefined : id} id={`${id}-label`}>
                {field.label}
                {field.required && <span aria-hidden="true"> *</span>}
            </Label>
            <Control field={field} value={value} common={common} onChange={onChange} />
            {help && (
                <p id={`${id}-help`} className="text-sm text-muted-foreground">
                    {help}
                </p>
            )}
            {error && (
                <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
        </div>
    );
}

interface ControlProps {
    field: CorrectionField;
    value: string;
    common: {
        id: string;
        name: string;
        'aria-invalid': true | undefined;
        'aria-describedby': string | undefined;
        'aria-required': true | undefined;
        'data-testid': string;
    };
    onChange: (value: string) => void;
}

function Control({ field, value, common, onChange }: ControlProps) {
    if (field.type === 'long_text') {
        return (
            <Textarea
                {...common}
                rows={3}
                maxLength={field.max ?? undefined}
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
        );
    }

    if (field.type === 'choice' && field.choices.length <= 4) {
        return (
            <RadioGroup
                id={common.id}
                aria-labelledby={`${common.id}-label`}
                aria-invalid={common['aria-invalid']}
                aria-describedby={common['aria-describedby']}
                data-testid={common['data-testid']}
                value={value}
                onValueChange={onChange}
                className="gap-2"
            >
                {field.choices.map((choice) => (
                    <div key={choice.value} className="flex items-center gap-2">
                        <RadioGroupItem value={choice.value} id={`${common.id}-${choice.value}`} />
                        <Label htmlFor={`${common.id}-${choice.value}`} className="font-normal">
                            {choice.label}
                        </Label>
                    </div>
                ))}
            </RadioGroup>
        );
    }

    if (field.type === 'choice') {
        return (
            <select
                {...common}
                className={selectClass}
                value={value}
                onChange={(event) => onChange(event.target.value)}
            >
                <option value="" />
                {field.choices.map((choice) => (
                    <option key={choice.value} value={choice.value}>
                        {choice.label}
                    </option>
                ))}
            </select>
        );
    }

    const numeric = field.type === 'digits' || field.type === 'number';

    return (
        <Input
            {...common}
            type={field.type === 'email' ? 'email' : field.type === 'phone' ? 'tel' : 'text'}
            inputMode={numeric ? 'numeric' : field.type === 'phone' ? 'tel' : undefined}
            dir={field.type === 'email' || field.type === 'phone' || numeric ? 'ltr' : undefined}
            autoComplete={field.type === 'email' ? 'email' : field.type === 'phone' ? 'tel' : undefined}
            maxLength={field.digits ?? field.max ?? undefined}
            className="h-11"
            value={value}
            onChange={(event) => onChange(event.target.value)}
        />
    );
}
