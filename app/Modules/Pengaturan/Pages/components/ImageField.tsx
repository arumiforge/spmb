import { useWatch } from 'react-hook-form';

import { CheckboxField, FileField } from '@/components/spmb';
import { cn } from '@/lib/utils';

import type { BrandImage } from '../sekolah-form';

/**
 * Upload field of one brand image: the current picture with a "remove" tick box, and a drop area for a new
 * one (a new file replaces the current picture, so the tick box hides while a file is chosen).
 */
export function ImageField({
    image,
    label,
    description,
    currentAlt,
    removeLabel,
    noneLabel,
}: {
    image: BrandImage;
    label: string;
    description?: string;
    currentAlt: string;
    removeLabel: string;
    noneLabel?: string;
}) {
    const chosen = useWatch({ name: image.key }) as File[] | undefined;
    const removing = useWatch({ name: `remove_${image.key}` }) === true;
    const hasNew = Array.isArray(chosen) && chosen.length > 0;

    return (
        <div className="flex flex-col gap-3">
            <FileField
                name={image.key}
                label={label}
                description={description}
                accept={image.accept}
                maxSize={image.maxSize}
            />
            {image.url ? (
                <div className="flex flex-wrap items-center gap-4 rounded-md border p-3">
                    <img
                        src={image.url}
                        alt={currentAlt}
                        className={cn(
                            'max-h-20 max-w-full object-contain',
                            image.slide && 'h-20 w-auto rounded-md object-cover',
                            (removing || hasNew) && 'opacity-40',
                        )}
                    />
                    {!hasNew && <CheckboxField name={`remove_${image.key}`} label={removeLabel} />}
                </div>
            ) : (
                noneLabel && <p className="text-sm text-muted-foreground">{noneLabel}</p>
            )}
        </div>
    );
}
