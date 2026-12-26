<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Enums;

/** What a quick choice does: open a page of the site, show a saved answer, or open the committee's WhatsApp. */
enum ChoiceKind: string
{
    case Page = 'page';
    case Answer = 'answer';
    case Whatsapp = 'whatsapp';
}
