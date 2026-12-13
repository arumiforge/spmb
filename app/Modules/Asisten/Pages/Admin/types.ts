/** Props of the Tanya Asisten admin pages, as sent by Modules\Asisten\Controllers\{Pengaturan,Pertanyaan,KoneksiAi}. */
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

export type FormValues = Record<string, string | boolean>;

/** Dialog to open on load: a position or id, 'new' or none. */
export type Editing = number | 'new' | null;

export type ChoiceKind = 'link' | 'answer' | 'whatsapp';

export interface ChoiceRow {
    /** Position in the list, 1-based (choices are addressed by position). */
    id: number;
    kind: ChoiceKind;
    label: string;
    url: string;
    /** The answer cut to one short line. */
    preview: string;
    /** Shown in the widget right now (the page exists, a WhatsApp number is filled in). */
    available: boolean;
    values: FormValues;
    links: { update: string; delete: string };
}

export interface ChoiceLimits {
    greeting: number;
    label: number;
    answer: number;
    url: number;
    pictureKb: number;
}

export type PengaturanProps = PageProps<{
    values: FormValues;
    enabled: boolean;
    greetingDefault: string;
    picture: string | null;
    choices: ChoiceRow[];
    custom: boolean;
    full: boolean;
    max: number;
    editing: Editing;
    aiOn: boolean;
    hasWhatsapp: boolean;
    /** "Cara asisten menjawab" steps. */
    how: string[];
    locales: string[];
    limits: ChoiceLimits;
    links: {
        action: string;
        removePicture: string;
        create: string;
        order: string;
        reset: string;
        ai: string | null;
        log: string;
    };
}>;

export interface LogRow {
    id: number;
    question: string;
    kind: string;
    when: string;
    locale: string;
    provider: string | null;
    qaUrl: string | null;
}

export interface TopQuestion {
    question: string;
    count: number;
    last: string;
    kinds: string[];
    /** "Jadikan tanya jawab": the Tanya Jawab add form with the question filled in, or null without access. */
    makeQa: string | null;
}

export type PertanyaanProps = PageProps<{
    range: number;
    ranges: number[];
    total: number;
    tiles: Array<{ key: string; label: string; value: number }>;
    top: TopQuestion[];
    rows: TableResult<LogRow>;
    kinds: Array<{ value: string; label: string }>;
    retention: { retentionDays: string };
    limits: { retentionMin: number; retentionMax: number };
    links: { retention: string };
}>;

export interface ProviderRow {
    id: number;
    name: string;
    baseUrl: string;
    model: string;
    active: boolean;
    state: 'on' | 'off' | 'resting';
    restingTo: string | null;
    meta: string;
    lastUsed: string | null;
    lastError: string | null;
    /** An API key is saved; the key itself never reaches the browser. */
    keySaved: boolean;
    values: FormValues;
    links: { update: string; toggle: string; test: string; delete: string };
}

export type AiLimitKey = 'dailyVisitorLimit' | 'dailySiteLimit' | 'perMinuteLimit' | 'maxLength';

export type AiProps = PageProps<{
    values: FormValues;
    limits: Record<AiLimitKey, { min: number; max: number }>;
    providers: ProviderRow[];
    editing: Editing;
    usedToday: number;
    widgetOn: boolean;
    hasKey: boolean;
    /** "Keamanan dan biaya" points. */
    how: string[];
    newValues: FormValues;
    links: { action: string; create: string; order: string; widget: string };
}>;
