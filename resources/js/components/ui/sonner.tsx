import type { CSSProperties } from 'react';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

import { Icon } from '@/icons/Icon';

/** shadcn/ui Sonner toaster themed with the app's tokens (no next-themes: the caller passes `theme`). */
function Toaster({ theme = 'light', ...props }: ToasterProps) {
    return (
        <Sonner
            theme={theme}
            className="toaster group"
            icons={{
                success: <Icon name="checkmark-circle-02" className="size-4" />,
                info: <Icon name="information-circle" className="size-4" />,
                warning: <Icon name="alert-02" className="size-4" />,
                error: <Icon name="alert-circle" className="size-4" />,
                loading: <Icon name="loading" className="size-4 animate-spin" />,
                close: <Icon name="cancel-01" className="size-3" />,
            }}
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                    '--border-radius': 'var(--radius)',
                } as CSSProperties
            }
            {...props}
        />
    );
}

export { Toaster };
