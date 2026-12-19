import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { Section } from './Section';

type Statement = App.Modules.Situs.Data.PersyaratanStatementData;
type ClassItem = App.Modules.Situs.Data.PersyaratanClassData;

/** Statements the applicant agrees to: those for every class, then those of one class. Hidden when there are none. */
export function StatementList({ statements, classes }: { statements: Statement[]; classes: ClassItem[] }) {
    const t = useT();
    const perClass = classes.filter((item) => item.statements.length > 0);

    if (statements.length === 0 && perClass.length === 0) {
        return null;
    }

    return (
        <Section
            id="pernyataan"
            icon="task-done-02"
            title={t('SitusPersyaratan.statements.title')}
            lead={t('SitusPersyaratan.statements.lead')}
        >
            <Card>
                <CardContent className="space-y-6">
                    {statements.length > 0 && <Statements items={statements} />}
                    {perClass.map((item) => (
                        <div key={item.code}>
                            <h3 className="mb-2 text-sm font-semibold text-muted-foreground">
                                {t('SitusPersyaratan.statements.forClass', { class: item.name })}
                            </h3>
                            <Statements items={item.statements} />
                        </div>
                    ))}
                </CardContent>
            </Card>
        </Section>
    );
}

function Statements({ items }: { items: Statement[] }) {
    const t = useT();

    return (
        <ul className="space-y-3">
            {items.map((statement, index) => (
                <li key={index} className="flex gap-3">
                    <Icon name="tick-02" className="mt-0.5 size-5 text-primary" />
                    <p className="min-w-0 flex-1">
                        {statement.text}{' '}
                        {!statement.required && (
                            <Badge variant="secondary" className="ms-1 align-middle">
                                {t('SitusPersyaratan.statements.optional')}
                            </Badge>
                        )}
                    </p>
                </li>
            ))}
        </ul>
    );
}
