/** Props of the Website admin pages (overhaul stage 10). Keep in step with the controllers
 * Modules\Situs\Controllers\{TanyaJawab,BeritaSingkat,Popup,TautanFooter}. */
import type { PageProps } from '@/types';

/** Values of a form: the fields plus "<field>_<locale>" for the translation languages that are switched on. */
export type FormValues = Record<string, string | boolean>;

/** Dialog to open on load: a row id (or position), 'new' or none. */
export type Editing = number | 'new' | null;

export interface QuestionRow {
    id: number;
    question: string;
    /** The answer as one short line of plain text. */
    preview: string;
    published: boolean;
    /** Still holds an [ISI SEKOLAH] part, so it cannot be shown. */
    incomplete: boolean;
    values: FormValues;
    links: { update: string; publish: string; delete: string };
}

export interface TopicGroup {
    topic: string;
    items: QuestionRow[];
}

export type TanyaJawabProps = PageProps<{
    groups: TopicGroup[];
    incomplete: number;
    editing: Editing;
    prefill: { topic: string; question: string };
    locales: string[];
    limits: { topic: number; question: number; answer: number };
    links: { index: string; create: string; order: string; topicOrder: string; site: string };
}>;

export type NewsState = 'shown' | 'hidden' | 'scheduled' | 'expired';

export interface NewsRow {
    id: number;
    text: string;
    url: string;
    active: boolean;
    state: NewsState;
    /** "Tampil mulai … sampai …", or null without dates. */
    dates: string | null;
    values: FormValues;
    links: { update: string; toggle: string; delete: string };
}

export type BeritaSingkatProps = PageProps<{
    settings: { enabled: boolean; interval: string };
    items: NewsRow[];
    showing: number;
    editing: Editing;
    locales: string[];
    limits: { intervalMin: number; intervalMax: number; text: number; url: number };
    links: { index: string; settings: string; create: string; order: string; site: string };
}>;

export type PopupProps = PageProps<{
    values: FormValues;
    state: 'live' | 'waiting' | 'off';
    image: string | null;
    attachment: { name: string; url: string } | null;
    frequencies: Array<{ value: string; label: string }>;
    locales: string[];
    limits: {
        title: number;
        text: number;
        buttonLabel: number;
        buttonUrl: number;
        imageKb: number;
        attachmentKb: number;
    };
    links: { action: string; preview: string };
}>;

export interface FooterLinkRow {
    /** Position in the list, 1-based (links are addressed by position). */
    id: number;
    label: string;
    url: string;
    active: boolean;
    /** The page exists right now (internal links into a switched-off module or empty page do not). */
    available: boolean;
    values: FormValues;
    links: { update: string; publish: string; delete: string };
}

export type TautanFooterProps = PageProps<{
    items: FooterLinkRow[];
    custom: boolean;
    full: boolean;
    max: number;
    editing: Editing;
    locales: string[];
    limits: { label: number; url: number };
    links: { index: string; create: string; order: string; reset: string };
}>;
