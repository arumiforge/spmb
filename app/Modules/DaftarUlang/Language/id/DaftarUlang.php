<?php

/**
 * Daftar Ulang (overhaul stage 15, D-160): lookup, workspace, statuses, exceptions and paper originals.
 * English keys, friendly Indonesian values (spmb-copy). Owned by package a1; `placeholder` and `tabs` are shared
 * with the workspace tab registry. Status labels: lang('Status.reregistration.<code>'), lang('Status.interview.<code>').
 */
return [
    'title' => 'Daftar Ulang',

    // Workspace tabs (core ones; extension tabs carry their own label).
    'tabs' => [
        'summary'   => 'Ringkasan',
        'documents' => 'Berkas Asli',
    ],

    // PlaceholderTab: areas a later stage builds.
    'placeholder' => [
        'title' => '{0} segera hadir',
        'text'  => 'Bagian ini sedang disiapkan. Statusnya tetap tercatat di sini.',
    ],
];
