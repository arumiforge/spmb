import type { StaffPageBase } from './types';

/** Page props of "Beranda", "Persyaratan dan jadwal" and "Menu dan kaki halaman" (D-264). */
export interface Translated {
    id: string;
    en: string;
    ar: string;
}

export interface HomeSectionRow {
    type: 'waves' | 'dates' | 'steps' | 'photos' | 'text';
    enabled: boolean;
    title: Translated;
    body: Translated;
}

export interface FooterLinkRow {
    label: string;
    label_en: string;
    label_ar: string;
    url: string;
    active: boolean;
}

export interface SettingLink {
    label: string;
    url: string;
}

/** A page of the public website that can stand in the menu; `open: false` when visitors cannot open it now. */
export interface SitePage {
    key: string;
    path: string;
    label: string;
    open: boolean;
}

export interface BerandaProps extends StaffPageBase {
    values: { sections: HomeSectionRow[]; search_title: Translated; search_description: Translated };
    standard: HomeSectionRow[];
    sectionMax: number;
    searchDefaults: { title: string; description: string };
    heroLinks: SettingLink[];
    publicUrl: string;
}

export interface IntroPage {
    standard: string;
    publicUrl: string;
    links: SettingLink[];
}

export interface HalamanProps extends StaffPageBase {
    values: { requirements_intro: Translated; schedule_intro: Translated };
    requirements: IntroPage;
    schedule: IntroPage;
}

export interface FooterProps extends StaffPageBase {
    values: { menu: string[]; links: FooterLinkRow[]; text: Translated };
    pages: SitePage[];
    linkMax: number;
    publicUrl: string;
}
