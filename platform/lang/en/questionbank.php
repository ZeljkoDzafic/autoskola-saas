<?php

return [
    'not_official' => 'Enter the source and licence. Vozačka does not claim the questions are official.',
    'source' => [
        'unspecified' => 'Source not specified',
        'label' => 'Source: :name',
        'license' => 'Licence: :name',
        'version' => 'version :name',
    ],
    'fields' => [
        'source_type' => 'Source type',
        'source_name' => 'Source name',
        'license_name' => 'Licence',
        'source_version' => 'Version',
        'source_url' => 'Source link',
        'source_checked_on' => 'Source checked',
    ],
    'types' => [
        'school_own' => 'School\'s own questions',
        'licensed' => 'Licensed',
        'open_license' => 'Open licence',
    ],
    'import' => [
        'action' => 'Import CSV',
        'help' => 'CSV header: area,question_text,explanation,option_a,option_b,option_c,option_d,correct. All or nothing. The bank must have a declared source.',
        'file' => 'CSV file',
        'done' => 'Questions imported: :count',
        'failed' => 'Import failed, nothing was saved',
        'line' => 'Row :line',
        'errors' => [
            'source_missing' => 'The bank has no declared source',
            'too_large' => 'File is too large',
            'unreadable' => 'File is not readable',
            'header' => 'Invalid header',
            'empty' => 'Empty file',
            'too_many_rows' => 'Too many rows (maximum 2000)',
            'area' => 'Area is required',
            'question_text' => 'Question text is required',
            'options_min' => 'At least two options are required',
            'options_gap' => 'Option D without option C',
            'option_length' => 'Option is too long',
            'explanation' => 'Explanation is too long',
            'correct' => 'Correct answer must be a-d',
            'correct_empty' => 'The correct option is empty',
        ],
    ],
];
