import type { ReactNode } from 'react';

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';

export interface ListCardProps {
    id?: string;
    title: ReactNode;
    intro?: ReactNode;
    icon?: IconName;
    /** Buttons beside the title (add); they move under the title on phones. */
    action?: ReactNode;
    children: ReactNode;
}

/** One list block of a registration-setup page: title, a line of help, the add button and the list. */
export function ListCard({ id, title, intro, icon, action, children }: ListCardProps) {
    return (
        <Card id={id} className="scroll-mt-20">
            <CardHeader className="flex flex-col gap-3 px-4 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                <div className="flex min-w-0 items-start gap-3">
                    {icon && (
                        <span className="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <Icon name={icon} className="size-5" aria-hidden />
                        </span>
                    )}
                    <div className="flex min-w-0 flex-col gap-1">
                        <CardTitle className="text-base">{title}</CardTitle>
                        {intro && <CardDescription>{intro}</CardDescription>}
                    </div>
                </div>
                {action && <div className="flex shrink-0 flex-wrap gap-2">{action}</div>}
            </CardHeader>
            <CardContent className="px-4 sm:px-6">{children}</CardContent>
        </Card>
    );
}
