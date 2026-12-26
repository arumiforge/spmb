import type { TableResult } from '@/lib/table-query';
import type { SettingFieldMeta, TranslatedValue } from '@modules/Pengaturan/components';

export const CHOICE_KINDS = ['page', 'answer', 'whatsapp'] as const;
export type ChoiceKind = (typeof CHOICE_KINDS)[number];

/** One quick choice as the editor sees it; `hidden` says why visitors do not see it now. */
export interface QuickChoice {
    id: string;
    kind: ChoiceKind;
    page: string | null;
    label: TranslatedValue;
    answer: TranslatedValue;
    hidden: 'page' | 'whatsapp' | null;
}

/** A page a choice may open, and whether the website shows it now. */
export interface ChoicePage {
    value: string;
    shown: boolean;
}

/** AI answers per day in the plan (null: no limit, 0: not in the plan), today's use, and whether they work now. */
export interface AiState {
    limit: number | null;
    used: number;
    ready: boolean;
}

export interface AsistenSettingsProps {
    abilities: { ai: boolean };
    fields: SettingFieldMeta[];
    values: Record<string, unknown>;
    builtInGreeting: string;
    picture: { url: string | null; maxKb: number };
    /** Only with the permission for AI answers. */
    ai: AiState | null;
    choices: QuickChoice[];
    /** The list is still the built-in one. */
    builtIn: boolean;
    maxChoices: number;
    pages: ChoicePage[];
}

export const ANSWER_KINDS = ['choice', 'qna', 'ai', 'ai_unknown', 'none', 'limit', 'error'] as const;
export type AnswerKind = (typeof ANSWER_KINDS)[number];

export interface AskedQuestion {
    key: string;
    question: string;
    count: number;
    kind: AnswerKind;
}

export interface LoggedQuestion {
    id: number;
    question: string;
    kind: AnswerKind;
    locale: string;
    at: string;
}

export interface QuestionLogProps {
    abilities: { qna: boolean };
    range: string;
    ranges: string[];
    top: 'belum' | 'semua';
    retentionDays: number;
    recorded: boolean;
    totals: Record<AnswerKind, number>;
    mostAsked: AskedQuestion[];
    questions: TableResult<LoggedQuestion>;
}
