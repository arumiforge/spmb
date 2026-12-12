import { Checkbox } from '@/components/ui/checkbox';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { DaftarStatement } from '../../daftar/types';

export interface StaffStatementsProps {
    statements: DaftarStatement[];
    ticked: ReadonlySet<number>;
    onToggle: (id: number, on: boolean) => void;
    error?: string;
}

/**
 * The statements of the chosen class on the backup form (D-116). Staff read each one to the parent or
 * guardian and tick it only when they agree; required ones must be ticked before saving.
 */
export function StaffStatements({ statements, ticked, onToggle, error }: StaffStatementsProps) {
    const t = useT();

    if (statements.length === 0) {
        return <p className="text-sm text-muted-foreground">{t('PendaftarForm.statementsNone')}</p>;
    }

    return (
        <fieldset className="flex flex-col gap-3" aria-describedby={error ? 'staff-statements-error' : undefined}>
            <legend className="mb-1 text-sm font-medium">{t('PendaftarForm.confirmedBy')}</legend>
            <ul className="flex flex-col gap-3">
                {statements.map((statement) => {
                    const id = `staff-statement-${statement.code}`;
                    const on = ticked.has(statement.id);

                    return (
                        <li key={statement.id} className="flex items-start gap-3">
                            <Checkbox
                                id={id}
                                data-testid={id}
                                checked={on}
                                onCheckedChange={(checked) => onToggle(statement.id, checked === true)}
                                aria-required={statement.required || undefined}
                                aria-invalid={error && statement.required && !on ? true : undefined}
                                className="mt-0.5"
                            />
                            <label htmlFor={id} className="text-sm leading-snug">
                                {statement.text}
                                {statement.required && (
                                    <span aria-hidden="true" className="ms-1 text-destructive">
                                        *
                                    </span>
                                )}
                            </label>
                        </li>
                    );
                })}
            </ul>
            {error && (
                <p id="staff-statements-error" role="alert" className="flex items-start gap-2 text-sm text-destructive">
                    <Icon name="alert-circle" className="mt-0.5 size-4" />
                    {error}
                </p>
            )}
        </fieldset>
    );
}
