import type { ReactElement } from 'react';

import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useT } from '@/lib/i18n';

import { ReasonDialog } from './ReasonDialog';
import type { Placement } from './types';

export interface PlacementDialogProps {
    placement: Placement;
    action: string;
    trigger: ReactElement;
}

/**
 * Move to another class or wave (D-251): the number and the first choice stay; a wave whose quota is full cannot be
 * picked (the server checks again inside a lock).
 */
export function PlacementDialog({ placement, action, trigger }: PlacementDialogProps) {
    const t = useT();

    return (
        <ReasonDialog
            id="placement"
            trigger={trigger}
            title={t('PendaftaranStafDetail.ui.placement.title')}
            description={t('PendaftaranStafDetail.ui.placement.description')}
            confirmLabel={t('PendaftaranStafDetail.ui.placement.save')}
            action={action}
            method="put"
            initial={{ class_type_id: placement.class_type_id, wave_id: placement.wave_id }}
        >
            {(data, set, errors) => (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="placement-class">{t('PendaftaranStafDetail.ui.placement.classType')}</Label>
                        <Select
                            value={String(data.class_type_id)}
                            onValueChange={(value) => set('class_type_id', Number(value))}
                        >
                            <SelectTrigger
                                id="placement-class"
                                className="w-full"
                                aria-invalid={errors.class_type_id ? true : undefined}
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {placement.classes.map((option) => (
                                    <SelectItem key={option.id} value={String(option.id)}>
                                        {option.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {errors.class_type_id ? (
                            <p role="alert" className="text-sm text-destructive">
                                {errors.class_type_id}
                            </p>
                        ) : null}
                    </div>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="placement-wave">{t('PendaftaranStafDetail.ui.placement.wave')}</Label>
                        <Select value={String(data.wave_id)} onValueChange={(value) => set('wave_id', Number(value))}>
                            <SelectTrigger
                                id="placement-wave"
                                className="w-full"
                                aria-invalid={errors.wave_id ? true : undefined}
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {placement.waves.map((option) => {
                                    const blocked = option.full && option.id !== placement.wave_id;

                                    return (
                                        <SelectItem key={option.id} value={String(option.id)} disabled={blocked}>
                                            {blocked
                                                ? t('PendaftaranStafDetail.ui.placement.full', { name: option.name })
                                                : option.name}
                                        </SelectItem>
                                    );
                                })}
                            </SelectContent>
                        </Select>
                        {errors.wave_id ? (
                            <p role="alert" className="text-sm text-destructive">
                                {errors.wave_id}
                            </p>
                        ) : null}
                    </div>
                </div>
            )}
        </ReasonDialog>
    );
}
