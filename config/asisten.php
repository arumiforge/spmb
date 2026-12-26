<?php

declare(strict_types=1);

/*
 * Fixed limits of Tanya Asisten (D-110, D-279). What a school may change is in the settings catalogue
 * (`asisten.*`); the number of AI answers per school per day comes from its plan.
 */
return [
    // Questions per visitor per minute, and taps on a quick choice per minute.
    'questions_per_minute' => 6,
    'choices_per_minute' => 30,

    // Longest question, in characters.
    'max_length' => 300,

    // Earlier messages of the same chat sent along to the AI, and how long the server keeps them.
    'history_messages' => 6,
    'history_minutes' => 60,

    // The school's content in the instructions is cut here, so the cost of one answer stays bounded.
    'knowledge_max_chars' => 24000,
];
