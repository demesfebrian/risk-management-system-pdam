<?php

declare(strict_types=1);

return [
    'title' => 'Key Risk Indicators',
    'subtitle' => 'KRIs assigned to risks with the status of their latest value.',
    'form_subtitle' => 'Choose a KRI from the library. A new KRI is submitted to the Risk Owner together with its thresholds.',
    'empty' => 'No KRIs match the filters.',
    'empty_for_risk' => 'This risk has no KRIs yet.',
    'no_value' => 'No value yet',
    'definition' => 'Definition and thresholds',
    'thresholds' => 'Thresholds',
    'quarter' => 'Q:quarter :year',
    'confirm_delete' => 'Remove this KRI from the risk?',

    'frequencies' => [
        'daily' => 'Daily',
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'annual' => 'Annual',
    ],

    'directions' => [
        'higher_worse' => 'Higher is worse',
        'lower_worse' => 'Lower is worse',
    ],

    'statuses' => [
        'green' => 'Green',
        'yellow' => 'Yellow',
        'red' => 'Red',
        'no_threshold' => 'No thresholds',
    ],

    'approval_status' => [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'returned' => 'Returned',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'responsible_owner' => 'Risk Owner (:name)',

    'fields' => [
        'code' => 'Code',
        'name' => 'KRI name',
        'kri' => 'KRI',
        'risk' => 'Risk',
        'description' => 'Formula / description',
        'unit' => 'Unit',
        'frequency' => 'Frequency',
        'direction' => 'Direction',
        'source' => 'Data source',
        'status' => 'Status',
        'approval_status' => 'Approval status',
        'signal' => 'Value status',
        'yellow_threshold' => 'Yellow threshold',
        'responsible' => 'Person responsible',
        'red_threshold' => 'Red threshold',
        'latest_value' => 'Latest value',
        'period' => 'Period',
        'value' => 'Value',
        'note' => 'Note',
        'recorded_by' => 'Recorded by',
    ],

    'help' => [
        'responsible' => 'The person who collects and records the values of this KRI. When empty, the Risk Owner is responsible.',
        'description' => 'How the indicator is calculated, or a short explanation.',
        'inactive' => 'Inactive KRIs cannot be assigned to new risks; KRIs already assigned keep running.',
        'kri' => 'Only active KRIs not yet assigned to this risk.',
        'no_kri' => 'All active KRIs are already assigned. Ask the Risk Admin to add KRIs to the library.',
        'thresholds' => [
            'higher_worse' => 'Higher is worse: Yellow starts at the yellow threshold and Red at the red threshold. The red threshold must be greater than the yellow threshold.',
            'lower_worse' => 'Lower is worse: Yellow starts at the yellow threshold and below, Red at the red threshold and below. The red threshold must be lower than the yellow threshold.',
        ],
        'thresholds_generic' => 'Choose a KRI first to see its threshold rule.',
        'threshold_blank' => 'Leave both empty if the thresholds are not set yet; values will show "No thresholds". Use a dot or comma for decimals, without thousand separators.',
        'no_threshold_status' => 'Thresholds are not set, so values show "No thresholds". Open a revision to set them.',
        'period' => 'This KRI is recorded :frequency. Pick any date within the period; an existing value for that period will be corrected.',
    ],

    'filters' => [
        'search' => 'Search risk code or KRI name',
        'all_units' => 'All units',
        'all_signals' => 'All value statuses',
        'all_status' => 'All approval statuses',
    ],

    'actions' => [
        'assign' => 'Assign KRI',
        'edit' => 'Edit risk KRI',
        'record' => 'Save value',
    ],

    'trend' => [
        'title' => 'Value trend (:unit)',
        'empty' => 'No values to show yet.',
        'aria' => 'Trend chart of :name values per period. Full details are in the values table.',
        'table_hint' => 'Each period value is also listed in the table below.',
    ],

    'values' => [
        'title' => 'Values per period',
        'empty' => 'No values yet.',
        'not_approved' => 'Values can be recorded once the KRI and its thresholds are approved by the Risk Owner.',
        'new' => 'Record value',
        'correct' => 'Correct value',
    ],

    'errors' => [
        'thresholds_pair' => 'Fill in both the yellow and red thresholds, or leave both empty.',
        'threshold_order' => [
            'higher_worse' => 'The red threshold must be greater than the yellow threshold.',
            'lower_worse' => 'The red threshold must be lower than the yellow threshold.',
        ],
        'future_period' => 'That period has not started yet.',
    ],

    'flash' => [
        'assigned' => 'KRI assigned as Draft. Submit it to the Risk Owner to start recording values.',
        'updated' => 'Risk KRI saved.',
        'deleted' => 'KRI removed from the risk.',
        'value_recorded' => 'Value for :period saved with status :status.',
        'value_corrected' => 'Value for :period corrected; the status is now :status.',
    ],

    'library' => [
        'title' => 'KRI library',
        'subtitle' => 'KRI definitions that work units can assign to risks.',
        'search' => 'Search KRI code or name',
        'used' => 'In use',
        'empty' => 'The KRI library is empty.',
        'confirm_delete' => 'Delete KRI :name from the library?',
        'in_use' => 'KRI :name is used by risks and cannot be deleted. Deactivate it instead.',
        'direction_locked' => 'The direction of a KRI already used by risks cannot change, because it defines what the thresholds mean.',
        'actions' => [
            'create' => 'Add KRI',
            'edit' => 'Edit KRI',
        ],
        'flash' => [
            'created' => 'KRI added to the library.',
            'updated' => 'KRI updated.',
            'deleted' => 'KRI :name deleted.',
        ],
    ],

    'import' => [
        'title' => 'Import KRI values',
        'subtitle' => 'Record values for many KRIs at once from an Excel template, up to :max rows per file.',
        'file' => 'Excel file',
        'file_help' => '.xlsx file based on the template, up to 5 MB.',
        'checking' => 'Checking and saving...',
        'steps' => [
            'template_title' => '1. Download the template',
            'template_help' => 'The template already lists every approved risk KRI in your unit. Fill in the period date and value on the rows you want to report.',
            'upload_title' => '2. Upload the file',
        ],
        'actions' => [
            'open' => 'Import values',
            'template' => 'Download template',
            'import' => 'Check and save',
        ],
        'columns' => [
            'risk_code' => 'Risk Code',
            'kri_code' => 'KRI Code',
            'period_date' => 'Period Date',
            'value' => 'Value',
            'note' => 'Note',
        ],
        'rules' => [
            'title' => 'Import rules',
            'items' => [
                'Only KRIs whose thresholds the Risk Owner has approved can be filled in.',
                'Any date within the period is accepted; an existing value for that period is corrected.',
                'A period may appear only once per risk KRI in one file.',
                'If any row is wrong, no values are saved. Fix the file and upload it again.',
            ],
        ],
        'template' => [
            'data_sheet' => 'KRI Values',
            'instructions_sheet' => 'Instructions',
            'reference_sheet' => 'Risk KRIs',
            'reference_headers' => ['Risk Code', 'Risk Title', 'KRI Code', 'KRI Name', 'Unit', 'Frequency', 'Direction', 'Yellow threshold', 'Red threshold', 'Latest period'],
            'instructions' => [
                'KRI value import instructions',
                'Fill in the ":sheet" sheet. Do not change the column headers in the first row.',
                'Each row already holds a Risk Code and KRI Code you may fill in. Details (unit, frequency, thresholds) are in the ":reference" sheet.',
                'Period Date: any date within the KRI period, as an Excel date or DD/MM/YYYY. Example for a monthly KRI for March 2027: 01/03/2027.',
                'Value: a number with a dot or comma as the decimal separator, without thousands separators.',
                'Note is optional.',
                'Rows with an empty Period Date, Value and Note are skipped. Delete or leave the rows of KRIs you are not reporting.',
                'For a period that already has a value, the old value is corrected and stays in the audit trail.',
                'Up to :max filled rows per file. If any row is wrong, no values are saved.',
            ],
        ],
        'report' => [
            'title' => 'The file cannot be saved yet',
            'summary' => ':errors errors found in :rows rows. No values were saved.',
            'truncated' => 'Only the first :shown errors are shown.',
            'row' => 'Row',
            'column' => 'Column',
            'message' => 'Message',
        ],
        'result' => [
            'title' => 'Import finished',
            'completed' => ':count values saved: :created new, :corrected corrected.',
            'failed' => 'Import failed',
            'open_list' => 'View KRI list',
        ],
        'errors' => [
            'file_required' => 'Choose an Excel file first.',
            'file_too_large' => 'The file may be at most :max MB.',
            'file_type' => 'The file must be an .xlsx file.',
            'unreadable' => 'The file cannot be read. Make sure it is a valid .xlsx file.',
            'wrong_template' => 'The column headers do not match the template. Download the latest template and copy your data into it.',
            'empty' => 'No row contains a date or value.',
            'too_many_rows' => 'The file has more than :max rows. Split it into several files.',
            'required' => 'Required.',
            'unknown_risk_kri' => 'KRI :kri is not assigned to risk :risk, is not approved, or is outside your unit.',
            'invalid_date' => 'Invalid date. Use an Excel date or DD/MM/YYYY.',
            'invalid_value' => 'The value must be a number, without thousands separators.',
            'duplicate_period' => 'Period :period is already filled in on row :row.',
            'too_long' => 'At most :max characters.',
            'not_allowed' => 'You may no longer record values for this KRI.',
            'row_failed' => 'Row :row: :message',
        ],
    ],
];
