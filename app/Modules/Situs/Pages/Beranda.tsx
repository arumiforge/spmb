import { Head, usePage } from '@inertiajs/react';

import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { Hero } from './beranda/Hero';
import { HowToSteps } from './beranda/HowToSteps';
import { Section } from './beranda/Section';
import { FaqTeaser, RequirementsTeaser, WaveTimeline } from './beranda/Teasers';
import { ContactMap } from './situs/ContactMap';
import { hasContact } from './situs/logic';
import type { BerandaProps } from './situs/types';

/**
 * The public home page at "/" (FR-WEB-01, overhaul stage 7), rendered on the server (D-142): hero with the
 * registration state, "Cara mendaftar", the waves, the requirements and Q&A teasers, and the location with
 * contacts and map. Every section is left out when its data is empty, so the page works with any set of
 * modules switched on. The news ticker and the popup come with PublicLayout.
 */
export default function Beranda() {
    const { site, steps, waves, documents, questions, map, links } = usePage<BerandaProps>().props;
    const t = useT();
    const contactShown = hasContact(site.contact) || Boolean(map.embedUrl);
    // The shown sections alternate between the page and a muted band, whatever is left out.
    const shown = [
        steps && 'steps',
        waves.length > 0 && 'waves',
        documents.length > 0 && 'documents',
        questions.length > 0 && 'questions',
        contactShown && 'contact',
    ].filter(Boolean);
    const muted = (name: string) => shown.indexOf(name) % 2 === 1;

    return (
        <PublicLayout>
            <Head title={site.tagline} />
            <Hero />
            {steps && <HowToSteps muted={muted('steps')} />}
            {waves.length > 0 && <WaveTimeline waves={waves} schedule={links.schedule} muted={muted('waves')} />}
            {documents.length > 0 && (
                <RequirementsTeaser
                    documents={documents}
                    requirements={links.requirements}
                    muted={muted('documents')}
                />
            )}
            {questions.length > 0 && <FaqTeaser questions={questions} qa={links.qa} muted={muted('questions')} />}
            {contactShown && (
                <Section
                    id="kontak"
                    title={t('SitusPublik.home.contactTitle')}
                    intro={t('SitusPublik.home.contactIntro')}
                    muted={muted('contact')}
                    testId="contact-section"
                >
                    <ContactMap contact={site.contact} map={map} />
                </Section>
            )}
        </PublicLayout>
    );
}
