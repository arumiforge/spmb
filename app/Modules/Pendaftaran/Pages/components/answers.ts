import type { Answers, FieldErrors, FormFieldProps, FormProps, StepAnswers, StepProps } from './types';

/** Answer key of the accepted statement codes (ApplicantForm::STATEMENTS). */
export const STATEMENTS = 'statements';

/** Companions the school picker fills (FormField::companions()). */
export const SCHOOL_COMPANIONS = ['origin_school_reference_id', 'origin_school_npsn', 'origin_school_type'] as const;

/** The public fields of a step, in order. */
export function stepFields(step: StepProps): FormFieldProps[] {
    return step.sections.flatMap((section) => section.fields ?? []);
}

/** Every public field of the form with the key of its step. */
export function allFields(form: FormProps): Array<{ step: string; field: FormFieldProps }> {
    return form.steps.flatMap((step) => stepFields(step).map((field) => ({ step: step.key, field })));
}

/** Keys other fields depend on (`visible_if`); a yes/no among them starts as "no" (D-107: "Tidak ada wali"). */
export function controllerKeys(form: FormProps): Set<string> {
    return new Set(
        allFields(form)
            .map(({ field }) => field.visible_if?.field)
            .filter((key): key is string => typeof key === 'string'),
    );
}

/** Every answer in one object (later steps win, as ApplicantForm::answers()). */
export function flatAnswers(answers: Answers): StepAnswers {
    return Object.values(answers).reduce<StepAnswers>((all, step) => ({ ...all, ...(step ?? {}) }), {});
}

/** The value of a field, with a yes/no that controls other fields defaulting to "no". */
export function fieldValue(field: FormFieldProps, flat: StepAnswers, controllers: Set<string>): unknown {
    const value = flat[field.key];

    if ((value === undefined || value === null) && field.type === 'yes_no' && controllers.has(field.key)) {
        return false;
    }

    return value;
}

/** Whether a field shows, given its `visible_if` (an unanswered yes/no counts as "no"). */
export function isVisible(field: FormFieldProps, flat: StepAnswers): boolean {
    if (!field.visible_if) {
        return true;
    }

    const value = flat[field.visible_if.field];
    const yes = value === true || value === 1 || value === '1' || value === 'true';

    return yes === field.visible_if.equals;
}

/** Keys a field writes besides its own (the region code, the picked school's details). */
export function companionKeys(field: FormFieldProps): string[] {
    if (field.type === 'region') {
        return [field.lookup?.code_key ?? `${field.key}_code`];
    }

    if (field.type === 'school') {
        return [...SCHOOL_COMPANIONS];
    }

    return [];
}

/** Whether a step has the statements section. */
export function hasStatements(step: StepProps): boolean {
    return step.sections.some((section) => section.kind === 'statements');
}

/**
 * What a step save sends: the visible fields of the step with their companions (and the statement ticks on the
 * statements step). Controlling yes/no fields are sent with their default.
 */
export function stepPayload(step: StepProps, answers: Answers, controllers: Set<string>): StepAnswers {
    const flat = flatAnswers(answers);
    const own = answers[step.key] ?? {};
    const payload: StepAnswers = {};

    for (const field of stepFields(step)) {
        if (!isVisible(field, flat)) {
            continue;
        }

        const value = fieldValue(field, { ...flat, ...own }, controllers);
        payload[field.key] = value ?? null;

        for (const key of companionKeys(field)) {
            payload[key] = own[key] ?? null;
        }
    }

    if (hasStatements(step)) {
        payload[STATEMENTS] = Array.isArray(own[STATEMENTS]) ? own[STATEMENTS] : [];
    }

    return payload;
}

/** The ticked statement codes of the answers. */
export function tickedStatements(answers: Answers, stepKey: string | null): string[] {
    const value = stepKey ? answers[stepKey]?.[STATEMENTS] : undefined;

    return Array.isArray(value) ? value.filter((code): code is string => typeof code === 'string') : [];
}

/**
 * Inertia errors of the send route (`answers.<step>.<field>`, `consent`, `turnstile`, `form`) split into the
 * errors per step and the general ones.
 */
export function splitSendErrors(
    errors: Record<string, string | string[] | undefined>,
    statementsStep: string | null,
): { steps: Record<string, FieldErrors>; general: Record<string, string> } {
    const steps: Record<string, FieldErrors> = {};
    const general: Record<string, string> = {};

    for (const [key, raw] of Object.entries(errors)) {
        const message = Array.isArray(raw) ? raw[0] : raw;

        if (!message) {
            continue;
        }

        const match = /^answers\.([a-z0-9_]+)\.(.+)$/.exec(key);

        if (match) {
            const [, step, field] = match as unknown as [string, string, string];
            steps[step] = { ...(steps[step] ?? {}), [field]: [message] };
        } else if (key === 'consent' && statementsStep) {
            steps[statementsStep] = { ...(steps[statementsStep] ?? {}), [STATEMENTS]: [message] };
            general[key] = message;
        } else {
            general[key] = message;
        }
    }

    return { steps, general };
}

/** The first error of a field (`statements.0` counts for `statements`). */
export function firstError(errors: FieldErrors | undefined, key: string): string | undefined {
    if (!errors) {
        return undefined;
    }

    if (errors[key]?.[0]) {
        return errors[key][0];
    }

    const nested = Object.keys(errors).find((name) => name.startsWith(`${key}.`));

    return nested ? errors[nested]?.[0] : undefined;
}

/** The school level of a search result as the applicant's origin school type (OriginSchoolType). */
export function schoolType(level: string | null | undefined): 'SD' | 'MI' | 'other' {
    if (level === 'sd') {
        return 'SD';
    }

    if (level === 'mi') {
        return 'MI';
    }

    return 'other';
}

/** The region field one level up in the same form (province for a regency, …), if the form has one. */
export function regionParent(field: FormFieldProps, fields: FormFieldProps[]): FormFieldProps | undefined {
    const level = field.lookup?.level;

    if (field.type !== 'region' || !level || level <= 1) {
        return undefined;
    }

    return fields.find((other) => other.type === 'region' && other.lookup?.level === level - 1);
}

/** Region fields below this one (they are cleared when it changes). */
export function regionChildren(field: FormFieldProps, fields: FormFieldProps[]): FormFieldProps[] {
    const level = field.lookup?.level ?? 0;

    return fields.filter((other) => other.type === 'region' && (other.lookup?.level ?? 0) > level);
}
