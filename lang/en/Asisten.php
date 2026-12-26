<?php

declare(strict_types=1);

/** Tanya Asisten widget in English (R18, D-110). */
return [
    'greeting' => 'Hello! Can we help you with registration? Choose one of the options below, or type your question.',
    'choices' => [
        'howTo' => 'How to register',
        'requirements' => 'Requirements',
        'schedule' => 'Schedule',
        'fees' => 'Fees',
        'feesAnswer' => 'Fees can differ for each registration wave. Please ask the admission team directly, so you get the right answer.',
        'status' => 'Check registration status',
        'contact' => 'Contact the admission team',
    ],
    'answers' => [
        'none' => 'Sorry, we do not have the answer here yet. Please ask the admission team, they are happy to help.',
        'limitVisitor' => 'You have used all your automatic answers for today. You can still use the quick choices and search the questions and answers, or ask the admission team.',
        'limitSchool' => 'The automatic answers for today have run out. You can still use the quick choices and search the questions and answers, or ask the admission team.',
        'error' => 'Sorry, automatic answers are not available right now. Please try again later or ask the admission team.',
    ],
    'widget' => [
        'title' => 'Ask the Assistant',
        'open' => 'Open the assistant',
        'close' => 'Close the assistant',
        'automatic' => 'Automatic answers',
        'notice' => 'Answers are automatic and can be wrong. Do not type ID numbers, phone numbers or other personal data.',
        'choicesTitle' => 'Quick choices',
        'showChoices' => 'Show the quick choices',
        'inputLabel' => 'Type your question',
        'placeholder' => 'Example: what do I need to register?',
        'send' => 'Send',
        'sending' => 'Looking for an answer…',
        'you' => 'You',
        'assistant' => 'Assistant',
        'source' => 'From Questions and answers:',
        'openSource' => 'Open the questions and answers page',
        'related' => 'Similar questions',
        'askAi' => 'Not this one? Get another answer',
        'aiLabel' => 'AI answer. Please check important things with the admission team.',
        'whatsapp' => 'Ask the admission team on WhatsApp',
        'masked' => 'Long numbers and email addresses are hidden for your safety.',
        'tooFast' => 'Too many questions at once. Please wait a moment and try again.',
        'tooLong' => 'The question is too long. Please use at most {max} characters.',
        'failed' => 'The answer could not be loaded. Please check your internet connection and try again.',
        'retry' => 'Try again',
        'clear' => 'Clear the chat',
    ],
];
