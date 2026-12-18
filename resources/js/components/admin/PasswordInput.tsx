import { useState, type ComponentProps } from 'react';

import { Input } from '@/components/ui/input';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

/** Password field with a show/hide button at the end (as the old sign-in form). */
export function PasswordInput({
    className,
    showLabel,
    hideLabel,
    ...props
}: Omit<ComponentProps<'input'>, 'type'> & { showLabel: string; hideLabel: string }) {
    const [visible, setVisible] = useState(false);

    return (
        <div className="relative">
            <Input type={visible ? 'text' : 'password'} className={cn('pe-10', className)} {...props} />
            <button
                type="button"
                aria-pressed={visible}
                onClick={() => setVisible((value) => !value)}
                className="absolute inset-y-0 end-0 flex items-center px-3 text-muted-foreground hover:text-foreground"
            >
                <Icon name={visible ? 'view-off' : 'view'} className="size-4" />
                <span className="sr-only">{visible ? hideLabel : showLabel}</span>
            </button>
        </div>
    );
}

/** Message under a field; the server's message wins over the browser check. */
export function FieldError({ id, message }: { id: string; message?: string }) {
    return message ? (
        <p id={id} className="text-sm text-destructive">
            {message}
        </p>
    ) : null;
}
