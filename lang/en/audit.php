<?php

declare(strict_types=1);

return [
    'title' => 'Audit Trail',
    'subtitle' => 'Record of data changes and security activity. Logs cannot be changed or deleted.',
    'empty' => 'No matching logs.',
    'system' => 'System',

    'tabs' => [
        'data' => 'Data changes',
        'security' => 'Security activity',
    ],

    'events' => [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
    ],

    'entities' => [
        'user' => 'User',
        'org_unit' => 'Organization unit',
        'risk_category' => 'Risk category',
        'risk_matrix' => 'Risk matrix',
        'risk_matrix_scale' => 'Matrix scale',
        'risk_level' => 'Risk level',
        'risk_period' => 'Assessment period',
        'risk_context' => 'Risk context',
        'risk_context_objective' => 'Risk context objective',
        'risk_context_stakeholder' => 'Risk context stakeholder',
        'risk_context_regulation' => 'Risk context regulation or SOP',
        'risk' => 'Risk',
        'risk_cause' => 'Risk cause',
        'risk_impact' => 'Risk impact',
        'attachment' => 'Attachment',
        'risk_assessment' => 'Risk assessment',
        'risk_assessment_score' => 'Assessment score',
        'risk_control' => 'Risk control',
        'risk_treatment' => 'Treatment plan',
        'risk_acceptance_opinion' => 'Opinion on a risk acceptance',
        'treatment_progress_update' => 'Treatment progress',
        'treatment_extension' => 'Due date extension',
        'kri' => 'KRI library',
        'risk_kri' => 'Risk KRI',
        'kri_value' => 'KRI value',
        'incident' => 'Incident',
        'incident_type' => 'Incident type',
        'incident_action' => 'Incident corrective action',
        'team_report' => 'Risk Management Team report',
        'app_setting' => 'Application setting',
    ],

    'fields' => [
        'time' => 'Time',
        'user' => 'User',
        'event' => 'Action',
        'entity' => 'Record',
        'fields' => 'Fields',
        'ip' => 'IP address',
        'user_agent' => 'Device',
        'field' => 'Field',
        'old_value' => 'Old value',
        'new_value' => 'New value',
    ],

    'filters' => [
        'search' => 'Search user or record name',
        'search_user' => 'Search username',
        'all_entities' => 'All records',
        'all_events' => 'All actions',
        'from' => 'From date',
        'to' => 'To date',
        'reset' => 'Reset filters',
    ],

    'actions' => [
        'detail' => 'Details',
    ],

    'security_events' => [
        'login_succeeded' => 'Login succeeded',
        'login_failed' => 'Login failed',
        'login_blocked' => 'Login refused (account locked/inactive)',
        'account_locked_out' => 'Account locked automatically',
        'logout' => 'Logout',
        'password_changed' => 'Password changed',
        'password_reset' => 'Password reset',
        'account_created' => 'Account created',
        'account_locked' => 'Account locked',
        'account_unlocked' => 'Account unlocked',
        'account_deactivated' => 'Account deactivated',
        'account_activated' => 'Account activated',
    ],
];
