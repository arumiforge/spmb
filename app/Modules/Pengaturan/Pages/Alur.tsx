import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { errorsUnder } from './Formulir/helpers';
import type { AlurProps, FlowStage } from './Formulir/types';

/**
 * "Alur pendaftaran" (D-228): the stages an applicant goes through, in their fixed order. Each stage can be switched
 * on or off (registration and announcement always on) and has a few options; a short line says what happens in it.
 */
export default function Alur() {
    const props = usePage<SharedProps & AlurProps>().props;
    const { fixed, errors } = props;
    const t = useT();
    const [stages, setStages] = useState<FlowStage[]>(props.stages);
    const [processing, setProcessing] = useState(false);

    const update = (index: number, change: Partial<FlowStage>) =>
        setStages(stages.map((stage, i) => (i === index ? { ...stage, ...change } : stage)));

    const save = () =>
        router.put('/pengaturan/alur', { stages } as never, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });

    return (
        <form
            className="space-y-4"
            onSubmit={(event) => {
                event.preventDefault();
                save();
            }}
        >
            {errorsUnder(errors, 'definition.stages')
                .filter((message, i, all) => all.indexOf(message) === i)
                .map((message) => (
                    <p key={message} role="alert" className="text-sm text-destructive">
                        {message}
                    </p>
                ))}

            <ol className="space-y-3" aria-label={t('PengaturanFormulir.flow.title')}>
                {stages.map((stage, index) => {
                    const always = fixed.includes(stage.key);
                    const options = Object.keys(stage.options);
                    const title = t(`PengaturanFormulir.stages.${stage.key}.title`);
                    const switchId = `tahap-${stage.key}`;

                    return (
                        <li key={stage.key}>
                            <Card
                                data-slot="alur-stage"
                                className={cn(
                                    'py-4',
                                    !stage.enabled && 'bg-muted/40',
                                    errorsUnder(errors, `definition.stages.${index}`).length > 0 &&
                                        'border-destructive',
                                )}
                            >
                                <CardContent className="flex flex-col gap-3 px-4 sm:px-6">
                                    <div className="flex items-start gap-3">
                                        <span
                                            aria-hidden="true"
                                            className={cn(
                                                'flex size-8 shrink-0 items-center justify-center rounded-full border text-sm font-semibold',
                                                stage.enabled
                                                    ? 'border-primary bg-primary text-primary-foreground'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            {index + 1}
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h2 className="text-base font-semibold">
                                                    <span className="sr-only">
                                                        {t('PengaturanFormulir.flow.stage', { number: index + 1 })}
                                                        :{' '}
                                                    </span>
                                                    {title}
                                                </h2>
                                                {always ? (
                                                    <Badge variant="secondary">
                                                        {t('PengaturanFormulir.flow.always_on')}
                                                    </Badge>
                                                ) : (
                                                    !stage.enabled && (
                                                        <Badge variant="outline">
                                                            {t('PengaturanFormulir.flow.off')}
                                                        </Badge>
                                                    )
                                                )}
                                            </div>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {t(`PengaturanFormulir.stages.${stage.key}.explanation`)}
                                            </p>
                                        </div>
                                        {!always && (
                                            <Switch
                                                id={switchId}
                                                checked={stage.enabled}
                                                onCheckedChange={(checked) => update(index, { enabled: checked })}
                                                aria-label={t('PengaturanFormulir.flow.use', { stage: title })}
                                            />
                                        )}
                                    </div>
                                    {options.length > 0 && stage.enabled && (
                                        <fieldset className="space-y-2 border-t pt-3 sm:ms-11">
                                            <legend className="sr-only">{t('PengaturanFormulir.flow.options')}</legend>
                                            {options.map((option) => {
                                                const optionId = `${switchId}-${option}`;

                                                return (
                                                    <div
                                                        key={option}
                                                        className="flex items-center justify-between gap-3"
                                                    >
                                                        <Label htmlFor={optionId} className="font-normal">
                                                            {t(
                                                                `PengaturanFormulir.stages.${stage.key}.options.${option}`,
                                                            )}
                                                        </Label>
                                                        <Switch
                                                            id={optionId}
                                                            checked={stage.options[option]}
                                                            onCheckedChange={(checked) =>
                                                                update(index, {
                                                                    options: { ...stage.options, [option]: checked },
                                                                })
                                                            }
                                                        />
                                                    </div>
                                                );
                                            })}
                                        </fieldset>
                                    )}
                                </CardContent>
                            </Card>
                        </li>
                    );
                })}
            </ol>

            <div>
                <Button type="submit" disabled={processing}>
                    {t('PengaturanFormulir.flow.save')}
                </Button>
            </div>
        </form>
    );
}

Alur.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
