import { EmptyState } from '@/components/spmb';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useT } from '@/lib/i18n';

import type { DataSection } from './types';

/** The registration's answers, read-only, labelled by the form definition (one card per section). */
export function DataView({ sections }: { sections: DataSection[] }) {
    const t = useT();
    const filled = sections.filter((section) => section.items.length > 0);

    if (filled.length === 0) {
        return <EmptyState compact title={t('PendaftaranStafDetail.ui.data.nothing')} />;
    }

    return (
        <div className="flex flex-col gap-4">
            {filled.map((section) => (
                <Card key={section.key} data-testid={`detail-section-${section.key}`}>
                    <CardHeader>
                        <CardTitle>
                            <h2 className="text-base font-semibold">{section.label}</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                            {section.items.map((item) => (
                                <div key={item.key} className="flex min-w-0 flex-col gap-0.5">
                                    <dt className="text-sm text-muted-foreground">{item.label}</dt>
                                    <dd className="break-words">
                                        {item.value ?? (
                                            <span className="text-muted-foreground">
                                                {t('PendaftaranStafDetail.ui.data.empty')}
                                            </span>
                                        )}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}
