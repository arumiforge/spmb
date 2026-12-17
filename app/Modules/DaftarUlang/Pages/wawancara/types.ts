import type { Translations } from '@/types';

export type IncomeStatus = 'known' | 'no_income' | 'unknown' | 'not_applicable';
export type IncomeMode = 'amount' | 'band';

export interface Option {
    value: string;
    label: string;
}

/** One guardian's answers in the form's shape (Libraries\Tabs\InterviewTab::answers()). */
export interface GuardianAnswers {
    /** List id, "lainnya" (typed in occupationOther) or "". */
    occupation: string;
    occupationOther: string;
    educationLevelId: string;
    incomeStatus: IncomeStatus | '';
    incomeMode: IncomeMode;
    /** Whole Rupiah as typed (digits). */
    incomeAmount: string;
    incomeBandId: string;
    dependants: string;
}

export interface InterviewGuardian {
    id: number;
    relation: 'father' | 'mother' | 'guardian';
    name: string;
    /** For a guardian: kakek, paman, … */
    kin: string;
    alive: boolean | null;
    answers: GuardianAnswers;
}

export interface InterviewLimits {
    otherMax: number;
    dependantsMax: number;
    notesMax: number;
    reasonMin: number;
    reasonMax: number;
    amountMax: number;
}

/** Props of the Wawancara tab, sent only to users with wawancara.view or wawancara.edit. */
export interface InterviewTabProps {
    status: 'belum' | 'dalam_proses' | 'selesai' | 'pengecualian_disetujui';
    /** wawancara.edit, eligible and not finished. */
    editable: boolean;
    canReopen: boolean;
    /** wawancara.view only. */
    readOnly: boolean;
    eligible: boolean;
    interview: {
        interviewer: string | null;
        startedAt: string | null;
        finishedAt: string | null;
        notes: string;
        exceptionReason: string;
    };
    guardians: InterviewGuardian[];
    options: {
        occupations: Option[];
        educationLevels: Option[];
        incomeBands: Option[];
        incomeStatuses: IncomeStatus[];
    };
    limits: InterviewLimits;
    links: { save: string; finish: string; reopen: string };
    /** Language/id/Wawancara.php `tab` and `error`, and Status.interview, as `tab.*`, `error.*`, `status.*`. */
    text: Translations;
}

/** The form: answers per guardian id, and the interview notes. */
export interface InterviewForm {
    answers: Record<string, GuardianAnswers>;
    notes: string;
}
