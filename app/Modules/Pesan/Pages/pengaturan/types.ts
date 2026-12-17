import type { PageProps } from '@/types';

/** One row of Templat Pesan (TemplatPesan::index()). */
export interface TemplateRow {
    id: number;
    code: string;
    name: string;
    /** registration_received | result_published, or null for templates picked on Kirim Pesan. */
    event: string | null;
    eventLabel: string | null;
    active: boolean;
    /** The body on one line, cut at 140 characters. */
    preview: string;
    links: { edit: string; toggle: string; delete: string };
}

export type TemplatPesanProps = PageProps<{
    templates: TemplateRow[];
    links: { create: string };
}>;

/** A placeholder of the closed list (Libraries\Placeholders::KEYS) with a made-up example value. */
export interface PlaceholderOption {
    key: string;
    label: string;
    example: string;
}

export interface TemplateValues {
    name: string;
    body: string;
    /** '' for "chosen when sending". */
    event: string;
    is_active: boolean;
}

export type TemplatPesanFormProps = PageProps<{
    isNew: boolean;
    code: string | null;
    values: TemplateValues;
    events: Array<{ value: string; label: string }>;
    /** The active template of each automatic event (other than this one). */
    activeByEvent: Record<string, { id: number; name: string }>;
    placeholders: PlaceholderOption[];
    limits: { name: number; body: number };
    links: { action: string; back: string };
}>;

export type ProviderStatus = 'none' | 'fake' | 'fonnte' | 'fonnte_no_token';

export interface ProviderValues {
    driver: string;
    token: string;
    device: string;
    batchSize: string;
    pauseSeconds: string;
    maxAttempts: string;
}

export type ProviderLimitKey = 'batchSize' | 'pauseSeconds' | 'maxAttempts';

export type LayananWhatsAppProps = PageProps<{
    status: ProviderStatus;
    connected: boolean;
    /** Digits with country code (628…), '' when not set. */
    device: string;
    tokenSaved: boolean;
    /** Last 4 characters of the saved token; the token itself never reaches the browser. */
    tokenHint: string;
    hasKey: boolean;
    values: ProviderValues;
    limits: Record<ProviderLimitKey, { min: number; max: number }>;
    webhookUrl: string | null;
    testResult: { ok: boolean; text: string } | null;
    links: { action: string; removeToken: string; rotate: string; test: string };
}>;
