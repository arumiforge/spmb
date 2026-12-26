<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Enums;

/** How a question of a visitor was answered (`asisten_questions.answered_by`, D-110). */
enum AnswerKind: string
{
    case Choice = 'choice';
    case Qna = 'qna';
    case Ai = 'ai';
    /** The AI had no answer in the school's content and sent the visitor to the committee. */
    case AiUnknown = 'ai_unknown';
    /** Nothing matched and AI is off. */
    case None = 'none';
    case Limit = 'limit';
    case Error = 'error';

    /**
     * Kinds the Tanya Jawab page did not answer (the "worth adding" list of the staff page).
     *
     * @return list<string>
     */
    public static function unanswered(): array
    {
        return [self::Ai->value, self::AiUnknown->value, self::None->value, self::Limit->value, self::Error->value];
    }
}
