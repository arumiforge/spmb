import { useT } from '@/lib/i18n';

import { HomeSection } from './HomeSection';
import type { BerandaPhoto } from './types';

interface PhotosProps {
    title: string | null;
    photos: BerandaPhoto[];
    school: string;
    muted: boolean;
}

/** The other branding photos, below the fold: lazy, with their box reserved so nothing jumps. */
export function Photos({ title, photos, school, muted }: PhotosProps) {
    const t = useT();

    if (photos.length === 0) {
        return null;
    }

    return (
        <HomeSection id="photos" title={title ?? t('SitusBeranda.photos.title')} muted={muted}>
            <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {photos.map((photo) => (
                    <li key={photo.src}>
                        <img
                            src={photo.src}
                            width={photo.width}
                            height={photo.height}
                            sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                            alt={t('SitusBeranda.photoAlt', { school })}
                            loading="lazy"
                            decoding="async"
                            className="aspect-[3/2] w-full rounded-xl object-cover"
                            data-testid="home-photo"
                        />
                    </li>
                ))}
            </ul>
        </HomeSection>
    );
}
