import { useForm } from '@inertiajs/react';
import { useMemo, useState, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { fieldValue, isVisible } from '../../../components/answers';
import { FieldInput } from '../../../components/Fields';
import type { FormFieldProps, StepAnswers } from '../../../components/types';
import type { EditStep } from './types';

export interface EditFormProps {
    steps: EditStep[];
    values: StepAnswers;
    action: string;
    onDone: () => void;
}

/**
 * Staff edit of the registration's data (D-251): the form's own fields and rules, then a dialog asks why before
 * saving. Only changed fields are checked on the server; errors come back as `answers.<key>`.
 */
export function EditForm({ steps, values, action, onDone }: EditFormProps) {
    const t = useT();
    const [asking, setAsking] = useState(false);
    const [answers, setAnswers] = useState<StepAnswers>(values);
    const form = useForm({ reason: '' });
    const errors = form.errors as Record<string, string | undefined>;

    const controllers = useMemo(() => {
        const keys = new Set<string>();
        steps.forEach((step) =>
            step.sections.forEach((section) =>
                section.fields.forEach((field) => {
                    if (field.visible_if) {
                        keys.add(field.visible_if.field);
                    }
                }),
            ),
        );

        return keys;
    }, [steps]);

    const change = (patch: StepAnswers) => setAnswers((current) => ({ ...current, ...patch }));

    const ask = (event: FormEvent) => {
        event.preventDefault();
        form.clearErrors();
        setAsking(true);
    };

    const save = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, answers }));
        form.put(action, {
            preserveScroll: true,
            onSuccess: () => {
                setAsking(false);
                onDone();
            },
            onError: (next) => {
                if (!('reason' in next)) {
                    setAsking(false);
                }
            },
        });
    };

    const fieldErrors = Object.keys(errors).filter((key) => key.startsWith('answers.') || key === 'form');

    return (
        <form onSubmit={ask} noValidate className="flex flex-col gap-4" data-testid="detail-edit-form">
            {fieldErrors.length > 0 ? (
                <p role="alert" className="rounded-md border border-destructive/40 p-3 text-sm text-destructive">
                    {errors.form ?? t('PendaftaranStafDetail.ui.edit.fixErrors')}
                </p>
            ) : null}
            {steps.map((step) => {
                const stepFields: FormFieldProps[] = step.sections.flatMap((section) => section.fields);

                return step.sections.map((section) => {
                    const shown = section.fields.filter((field) => isVisible(field, answers));

                    if (shown.length === 0) {
                        return null;
                    }

                    return (
                        <Card key={`${step.key}-${section.key}`}>
                            <CardHeader>
                                <CardTitle>
                                    <h2 className="text-base font-semibold">{section.label}</h2>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                {shown.map((field) => (
                                    <div key={field.key} className="min-w-0">
                                        <FieldInput
                                            field={field}
                                            answers={answers}
                                            value={fieldValue(field, answers, controllers)}
                                            stepFields={stepFields}
                                            classes={[]}
                                            error={errors[`answers.${field.key}`]}
                                            onChange={change}
                                        />
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    );
                });
            })}
            <div className="sticky bottom-0 z-10 -mx-1 flex flex-col-reverse gap-2 border-t bg-background/95 px-1 py-3 backdrop-blur sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('PendaftaranStafDetail.ui.edit.cancel')}
                </Button>
                <Button type="submit">
                    <Icon name="floppy-disk" aria-hidden="true" />
                    {t('PendaftaranStafDetail.ui.edit.save')}
                </Button>
            </div>
            <Dialog open={asking} onOpenChange={setAsking}>
                <DialogContent>
                    <div className="flex flex-col gap-4">
                        <DialogHeader>
                            <DialogTitle>{t('PendaftaranStafDetail.ui.edit.reasonTitle')}</DialogTitle>
                            <DialogDescription>{t('PendaftaranStafDetail.ui.edit.reasonBody')}</DialogDescription>
                        </DialogHeader>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="edit-reason">{t('PendaftaranStafDetail.ui.reason.label')}</Label>
                            <Textarea
                                id="edit-reason"
                                name="reason"
                                rows={3}
                                maxLength={500}
                                required
                                value={form.data.reason}
                                placeholder={t('PendaftaranStafDetail.ui.reason.placeholder')}
                                aria-invalid={errors.reason ? true : undefined}
                                aria-describedby={`edit-reason-hint${errors.reason ? ' edit-reason-error' : ''}`}
                                onChange={(event) => form.setData('reason', event.target.value)}
                            />
                            <p id="edit-reason-hint" className="text-sm text-muted-foreground">
                                {t('PendaftaranStafDetail.ui.reason.hint')}
                            </p>
                            {errors.reason ? (
                                <p id="edit-reason-error" role="alert" className="text-sm text-destructive">
                                    {errors.reason}
                                </p>
                            ) : null}
                        </div>
                        <DialogFooter className="gap-2">
                            <Button type="button" variant="outline" onClick={() => setAsking(false)}>
                                {t('PendaftaranStafDetail.ui.reason.cancelButton')}
                            </Button>
                            <Button type="button" onClick={save} disabled={form.processing}>
                                {t('PendaftaranStafDetail.ui.edit.save')}
                            </Button>
                        </DialogFooter>
                    </div>
                </DialogContent>
            </Dialog>
        </form>
    );
}
