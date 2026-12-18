import type { ImageSlot, SettingFieldMeta } from '../components/types';

/** Props shared by every Pengaturan page (AdminLayout reads title, description and breadcrumbs). */
interface PageBase {
    title: string;
    description: string;
    breadcrumbs: { label: string; url?: string }[];
}

export interface SekolahProps extends PageBase {
    fields: SettingFieldMeta[];
    values: Record<string, unknown> & { social: Record<string, string> };
    socialNetworks: string[];
    languages: string[];
    parentLogo: ImageSlot;
    action: string;
}

export interface TampilanProps extends PageBase {
    fields: SettingFieldMeta[];
    values: { brand_color: string; art_accent: string };
    artAccents: string[];
    images: ImageSlot[];
    hero: {
        photos: { file: string; url: string | null; removeUrl: string }[];
        max: number;
        maxKb: number;
        uploadUrl: string;
    };
    accept: string[];
    action: string;
}

export interface LanguageOption {
    value: string;
    label: string;
    locked: boolean;
    allowed: boolean;
}

export interface BahasaWaktuProps extends PageBase {
    fields: SettingFieldMeta[];
    values: { languages: string[]; timezone: string };
    languages: LanguageOption[];
    action: string;
}

export interface SistemGroup {
    id: string;
    title: string;
    description: string | null;
    fields: SettingFieldMeta[];
}

export interface SistemProps extends PageBase {
    groups: SistemGroup[];
    values: Record<string, unknown>;
    action: string;
}

export interface PdfEngine {
    value: string;
    label: string;
    hint: string;
    allowed: boolean;
}

export interface PdfProps extends PageBase {
    fields: SettingFieldMeta[];
    values: Record<string, string | string[]>;
    engines: PdfEngine[];
    action: string;
}

export interface ModuleRow {
    key: string;
    label: string;
    core: boolean;
    allowed: boolean;
    enabled: boolean;
    url: string;
}

export interface ModulProps extends PageBase {
    modules: ModuleRow[];
}
