<?php

declare(strict_types=1);

namespace App\Platform\Settings\Contracts;

/**
 * Value types of the settings catalogue. The settings store casts and validates by type; wave-1 work may add cases.
 */
enum SettingType: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Boolean = 'boolean';
    case Date = 'date';
    case DateTime = 'datetime';
    case Time = 'time';
    case Email = 'email';
    case Url = 'url';
    case Phone = 'phone';
    case Color = 'color';
    case Choice = 'choice';
    case List = 'list';
    /** A list of whole numbers (for example reminder days). */
    case IntegerList = 'integer_list';
    case Json = 'json';
    case Translated = 'translated';
    case Secret = 'secret';
}
