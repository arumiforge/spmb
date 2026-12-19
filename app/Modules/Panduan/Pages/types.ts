export interface GuideCard {
    key: string;
    label: string;
    description: string;
    url: string;
}

export interface GuideResult {
    url: string;
    role: string;
    section: string;
    title: string;
    excerpt: string;
}

export interface GuidePart {
    id: string;
    title: string | null;
    html: string;
}

export interface GuideSectionData {
    key: string;
    title: string;
    parts: GuidePart[];
}

export interface Breadcrumb {
    label: string;
    url?: string;
}

export interface PanduanIndexProps {
    title: string;
    description: string;
    breadcrumbs: Breadcrumb[];
    own: GuideCard[];
    others: GuideCard[];
    readsEveryRole: boolean;
    query: string;
    results: GuideResult[] | null;
}

export interface PanduanPeranProps {
    title: string;
    description: string;
    breadcrumbs: Breadcrumb[];
    role: { key: string; label: string };
    intro: GuidePart[];
    sections: GuideSectionData[];
}
