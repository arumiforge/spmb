import type { SettingFieldMeta } from '@modules/Pengaturan/components/types';

import type { SiteSettings } from './SiteSettingsCard';

/** Page props of the staff pages of the public website (D-264); row shapes come from the module's Data classes. */
export type SiteQnaItemData = App.Modules.Situs.Data.Staff.SiteQnaItemData;
export type SiteNewsItemData = App.Modules.Situs.Data.Staff.SiteNewsItemData;
export type NewsState = App.Modules.Situs.Enums.NewsState;

export interface StaffPageBase {
    title: string;
    description: string;
    breadcrumbs: { label: string; url?: string }[];
}

export interface TanyaJawabProps extends StaffPageBase {
    items: SiteQnaItemData[];
    /** Opens the form for a new question at once (`/admin/situs/tanya-jawab/tambah`). */
    adding: boolean;
    settings: SiteSettings;
    publicUrl: string;
}

export interface BeritaSingkatProps extends StaffPageBase {
    items: SiteNewsItemData[];
    textMax: number;
    settings: SiteSettings;
    publicUrl: string;
}

export interface PopupProps extends StaffPageBase {
    fields: SettingFieldMeta[];
    values: Record<string, unknown>;
    image: { url: string | null; maxKb: number };
    previewUrl: string;
}
