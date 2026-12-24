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
        'process_area' => 'Process area',
        'all_process_areas' => 'All process areas',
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
        'target' => 'Target',
        'previous_matrix' => 'This period was assessed with an earlier matrix. Its scores are not comparable with periods that use the active matrix.',
        'matrix' => 'Matrix: :name',
        'no_matrix' => 'No active matrix yet.',
        'caption' => 'Rows: likelihood, columns: impact. Numbers are risk counts.',
        'cell' => 'Score :score (:level): :count risks',
        'other_matrix' => ':count assessment uses another matrix and is left out of the maps, levels and ranking.|:count assessments use another matrix and are left out of the maps, levels and ranking.',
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

    'process_areas' => [
        'title' => 'Risks by process area',
        'unset' => 'Not set',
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

    'kri_trend' => [
        'title' => 'KRI trend',
        'note' => 'KRI count per signal, last 12 months. Not affected by the period filter.',
        'aria' => 'KRI count per signal each month',
        'empty' => 'No KRI values in the last 12 months.',
    ],

    'loss' => [
        'title' => 'Incident loss trend',
        'aria' => 'Net incident loss per month',
        'month' => 'Month',
        'count' => 'Incidents',
        'series' => 'Net loss',
        'count_note' => ':count incident|:count incidents',
        'note' => 'By occurrence date, incidents with Approved or Closed status. Not affected by the period filter; the process area filter only counts incidents linked to a risk.',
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
