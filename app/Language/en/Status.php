<?php

/** Status labels on the public website in English (D-109); see app/Language/id/Status.php. */
return [
    'applicant' => [
        'registered' => 'Registered',
        'verified'   => 'Checked',
        'cancelled'  => 'Cancelled',
    ],
    'documents' => [
        'incomplete' => 'Not complete yet',
        'pending'    => 'Waiting to be checked',
        'to_follow'  => 'Some to follow',
        'complete'   => 'Complete',
    ],
    'document' => [
        'belum'            => 'Not handed in yet',
        'diunggah'         => 'Waiting to be checked',
        'diterima'         => 'Accepted',
        'ditolak'          => 'Rejected',
        'perlu_diperbaiki' => 'Needs fixing',
    ],
    'method' => [
        'mandiri' => 'Registered on their own',
        'dibantu' => 'Helped at the school',
    ],
    'test' => [
        'unscheduled' => 'Not scheduled yet',
        'scheduled'   => 'Scheduled',
        'pending'     => 'Not taken yet',
        'present'     => 'Present',
        'absent'      => 'Absent',
        'finished'    => 'Test finished',
        'rescheduled' => 'Rescheduled',
    ],
    // Test scores (D-123, overhaul stage 12): test_results.status and test_summaries.status.
    'score' => [
        'draft'     => 'Draft',
        'approved'  => 'Approved',
        'published' => 'Published',
    ],
    'announcement' => [
        'draft'     => 'Draft',
        'approved'  => 'Scheduled',
        'published' => 'Live',
    ],
    'admission' => [
        'draft'     => 'Draft',
        'approved'  => 'Approved',
        'published' => 'Published',
    ],
    'gender' => [
        'L' => 'Male',
        'P' => 'Female',
    ],
];
