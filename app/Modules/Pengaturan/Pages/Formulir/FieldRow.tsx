import type { ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import type { FieldMode } from './types';

export interface FieldRowProps {
    label: string;
    typeLabel: string;
    mode: FieldMode;
    modes: FieldMode[];
    fixed: boolean;
    personal: boolean;
    custom: boolean;
    /** Label of the yes/no field this one depends on. */
    shownIf?: string;
    errors: string[];
    handle: ReactNode;
    moveButtons: ReactNode;
    onMode: (mode: FieldMode) => void;
    onEdit: () => void;
    onRemove?: () => void;
}

/**
 * One field of the builder: drag handle, the question as the applicant reads it, its badges, the mode select and the
 * edit/remove buttons. Wraps to two lines on a phone.
 */
export function FieldRow(props: FieldRowProps) {
    const t = useT();
    const hidden = props.mode === 'hidden';

    return (
        <div
            data-slot="formulir-field"
            className={cn(
                'flex flex-col gap-3 rounded-lg border bg-card p-3 sm:flex-row sm:items-center',
                props.errors.length > 0 && 'border-destructive',
            )}
        >
            <div className="flex min-w-0 flex-1 items-start gap-2">
                {props.handle}
                <div className={cn('min-w-0 flex-1', hidden && 'text-muted-foreground')}>
                    <p className="font-medium break-words">{props.label}</p>
                    <div className="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                        <span>{props.typeLabel}</span>
                        {props.fixed && <Badge variant="secondary">{t('PengaturanFormulir.form.fixed')}</Badge>}
                        {props.personal && (
                            <Badge variant="outline">
                                <Icon name="lock-key" className="size-3" />
                                {t('PengaturanFormulir.form.personal')}
                            </Badge>
                        )}
                        {props.custom && <Badge variant="outline">{t('PengaturanFormulir.form.custom')}</Badge>}
                    </div>
                    {props.shownIf && (
                        <p className="mt-1 text-xs text-muted-foreground">
                            {t('PengaturanFormulir.form.shown_if', { field: props.shownIf })}
                        </p>
                    )}
                    {props.errors.map((message) => (
                        <p key={message} role="alert" className="mt-1 text-sm text-destructive">
                            {message}
                        </p>
                    ))}
                </div>
            </div>
            <div className="flex items-center gap-1 sm:gap-2">
                {props.fixed ? (
                    <span className="flex-1 ps-1 text-sm text-muted-foreground sm:w-40 sm:flex-none">
                        {t('PengaturanFormulir.modes.required')}
                    </span>
                ) : (
                    <Select value={props.mode} onValueChange={(value) => props.onMode(value as FieldMode)}>
                        <SelectTrigger
                            size="sm"
                            className="min-w-0 flex-1 sm:w-40 sm:flex-none"
                            aria-label={`${t('PengaturanFormulir.form.mode')}: ${props.label}`}
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {props.modes.map((mode) => (
                                <SelectItem key={mode} value={mode}>
                                    {t(`PengaturanFormulir.modes.${mode}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
                <div className="flex items-center">{props.moveButtons}</div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    onClick={props.onEdit}
                    aria-label={`${t('PengaturanFormulir.form.edit')}: ${props.label}`}
                    title={t('PengaturanFormulir.form.edit')}
                >
                    <Icon name="edit-02" />
                </Button>
                {props.onRemove && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        onClick={props.onRemove}
                        aria-label={`${t('PengaturanFormulir.form.remove')}: ${props.label}`}
                        title={t('PengaturanFormulir.form.remove')}
                        className="text-destructive"
                    >
                        <Icon name="delete-02" />
                    </Button>
                )}
            </div>
        </div>
    );
}
