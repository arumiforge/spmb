import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import type { PublicPageProps } from '@/components/public/types';
import PublicLayout from '@/layouts/PublicLayout';

import { Hero } from './components/beranda/Hero';
import { KeyDates } from './components/beranda/KeyDates';
import { Photos } from './components/beranda/Photos';
import { Steps } from './components/beranda/Steps';
import { TextSection } from './components/beranda/TextSection';
import type { BerandaProps, BerandaSection } from './components/beranda/types';
import { WavesSection } from './components/beranda/WavesSection';

/**
 * The school's home page (D-235, SSR in id/en/ar). The hero always shows; the bands below follow
 * `site.home_sections` (parsed and defaulted on the server, BerandaSectionData) and are left out while the website
 * module is off or a band has nothing to show.
 */
export default function Beranda() {
    const props = usePage<PublicPageProps<BerandaProps>>().props;
    const shown = props.sections.filter((section) => hasContent(section, props));

    return (
        <>
            <Hero hero={props.hero} waves={props.waves} academicYear={props.academicYear} links={props.links} />
            {shown.map((section, index) => (
                <Band
                    key={`${section.type}-${index}`}
                    section={section}
                    index={index}
                    muted={index % 2 === 0}
                    props={props}
                />
            ))}
        </>
    );
}

function hasContent(section: BerandaSection, props: BerandaProps): boolean {
    switch (section.type) {
        case 'waves':
            return props.waves.length > 0;
        case 'dates':
            return props.keyDates.length > 0;
        case 'steps':
            return props.steps.length > 0;
        case 'photos':
            return props.photos.length > 0;
        case 'text':
            return !!section.body;
    }
}

interface BandProps {
    section: BerandaSection;
    index: number;
    muted: boolean;
    props: PublicPageProps<BerandaProps>;
}

function Band({ section, index, muted, props }: BandProps) {
    switch (section.type) {
        case 'waves':
            return (
                <WavesSection
                    title={section.title}
                    waves={props.waves}
                    locale={props.locale}
                    schedule={props.links.schedule}
                    muted={muted}
                />
            );
        case 'dates':
            return <KeyDates title={section.title} dates={props.keyDates} muted={muted} />;
        case 'steps':
            return <Steps title={section.title} steps={props.steps} locale={props.locale} muted={muted} />;
        case 'photos':
            return <Photos title={section.title} photos={props.photos} school={props.hero.name} muted={muted} />;
        case 'text':
            return <TextSection index={index} title={section.title} body={section.body ?? ''} muted={muted} />;
    }
}

Beranda.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
