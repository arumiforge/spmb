<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * One document to render: a document type (the key of the `pdf.engine.<type>` setting), the Blade template under
 * resources/pdf, its data, and the page set-up. The template is the same for every engine (D-170).
 */
final readonly class PdfDocument
{
    /**
     * @param  string  $type  document type, e.g. `card`, `attendance`, `proof`, `receipt`, `invoice`, `report`
     * @param  view-string  $view  view name under the `pdf::` namespace, e.g. `pdf::sample`
     * @param  array<string, mixed>  $data  template data
     * @param  string  $filename  download name, ending in `.pdf`
     */
    public function __construct(
        public string $type,
        public string $view,
        public array $data,
        public string $title,
        public string $filename,
        public PdfOptions $options = new PdfOptions,
    ) {}
}
