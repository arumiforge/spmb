import type { PublicPageProps } from '@/components/public/types';

/**
 * Props of the React public pages of the Situs module (overhaul stage 7), built by
 * Modules\Situs\Services\PublicSite, App\Controllers\Home and Modules\Situs\Controllers\Situs. Keep in step.
 * Texts the server already translated: names, descriptions, dates ("12 Januari 2027, 08.00 WIB"), banner text.
 */

/** Wave status from WaveResolver (D-121). */
export type WaveStatus = 'belum_dibuka' | 'aktif' | 'ditutup' | 'selesai';

export interface WaveCard {
    id: number;
    number: number;
    name: string;
    description: string | null;
    status: WaveStatus;
    /** Opening and closing moment, formatted with the time zone label. */
    opens: string;
    closes: string;
    /** "120" (formatted), or null for no limit. */
    quota: string | null;
    /** Test day or range, or null: "akan diinformasikan" (SitusPublik.waves.testPending). */
    test: string | null;
    announcement: string | null;
    reregistration: string | null;
}

/** Registration state: open (online form open), offline (a wave runs, online form off), upcoming, closed. */
export interface RegistrationBanner {
    state: 'open' | 'offline' | 'upcoming' | 'closed';
    text: string;
}

export interface RequirementDocument {
    id: number;
    code: string;
    name: string;
    description: string | null;
    required: boolean;
    /** upload: a file; paper: the original is brought to the school (D-118). */
    kind: 'upload' | 'paper';
    /** An upload asked inside the registration form (otherwise uploaded on Cek Status). */
    inForm: boolean;
    /** When a self-registered family hands it in. */
    due: 'registration' | 'reregistration' | 'none';
    mayFollow: boolean;
    /** "JPG, PNG" and "2 MB" for uploads; null for paper. */
    formats: string | null;
    maxSize: string | null;
    template: { url: string; label: string } | null;
}

export interface QuestionItem {
    /** Anchor id, "pertanyaan-12". */
    id: string;
    question: string;
    /** Safe HTML from the server (Situs AnswerRenderer). */
    html: string;
}

export interface QuestionTopic {
    /** Anchor id from the Indonesian topic. */
    slug: string;
    topic: string;
    items: QuestionItem[];
}

export interface SchoolMap {
    /** Google Maps embed (pasted, or the keyless search map of the address); null without both. */
    embedUrl: string | null;
    directionsUrl: string | null;
    /** iframe title, "Peta lokasi …". */
    title: string;
}

/** Addresses of the public pages; null when that page is off (module switched off, no published question, …). */
export interface SiteLinks {
    home: string;
    /** Only while the online form is open. */
    register: string | null;
    checkStatus: string | null;
    requirements: string | null;
    schedule: string | null;
    qa: string | null;
    guide: string | null;
}

export type BerandaProps = PublicPageProps<{
    hero: {
        intro: string;
        /** Null when registration is closed with no wave coming (or Pendaftaran is off). */
        banner: RegistrationBanner | null;
        /** The school's own hero pictures (Identitas Sekolah); empty when none was uploaded. */
        slides: { src: string; alt: string }[];
    };
    /** Show "Cara mendaftar" (Pendaftaran on). */
    steps: boolean;
    waves: WaveCard[];
    documents: RequirementDocument[];
    /** At most four questions (Home::QUESTIONS), grouped by topic. */
    questions: QuestionTopic[];
    map: SchoolMap;
    links: SiteLinks;
}>;

interface InfoPageProps {
    /** "2027/2028", or '' before an academic year exists. */
    academicYear: string;
    map: SchoolMap;
    links: SiteLinks;
}

export type PersyaratanProps = PublicPageProps<
    InfoPageProps & {
        documents: RequirementDocument[];
        berkasOn: boolean;
        kartuOn: boolean;
    }
>;

export type JadwalProps = PublicPageProps<
    InfoPageProps & {
        waves: WaveCard[];
        banner: RegistrationBanner | null;
    }
>;

export type TanyaJawabProps = PublicPageProps<
    InfoPageProps & {
        topics: QuestionTopic[];
    }
>;
