<?php

declare(strict_types=1);

/*
 * PDF service (docs/rewrite-plan.md §2.7, D-170, D-194). Inside a school the engine per document type, the fallback
 * chain and the allowed engines come from the settings store and the plan (`pdf.engine.<document>`, `pdf.fallback`,
 * `plan.pdf_engines`; App\Pdf\Settings\SchoolEngineSettings); the values below apply outside a school
 * (App\Pdf\Settings\ConfigEngineSettings). The Gotenberg URL is `platform.pdf.gotenberg_url` first.
 */
return [

    // Engine for a document type when the school did not choose (`pdf.engine.<document>` default).
    'default_engine' => env('PDF_DEFAULT_ENGINE', 'gotenberg'),

    // Per document type: card, attendance, proof, receipt, invoice, report (empty = default_engine).
    'engines' => [],

    // `pdf.fallback`: tried in order after the chosen engine fails. Server engines only.
    'fallback' => ['gotenberg', 'mpdf'],

    // `plan.pdf_engines`: engines the plan allows.
    'allowed_engines' => ['gotenberg', 'mpdf', 'browser'],

    'gotenberg' => [
        // `platform.pdf.gotenberg_url` (env wins).
        'url' => env('PDF_GOTENBERG_URL', 'http://gotenberg:3000'),
        'timeout' => (int) env('PDF_GOTENBERG_TIMEOUT', 30),
        'connect_timeout' => (int) env('PDF_GOTENBERG_CONNECT_TIMEOUT', 3),
    ],

    'mpdf' => [
        // mPDF's font cache and temporary files (writable in the read-only image, D-179).
        'temp_dir' => storage_path('framework/cache/mpdf'),
    ],

    // Browser engine (pdfmake, D-195): the Vite entry of the page that builds the PDF on the viewer's device.
    // Empty = engine unavailable and the chain falls back to a server engine. Stays empty until
    // resources/js/pdf/browser.js is a Vite input (vite.config.js belongs to the frontend stage).
    'browser' => [
        'entry' => env('PDF_BROWSER_ENTRY', ''),
    ],

    'archive' => [
        // Archived proofs on the school disk (per school root), D-196.
        'disk' => 'school',
        'directory' => 'pdf-arsip',
    ],
];
