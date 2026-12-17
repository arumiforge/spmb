import type { GuardianAnswers, InterviewForm, InterviewLimits } from './types';

export const OTHER = 'lainnya';

/** A message key in the tab's `text` with its replacements. */
export type Problem = [key: string, replacements?: Array<string | number>];

/**
 * Whole Rupiah from what staff type ("2500000", "2.500.000", "Rp 2.500.000"); null when it is not a plain
 * amount. Same rule as Services\IncomeRules::parseAmount().
 */
export function parseAmount(value: string): number | null {
    const plain = value
        .trim()
        .replace(/^rp\.?/i, '')
        .replace(/[ .]/g, '');
    if (plain === '' || !/^\d+$/.test(plain) || plain.length > 15) return null;
    return Number(plain);
}

/** "Rp2.500.000" (spmb-copy number format). */
export function formatRupiah(amount: number): string {
    return `Rp${new Intl.NumberFormat('id-ID').format(amount)}`;
}

/**
 * Checks one guardian like the server does (Services\IncomeRules and InterviewService): formats always,
 * required parts only when finishing. Keys are the posted field names.
 */
export function checkGuardian(
    answers: GuardianAnswers,
    finishing: boolean,
    limits: InterviewLimits,
): Record<string, Problem> {
    const problems: Record<string, Problem> = {};

    if (answers.occupation === OTHER) {
        const other = answers.occupationOther.trim();
        if (other === '' && finishing) problems.occupation_other = ['error.otherRequired'];
        else if (other.length > limits.otherMax) problems.occupation_other = ['error.otherTooLong', [limits.otherMax]];
    }

    const dependants = answers.dependants.trim();
    if (dependants !== '' && (!/^\d+$/.test(dependants) || Number(dependants) > limits.dependantsMax)) {
        problems.dependants = ['error.dependantsInvalid', [limits.dependantsMax]];
    }

    if (answers.incomeStatus === '') {
        if (finishing) problems.income_status = ['error.statusRequired'];
        return problems;
    }

    if (answers.incomeStatus !== 'known') return problems;

    if (answers.incomeMode === 'amount') {
        const typed = answers.incomeAmount.trim();
        if (typed === '') {
            if (finishing) problems.income_amount = ['error.amountOrBand'];
        } else {
            const amount = parseAmount(typed);
            if (amount === null) problems.income_amount = ['error.amountInvalid'];
            else if (amount > limits.amountMax) problems.income_amount = ['error.amountTooHigh'];
            else if (amount === 0) problems.income_amount = ['error.amountZero'];
        }
    } else if (answers.incomeBandId === '' && finishing) {
        problems.income_band_id = ['error.amountOrBand'];
    }

    return problems;
}

/** Problems of the whole form keyed like the server's errors: guardians.<id>.<field> and notes. */
export function checkForm(form: InterviewForm, finishing: boolean, limits: InterviewLimits): Record<string, Problem> {
    const problems: Record<string, Problem> = {};

    for (const [id, answers] of Object.entries(form.answers)) {
        for (const [field, problem] of Object.entries(checkGuardian(answers, finishing, limits))) {
            problems[`guardians.${id}.${field}`] = problem;
        }
    }

    if (form.notes.trim().length > limits.notesMax) problems.notes = ['error.notesTooLong', [limits.notesMax]];

    return problems;
}

/**
 * What is posted: only the kind of income that is chosen (the other kind is sent empty, so it is never stored),
 * and nothing about the amount or band unless the status is "known".
 */
export function payload(form: InterviewForm): Record<string, unknown> {
    const guardians: Record<string, Record<string, string>> = {};

    for (const [id, a] of Object.entries(form.answers)) {
        const known = a.incomeStatus === 'known';
        guardians[id] = {
            occupation: a.occupation,
            occupation_other: a.occupation === OTHER ? a.occupationOther.trim() : '',
            education_level_id: a.educationLevelId,
            income_status: a.incomeStatus,
            income_mode: known ? a.incomeMode : '',
            income_amount: known && a.incomeMode === 'amount' ? a.incomeAmount.trim() : '',
            income_band_id: known && a.incomeMode === 'band' ? a.incomeBandId : '',
            dependants: a.dependants.trim(),
        };
    }

    return { guardians, notes: form.notes.trim() };
}
