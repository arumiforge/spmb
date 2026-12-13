import { z } from 'zod';

import { translationShape, translationValues, type Translate } from '../components/translations';
import type { FormValues } from '../types';

export const PLACEHOLDER = '[ISI SEKOLAH';
export const QUESTION_TRANSLATED = ['topic', 'question', 'answer'];

/**
 * Rules of the question form (Situs/Admin/TanyaJawab). The server checks the same in
 * Modules\Situs\Controllers\TanyaJawab::posted(): topic, question and answer within their lengths, and a
 * question that still holds [ISI SEKOLAH] cannot be shown on the website.
 */
export function questionSchema(
    t: Translate,
    limits: { topic: number; question: number; answer: number },
    locales: string[],
) {
    return z
        .object({
            topic: z.string().trim().min(1, t('Situs.qaTopicRequired')).max(limits.topic, t('Situs.qaTopicTooLong')),
            question: z
                .string()
                .trim()
                .min(1, t('Situs.qaQuestionRequired'))
                .max(limits.question, t('Situs.qaQuestionTooLong')),
            answer: z
                .string()
                .trim()
                .min(1, t('Situs.qaAnswerRequired'))
                .max(limits.answer, t('Situs.qaAnswerTooLong')),
            is_published: z.boolean(),
            ...translationShape(t, limits, locales),
        })
        .superRefine((values, ctx) => {
            if (values.is_published && (values.answer.includes(PLACEHOLDER) || values.question.includes(PLACEHOLDER))) {
                ctx.addIssue({ code: 'custom', path: ['answer'], message: t('Situs.qaPlaceholderError') });
            }
        });
}

export type QuestionInput = z.input<ReturnType<typeof questionSchema>>;

/** Form values of a question, or of a new one (filled in from the address or the topic it is added to). */
export function questionValues(
    values: FormValues | null,
    prefill: { topic: string; question: string },
    locales: string[],
): QuestionInput {
    return {
        topic: typeof values?.topic === 'string' ? values.topic : prefill.topic,
        question: typeof values?.question === 'string' ? values.question : prefill.question,
        answer: typeof values?.answer === 'string' ? values.answer : '',
        is_published: typeof values?.is_published === 'boolean' ? values.is_published : true,
        ...translationValues(values, QUESTION_TRANSLATED, locales),
    };
}
