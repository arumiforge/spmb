/**
 * Shapes the Pengaturan controllers send to the pages (app/Modules/Pengaturan/Http/Support). Shared by the
 * settings pages of every area.
 */

/** A catalogue value type (App\Platform\Settings\SettingType); secrets are always reported as `secret`. */
export type SettingType =
    | 'string'
    | 'text'
    | 'integer'
    | 'boolean'
    | 'date'
    | 'datetime'
    | 'time'
    | 'email'
    | 'url'
    | 'phone'
    | 'color'
    | 'choice'
    | 'list'
    | 'integer_list'
    | 'json'
    | 'translated'
    | 'secret';

/** One setting as SettingsForm::fields() describes it. */
export interface SettingFieldMeta {
    /** Form field name (no dots: the form library reads dots as nesting). */
    name: string;
    /** Catalogue key, e.g. `school.identity.name`. */
    key: string;
    /** Friendly label from the catalogue. */
    label: string;
    type: SettingType;
    /** Set on the server (environment); shown but not editable. */
    readOnly: boolean;
    /** Secrets only: whether a value is stored (the value itself never reaches the page). */
    filled: boolean;
    /** Allowed choices (already limited by the plan where it applies). */
    choices: { value: string; label: string }[];
}

/** One branding image as BrandImages::slots() describes it, with its upload and remove addresses. */
export interface ImageSlot {
    slot: string;
    label: string;
    url: string | null;
    maxKb: number;
    uploadUrl: string;
    removeUrl?: string;
}

/** The translated text value of a `translated` setting. */
export type TranslatedValue = Record<'id' | 'en' | 'ar', string>;

/** Languages a translated setting can carry, in the order the fields show them. */
export const LOCALES = ['id', 'en', 'ar'] as const;
export type Locale = (typeof LOCALES)[number];
