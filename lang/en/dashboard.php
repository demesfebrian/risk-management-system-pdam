<?php

declare(strict_types=1);

return [
    'scope_note' => 'Approved data only. Data is limited to your work unit.',
    'empty_period' => 'No approved assessments in this period yet.',
    'no_access' => 'You do not have access to dashboard data.',
    'reset' => 'Reset',
    'show_table' => 'Show as table',

    'filters' => [
        'period' => 'Period',
        'unit' => 'Work unit',
        'category' => 'Category',
        'all_units' => 'All units',
        'all_categories' => 'All categories',
        'no_period' => 'No periods yet',
    ],

    'tiles' => [
        'assessed' => 'Risks assessed',
        'above_appetite' => 'Above risk appetite',
        'above_appetite_note' => 'Based on residual score',
        'overdue' => 'Overdue treatments',
        'overdue_note' => 'Past target, not completed',
        'red_kri' => 'Red KRIs',
        'red_kri_note' => 'Latest value beyond the red threshold',
        'net_loss' => 'Net loss',
        'net_loss_note' => 'Last 12 months',
    ],

    'heat_map' => [
        'title' => 'Risk heat map',
        'inherent' => 'Inherent',
        'residual' => 'Residual',
        'matrix' => 'Matrix: :name',
        'no_matrix' => 'No active matrix yet.',
        'caption' => 'Rows: likelihood, columns: impact. Numbers are risk counts.',
        'cell' => 'Score :score (:level): :count risks',
        'other_matrix' => ':count assessment uses another matrix and is not shown.|:count assessments use another matrix and are not shown.',
    ],

    'top' => [
        'title' => 'Top 10 risks',
        'inherent' => 'Inherent',
        'residual' => 'Residual',
        'above_appetite' => 'Above appetite',
    ],

    'levels' => [
        'title' => 'Risk level profile',
        'aria' => 'Risk count per residual level',
        'level' => 'Level',
        'series' => 'Risk count',
    ],

    'categories' => [
        'title' => 'Risks by category',
        'aria' => 'Risk count per category',
        'series' => 'Risk count',
        'above' => 'Above appetite',
        'above_note' => ':count above appetite',
    ],

    'mitigation' => [
        'title' => 'Treatment status by unit',
        'empty' => 'No approved treatment plans yet.',
        'link' => ':count :status treatments in :unit',
    ],

    'kri' => [
        'title' => 'KRI status',
        'red_list' => 'Red KRIs',
        'risk' => 'Risk',
        'latest' => 'Latest value',
        'status' => [
            'red' => 'Red',
            'yellow' => 'Yellow',
            'green' => 'Green',
            'no_threshold' => 'No threshold',
            'no_value' => 'No value yet',
        ],
    ],

    'loss' => [
        'title' => 'Incident loss trend',
        'aria' => 'Net incident loss per month',
        'month' => 'Month',
        'count' => 'Incidents',
        'series' => 'Net loss',
        'count_note' => ':count incident|:count incidents',
        'note' => 'By occurrence date, incidents with Approved or Closed status. Not affected by the period filter.',
    ],

    'accounts' => [
        'title' => 'Account summary',
        'active' => 'Active',
        'locked' => 'Locked',
        'inactive' => 'Inactive',
        'password_expired' => 'Password expired',
        'note' => 'Super Admin does not access risk data.',
    ],
];
