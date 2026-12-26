<?php

declare(strict_types=1);

namespace App\Central\Ai;

/**
 * The AI services a connection can use (D-278). Each case maps to a Prism provider; `compatible` is any service with
 * an OpenAI-style `/chat/completions` address, which needs its own base URL.
 */
enum AiProvider: string
{
    case Anthropic = 'anthropic';
    case OpenAi = 'openai';
    case Gemini = 'gemini';
    case Mistral = 'mistral';
    case Groq = 'groq';
    case DeepSeek = 'deepseek';
    case OpenRouter = 'openrouter';
    case Compatible = 'compatible';

    public function label(): string
    {
        return match ($this) {
            self::Anthropic => 'Anthropic',
            self::OpenAi => 'OpenAI',
            self::Gemini => 'Google Gemini',
            self::Mistral => 'Mistral',
            self::Groq => 'Groq',
            self::DeepSeek => 'DeepSeek',
            self::OpenRouter => 'OpenRouter',
            self::Compatible => 'Kompatibel OpenAI',
        };
    }

    /** Prism provider key. DeepSeek's handler speaks plain `/chat/completions`, so it also serves `compatible`. */
    public function prism(): string
    {
        return $this === self::Compatible ? 'deepseek' : $this->value;
    }

    public function needsBaseUrl(): bool
    {
        return $this === self::Compatible;
    }
}
