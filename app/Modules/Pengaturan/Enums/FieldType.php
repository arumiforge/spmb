<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/**
 * Input type of a form field (D-228). Built-in fields use every type; a school's own fields use the simple ones
 * (custom()). `region` is the province → village picker, `school` the origin school picker, `class` the class choice.
 */
enum FieldType: string
{
    case Text = 'text';
    case LongText = 'long_text';
    case Number = 'number';
    case Digits = 'digits';
    case Phone = 'phone';
    case Email = 'email';
    case Date = 'date';
    case Year = 'year';
    case Choice = 'choice';
    case YesNo = 'yes_no';
    case Region = 'region';
    case School = 'school';
    case ClassChoice = 'class';

    /**
     * Types a school may give its own fields.
     *
     * @return list<self>
     */
    public static function custom(): array
    {
        return [self::Text, self::Number, self::Choice, self::Date, self::YesNo];
    }

    /**
     * @return list<string>
     */
    public static function customValues(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::custom());
    }
}
