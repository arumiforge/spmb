import { EmptyState, StatusBadge } from '@/components/spmb';
import { Card, CardContent } from '@/components/ui/card';
import { useT } from '@/lib/i18n';

import type { WorkspaceTabProps } from './tab-types';

interface PlaceholderProps {
    area: string;
    group: string;
    status: string;
}

/** Area a later stage builds (payments, equipment): the status and a short note. */
export function PlaceholderTab({ tab }: WorkspaceTabProps<PlaceholderProps>) {
    const t = useT();

    return (
        <Card>
            <CardContent>
                <EmptyState
                    compact
                    icon="task-daily-01"
                    title={t('DaftarUlang.placeholder.title', [tab.props.area])}
                    description={t('DaftarUlang.placeholder.text')}
                    action={<StatusBadge group={tab.props.group} status={tab.props.status} />}
                />
            </CardContent>
        </Card>
    );
}
