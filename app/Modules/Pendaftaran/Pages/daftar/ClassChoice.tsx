import { useFormContext, useFormState, useWatch } from 'react-hook-form';

import { RadioGroupField } from '@/components/spmb/form';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import type { FormValues } from './schema';
import type { DaftarClass } from './types';

/** Class cards (D-115) and the "who fills in this form" question (D-119), before the steps. */
export function ClassChoice({ classes }: { classes: DaftarClass[] }) {
    const t = useT();
    const { control, setValue, clearErrors } = useFormContext<FormValues>();
    const chosen = (useWatch({ control, name: 'class_type_id' }) as string | undefined) ?? '';
    const { errors } = useFormState({ control, name: 'class_type_id' });
    const error = errors.class_type_id?.message;

    return (
        <div className="flex flex-col gap-8">
            <section aria-labelledby="daftar-class-title" className="flex flex-col gap-3">
                <div className="flex flex-col gap-1">
                    <h3 id="daftar-class-title" className="text-lg font-semibold">
                        {t('Daftar.class.title')}
                    </h3>
                    <p className="text-sm text-muted-foreground">{t('Daftar.class.intro')}</p>
                </div>
                <ul className="grid gap-4 sm:grid-cols-2">
                    {classes.map((klass) => {
                        const selected = chosen === String(klass.id);

                        return (
                            <li
                                key={klass.id}
                                className={cn(
                                    'flex flex-col gap-4 rounded-xl border bg-card p-5 shadow-sm transition-colors',
                                    selected && 'border-primary ring-2 ring-primary/30',
                                )}
                            >
                                <div className="flex flex-1 flex-col gap-1">
                                    <p className="font-semibold">
                                        <bdi>{klass.name}</bdi>
                                    </p>
                                    {klass.description && (
                                        <p className="text-sm text-muted-foreground">
                                            <bdi>{klass.description}</bdi>
                                        </p>
                                    )}
                                </div>
                                <Button
                                    type="button"
                                    variant={selected ? 'default' : 'outline'}
                                    data-testid={`daftar-class-${klass.code}`}
                                    aria-pressed={selected}
                                    aria-label={`${selected ? t('Daftar.class.chosen') : t('Daftar.class.choose')}: ${klass.name}`}
                                    onClick={() => {
                                        setValue('class_type_id', String(klass.id), { shouldDirty: true });
                                        clearErrors('class_type_id');
                                    }}
                                >
                                    {selected && <Icon name="tick-02" />}
                                    {selected ? t('Daftar.class.chosen') : t('Daftar.class.choose')}
                                </Button>
                            </li>
                        );
                    })}
                </ul>
                {error && (
                    <p role="alert" className="flex items-start gap-2 text-sm text-destructive">
                        <Icon name="alert-circle" className="mt-0.5 size-4" />
                        {String(error)}
                    </p>
                )}
            </section>

            <RadioGroupField
                name="method"
                label={t('Daftar.method.label')}
                description={t('Daftar.method.help')}
                required
                options={[
                    { value: 'mandiri', label: t('Daftar.method.options.mandiri') },
                    { value: 'dibantu', label: t('Daftar.method.options.dibantu') },
                ]}
            />
        </div>
    );
}
