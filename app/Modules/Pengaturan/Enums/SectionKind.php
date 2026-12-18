<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/**
 * What a form section holds (D-228): fields, the document uploads of the document types shown in the form, the
 * statements of the chosen class, or the summary of every answer before sending. Only `fields` sections list fields.
 */
enum SectionKind: string
{
    case Fields = 'fields';
    case Documents = 'documents';
    case Statements = 'statements';
    case Summary = 'summary';
}
