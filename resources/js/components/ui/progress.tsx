import { Progress as ProgressPrimitive } from 'radix-ui';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

/** shadcn/ui Progress; the indicator grows by width so it fills from the start side in RTL too. */
function Progress({ className, value, ...props }: ComponentProps<typeof ProgressPrimitive.Root>) {
    const percent = Math.min(100, Math.max(0, value ?? 0));

    return (
        <ProgressPrimitive.Root
            data-slot="progress"
            className={cn('relative h-2 w-full overflow-hidden rounded-full bg-primary/20', className)}
            value={value}
            {...props}
        >
            <ProgressPrimitive.Indicator
                data-slot="progress-indicator"
                className="h-full bg-primary transition-[width]"
                style={{ width: `${percent}%` }}
            />
        </ProgressPrimitive.Root>
    );
}

export { Progress };
