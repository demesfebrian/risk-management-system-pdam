<?php

declare(strict_types=1);

return [
    'choose' => 'Choose...',

    'status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],

    'org_unit_levels' => [
        'direksi' => 'Board of Directors',
        'bagian' => 'Department',
        'sub_bagian' => 'Division',
        'cabang' => 'Branch / Service Unit',
        'ipa' => 'Water Treatment Plant',
    ],

    'org_units' => [
        'title' => 'Work Units',
        'subtitle' => 'Hierarchical organization structure used for per-unit data scoping.',
        'empty' => 'No work units yet.',
        'no_parent' => 'No parent (top level)',
        'parent_cycle' => 'The parent cannot be the unit itself or one of its descendants.',
        'in_use' => 'Unit :name still has sub-units or users. Deactivate it instead.',
        'confirm_delete' => 'Delete unit :name?',

        'fields' => [
            'code' => 'Code',
            'name' => 'Unit name',
            'level' => 'Level',
            'parent' => 'Parent',
            'users' => 'Users',
            'status' => 'Status',
        ],

        'filters' => [
            'search' => 'Search name or code',
            'all_levels' => 'All levels',
            'all_status' => 'All statuses',
        ],

        'help' => [
            'code' => 'Uppercase letters, digits, dots, underscores, or hyphens.',
            'inactive' => 'Inactive units cannot be chosen for users or new data, but their history is kept.',
        ],

        'actions' => [
            'create' => 'Add unit',
            'edit' => 'Edit unit',
        ],

        'flash' => [
            'created' => 'Work unit added.',
            'updated' => 'Work unit saved.',
            'deleted' => 'Unit :name deleted.',
        ],
    ],

    'process_areas' => [
        'title' => 'Process Areas',
        'subtitle' => 'Business process areas where risks sit; separate from risk categories and required on new risks.',
        'search' => 'Search name or scope',
        'empty' => 'No process areas yet.',
        'used' => 'Used',
        'confirm_delete' => 'Delete process area :name?',
        'in_use' => 'Process area :name is used by risks. Deactivate it instead.',
        'help_inactive' => 'Inactive areas cannot be chosen on new risks.',
        'fields' => [
            'name' => 'Process area',
            'scope' => 'Scope',
        ],
        'actions' => [
            'create' => 'Add process area',
            'edit' => 'Edit process area',
        ],
        'flash' => [
            'created' => 'Process area added.',
            'updated' => 'Process area updated.',
            'deleted' => 'Process area :name deleted.',
        ],
    ],

    'categories' => [
        'title' => 'Risk Taxonomy',
        'subtitle' => 'Risk categories with risk appetite (score limit) and tolerance (description) per category.',
        'empty' => 'No risk categories yet.',
        'no_parent' => 'No parent (level 1 category)',
        'inherited' => 'Inherited from the parent category',
        'parent_not_top_level' => 'The parent must be a level 1 category other than the category itself.',
        'has_children' => 'This category has sub-categories, so it must stay at level 1.',
        'in_use' => 'Category :name still has sub-categories. Deactivate it instead.',
        'confirm_delete' => 'Delete category :name?',

        'fields' => [
            'code' => 'Code',
            'name' => 'Category name',
            'description' => 'Description',
            'parent' => 'Parent category',
            'appetite' => 'Risk appetite',
            'tolerance' => 'Tolerance',
            'allows_acceptance' => 'Accept response allowed',
            'status' => 'Status',
        ],

        'filters' => [
            'search' => 'Search name or code',
        ],

        'help' => [
            'parent' => 'Leave empty for a level 1 category; choose a level 1 category to create a sub-category.',
            'appetite' => 'Appetite is a residual score limit. Tolerance is a description of the objective deviation that is still acceptable.',
            'appetite_field' => 'A residual score above this value requires a treatment plan or an approved risk acceptance.',
            'tolerance_field' => 'Write it in the unit of the objective, such as achievement percentage or hours of disruption. It is not a second score limit.',
            'allows_acceptance' => 'When off, risks of this category cannot be accepted and always need a treatment plan.',
            'child_inherits' => 'Sub-categories use the risk appetite and tolerance of their parent.',
        ],

        'actions' => [
            'create' => 'Add category',
            'edit' => 'Edit category',
            'add_child' => 'Add sub',
        ],

        'flash' => [
            'created' => 'Risk category added.',
            'updated' => 'Risk category saved.',
            'deleted' => 'Category :name deleted.',
        ],
    ],

    'matrix' => [
        'title' => 'Risk Matrix',
        'subtitle' => 'Likelihood and impact scales, risk levels and their score ranges. The score is read from the matrix cell value.',
        'empty' => 'No risk matrix yet.',
        'active' => 'Active',
        'not_set' => 'Not set',
        'levels_title' => 'Risk levels',
        'scale_title' => ':axis scale',
        'cells_title' => 'Matrix cell values',
        'cell_label' => 'Score for likelihood :likelihood and impact :impact',
        'category_criteria_title' => 'Impact measures per category',
        'heat_map_caption' => 'Rows: likelihood, columns: impact, cells: score.',
        'cell_title' => 'Score :score: :level',
        'ranges_invalid' => 'Level score ranges must be contiguous without gaps or overlaps, from 1 to :max.',
        'appetite_conflict' => 'The matrix cannot be activated because its maximum score :max is below the risk appetite of: :categories. Adjust those categories first.',
        'in_use' => 'Matrix :name is used by risk assessments and cannot be deleted.',
        'confirm_activate' => 'Activate :name? The currently active matrix will be deactivated.',
        'confirm_delete' => 'Delete matrix :name?',

        'axis' => [
            'likelihood' => 'Likelihood',
            'impact' => 'Impact',
        ],

        'fields' => [
            'name' => 'Matrix name',
            'likelihood_size' => 'Likelihood scale size',
            'impact_size' => 'Impact scale size',
            'value' => 'Value',
            'label' => 'Label',
            'likelihood_criteria' => 'Criteria',
            'non_financial' => 'Non-financial criteria',
            'financial' => 'Financial criteria',
            'level_name' => 'Level name',
            'min_score' => 'Min score',
            'max_score' => 'Max score',
            'score_range' => 'Score range',
            'color' => 'Color',
        ],

        'help' => [
            'levels' => 'Score ranges must cover 1 to :max without gaps or overlaps.',
            'cells' => 'Fill every cell with a positive whole number. The highest value sets the upper bound of the level ranges.',
            'create' => 'A new matrix starts with default labels and levels that can be changed afterwards. The first matrix is activated automatically.',
        ],

        'actions' => [
            'create' => 'Add matrix',
            'edit' => 'Edit matrix',
            'activate' => 'Activate',
            'add_level' => 'Add level',
        ],

        'flash' => [
            'created' => 'Risk matrix added.',
            'updated' => 'Risk matrix saved.',
            'activated' => 'Matrix :name is now active.',
            'deleted' => 'Matrix :name deleted.',
        ],
    ],

    'periods' => [
        'title' => 'Assessment Periods',
        'subtitle' => 'Monthly, quarterly or annual assessment periods. Closed periods are locked against changes.',
        'empty' => 'No assessment periods yet.',
        'overlap' => 'The date range overlaps period :name of the same type.',
        'in_use' => 'Period :name is used by risk assessments or risk contexts and cannot be deleted.',
        'closed_meta' => 'Closed :time by :user',
        'confirm_delete' => 'Delete period :name?',
        'close_title' => 'Close period :name',
        'reopen_title' => 'Reopen period :name',
        'history_title' => 'History of period :name',
        'history_empty' => 'This period has never been closed.',

        'types' => [
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'annual' => 'Annual',
        ],

        'status' => [
            'open' => 'Open',
            'closed' => 'Closed',
        ],

        'log_actions' => [
            'closed' => 'Period closed',
            'reopened' => 'Period reopened',
        ],

        'names' => [
            'quarterly' => 'Q:quarter :year',
            'annual' => 'Year :year',
        ],

        'fields' => [
            'name' => 'Period name',
            'type' => 'Type',
            'start_date' => 'Start date',
            'end_date' => 'End date',
            'range' => 'Date range',
            'status' => 'Status',
            'note' => 'Note (optional)',
            'reason' => 'Reason for reopening',
        ],

        'filters' => [
            'all_types' => 'All types',
        ],

        'help' => [
            'lock' => 'Data in a closed period cannot be changed. Only a Risk Admin can reopen it, with a recorded reason.',
            'suggestion' => 'End date and name are filled in from the type and start date, and can still be changed.',
            'close' => 'Once closed, the period and its related data are locked against changes.',
            'reopen' => 'The reason for reopening is recorded in the period history and cannot be deleted.',
        ],

        'actions' => [
            'create' => 'Add period',
            'edit' => 'Edit period',
            'close' => 'Close period',
            'reopen' => 'Reopen',
            'history' => 'History',
        ],

        'flash' => [
            'created' => 'Assessment period added.',
            'updated' => 'Assessment period saved.',
            'closed' => 'Period :name closed.',
            'reopened' => 'Period :name reopened.',
            'deleted' => 'Period :name deleted.',
        ],
    ],

    'branding' => [
        'title' => 'Identity',
        'subtitle' => 'Organization name, logo, and primary color shown in the application, PDF and Excel reports, and emails.',
        'preview' => 'Preview',
        'errors' => [
            'low_contrast' => 'This color is too light for a white background. Choose a darker color so buttons and text stay readable.',
        ],
        'fields' => [
            'name' => 'Organization name',
            'short_name' => 'Short name',
            'primary_color' => 'Primary color',
            'logo' => 'Logo',
            'remove_logo' => 'Remove logo',
        ],
        'help' => [
            'name' => 'Shown in report headers and the sidebar.',
            'short_name' => 'Shown in the tab title, sidebar, and email sign-off (20 characters at most).',
            'primary_color' => 'Used for primary buttons and menu markers. The text color on top is chosen automatically. Leave empty for the default color.',
            'logo' => 'PNG or JPG, :max KB at most. SVG is not supported. The logo is not used in PDFs yet.',
        ],
        'actions' => [
            'save' => 'Save identity',
            'reset' => 'Restore defaults',
            'default_color' => 'Default color',
        ],
        'confirm_reset' => 'Restore the name, logo, and color to their defaults? The uploaded logo will be deleted.',
        'flash' => [
            'saved' => 'Organization identity saved.',
            'reset' => 'Organization identity restored to defaults.',
        ],
    ],

    'risk_team' => [
        'title' => 'Risk Management Team',
        'subtitle' => 'Who gives an opinion on risk acceptances before the Board of Directors decides.',
        'chairs' => 'Head of the Risk Management Team',
        'no_chair' => 'None yet. The Super Admin assigns this role from the Users menu.',
        'alternate' => 'Alternate member',
        'alternate_help' => 'The team member who gives the opinion when the risk belongs to the unit of the head of the team. Choose a member from another unit.',
        'none' => 'Not appointed',
        'how_title' => 'How it works',
        'how' => 'A risk acceptance above risk appetite is approved by the Risk Owner, receives an opinion from the head of the Risk Management Team, and is then decided by the Board of Directors. The opinion is not an approval. Without it, the Board cannot decide yet.',
        'due_day' => 'Monthly report due date',
        'due_day_help' => 'Day of the following month, 1 to :max. The default is 15.',
        'saved' => 'Risk Management Team settings saved.',
    ],

    'notifications' => [
        'title' => 'Notifications',
        'subtitle' => 'Approval escalation limit and the texts of notifications the application sends.',
        'escalation' => [
            'title' => 'Approval escalation',
            'description' => 'Items not decided by their approver within this limit are forwarded to the Risk Owner of the parent unit, or to Risk Admins when there is none. Working days are Monday to Friday; public holidays are not counted yet.',
            'days' => 'Working day limit',
            'help' => 'Enter 0 to turn escalation off. Maximum :max working days.',
            'save' => 'Save limit',
        ],
        'templates' => [
            'title' => 'Notification templates',
            'description' => 'Change the title and body of notifications. Leave a field empty to use the default text. Placeholders (e.g. :type) are replaced when the notification is sent.',
            'title_field' => 'Title',
            'body_field' => 'Body',
            'placeholders' => 'Placeholders',
            'default' => 'Default',
            'use_default' => 'Use default',
            'save' => 'Save templates',
            'names' => [
                'workflow_awaiting' => 'Item awaiting approval',
                'workflow_approved' => 'Item approved',
                'workflow_returned' => 'Item returned',
                'workflow_rejected' => 'Item rejected',
                'workflow_escalated' => 'Approval escalation',
                'kri_breach' => 'KRI enters the Yellow or Red zone',
                'kri_missing' => 'KRI value not recorded',
                'incident_escalated' => 'Incident escalation',
                'report_ready' => 'Report ready to download',
                'report_scheduled' => 'Scheduled report sent',
            ],
            'note' => 'Mitigation due reminders keep the default text because it depends on the number of days left.',
        ],
        'errors' => [
            'unknown_placeholder' => ':attribute contains placeholders that are not available: :placeholders.',
        ],
        'flash' => [
            'escalation_saved' => 'Escalation limit saved.',
            'templates_saved' => 'Notification templates saved.',
        ],
    ],

    'library' => [
        'title' => 'Library',
        'subtitle' => 'Risk and control templates that Risk Officers can use when filling in forms. Content is copied, so editing a template does not change records already created.',
        'risks' => ['title' => 'Risk library', 'empty' => 'No risk templates yet.', 'confirm_delete' => 'Delete risk template :name?'],
        'controls' => ['title' => 'Control library', 'empty' => 'No control templates yet.', 'confirm_delete' => 'Delete control template :name?'],
        'fields' => [
            'code' => 'Code',
            'title' => 'Risk title',
            'name' => 'Control name',
            'type' => 'Type',
            'category' => 'Category',
            'description' => 'Description',
            'status' => 'Status',
        ],
        'help' => ['inactive' => 'Inactive templates are hidden when entering data but kept.', 'no_category' => 'No category'],
        'actions' => [
            'add' => 'Add',
            'create_risk' => 'Add risk template',
            'edit_risk' => 'Edit risk template',
            'create_control' => 'Add control template',
            'edit_control' => 'Edit control template',
        ],
        'flash' => [
            'created' => 'Template saved.',
            'updated' => 'Template updated.',
            'deleted' => 'Template :name deleted.',
        ],
    ],
];
