import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import type { DataSection, Statement } from './types';

/** Data tab: student, address, parents, contact, origin school, registration facts and the answered statements. */
export function DataTab({ sections, statements }: { sections: DataSection[]; statements: Statement[] }) {
    const t = useT();

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            {sections.map((section) => (
                <Card key={section.key} data-section={section.key} className="gap-4">
                    <CardHeader>
                        <CardTitle>
                            <h3>{section.title}</h3>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-3">
                        {section.note && <p className="text-sm text-muted-foreground">{section.note}</p>}
                        {section.rows.length > 0 && (
                            <dl className="grid gap-x-4 gap-y-2 text-sm sm:grid-cols-[minmax(10rem,1fr)_2fr]">
                                {section.rows.map((row) => (
                                    <div key={row.label} className="contents">
                                        <dt className="text-muted-foreground">{row.label}</dt>
                                        <dd
                                            className={cn(
                                                'font-medium break-words whitespace-pre-line',
                                                row.mono && 'font-mono tabular-nums',
                                            )}
                                        >
                                            {row.value === '' ? t('Pendaftar.empty') : row.value}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                        {!section.note && section.rows.length === 0 && (
                            <p className="text-sm text-muted-foreground">{t('Pendaftar.notFilled')}</p>
                        )}
                    </CardContent>
                </Card>
            ))}
            <Card className="gap-4 lg:col-span-2" data-section="statements">
                <CardHeader>
                    <CardTitle>
                        <h3>{t('Pendaftar.sections.statements')}</h3>
                    </CardTitle>
                    <CardDescription>{t('Pendaftar.statements.intro')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {statements.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('Pendaftar.statements.empty')}</p>
                    ) : (
                        <ul className="flex flex-col divide-y">
                            {statements.map((statement) => (
                                <li key={statement.id} className="flex flex-col gap-1 py-3 first:pt-0 last:pb-0">
                                    <p className="text-sm">{statement.text}</p>
                                    <p className="text-xs text-muted-foreground">
                                        <span
                                            className={cn(
                                                'font-medium',
                                                statement.agreed
                                                    ? 'text-emerald-700 dark:text-emerald-300'
                                                    : 'text-amber-700 dark:text-amber-300',
                                            )}
                                        >
                                            {statement.agreed
                                                ? t('Pendaftar.statements.agreed')
                                                : t('Pendaftar.statements.notAgreed')}
                                        </span>
                                        {' · '}
                                        {t('Pendaftar.statements.version', [String(statement.version)])}
                                        {statement.answeredAt &&
                                            ` · ${t('Pendaftar.statements.answered', [statement.answeredAt])}`}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
