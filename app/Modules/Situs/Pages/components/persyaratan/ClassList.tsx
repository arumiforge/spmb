import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { EmptyNote, Section } from './Section';

type ClassItem = App.Modules.Situs.Data.PersyaratanClassData;

/** The open classes, as cards in a responsive grid. */
export function ClassList({ classes }: { classes: ClassItem[] }) {
    const t = useT();

    return (
        <Section
            id="kelas"
            icon="school"
            title={t('SitusPersyaratan.classes.title')}
            lead={classes.length > 0 ? t('SitusPersyaratan.classes.lead') : undefined}
        >
            {classes.length === 0 ? (
                <EmptyNote>{t('SitusPersyaratan.classes.empty')}</EmptyNote>
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {classes.map((item) => (
                        <li key={item.code}>
                            <Card className="h-full">
                                <CardContent className="flex gap-3">
                                    <Icon name="checkmark-badge-01" className="mt-0.5 size-5 text-primary" />
                                    <div className="min-w-0">
                                        <h3 className="font-semibold break-words">{item.name}</h3>
                                        {item.description && (
                                            <p className="mt-1 text-sm text-muted-foreground">{item.description}</p>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        </li>
                    ))}
                </ul>
            )}
        </Section>
    );
}
