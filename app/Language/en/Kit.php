<?php

/**
 * English texts of the shared React kits (resources/js/components/spmb/kit-text.ts holds the Indonesian
 * defaults). Public pages that use a kit declare `Kit` in their language files (D-143).
 */
return [
    'table' => [
        'search'             => 'Search…',
        'searchLabel'        => 'Search data',
        'filterAll'          => 'All',
        'clearFilters'       => 'Clear filters',
        'perPage'            => 'Rows per page',
        'range'              => '{from}–{to} of {total}',
        'loading'            => 'Loading data…',
        'previous'           => 'Previous',
        'next'               => 'Next',
        'page'               => 'Page {page}',
        'pagination'         => 'Change page',
        'sortBy'             => 'Sort by {column}',
        'emptyTitle'         => 'No data yet',
        'emptyDescription'   => 'Data will appear here once it is added.',
        'noMatchTitle'       => 'Nothing matches',
        'noMatchDescription' => 'Try another word or clear the filters.',
    ],
    'file' => [
        'choose'    => 'Choose a file',
        'drop'      => 'Drag a file here or click to choose',
        'hintTypes' => 'File types: {types}.',
        'hintSize'  => 'Largest size {size}.',
        'hintCount' => 'At most {count} files.',
        'wrongType' => 'The file "{name}" cannot be used. Choose a {types} file.',
        'tooBig'    => 'The file "{name}" is too large ({size}). Largest size {max}.',
        'tooMany'   => 'At most {count} files. Remove one first if you want to replace it.',
        'remove'    => 'Remove {name}',
        'uploading' => 'Uploading {percent}%',
        'list'      => 'Chosen files',
        'or'        => 'or',
    ],
    'confirm' => [
        'title'   => 'Continue?',
        'confirm' => 'Yes, continue',
        'cancel'  => 'Cancel',
        'failed'  => 'That did not work. Please try again shortly.',
    ],
    'form' => [
        'required'  => 'required',
        'submit'    => 'Save',
        'saving'    => 'Saving…',
        'select'    => 'Choose one',
        'fixErrors' => 'Some answers need fixing. Please check the marked boxes.',
    ],
];
