<?php

declare(strict_types=1);

return [
    'title' => 'Incidents',
    'subtitle' => 'Register of incidents and loss events per work unit.',
    'form_subtitle' => 'The report is saved as a draft and then submitted to the unit Risk Owner for verification.',
    'empty' => 'No incidents match the filters.',
    'no_risk' => 'Not linked to a risk',
    'confirm_delete' => 'Delete draft incident :code?',
    'proposal_notice' => 'Fields are copied from the incident report. Once saved, the new risk is linked to that incident if the unit matches.',

    'status' => [
        'draft' => 'Draft',
        'submitted' => 'Awaiting verification',
        'returned' => 'Returned',
        'approved' => 'Verified',
        'rejected' => 'Rejected',
        'closed' => 'Closed',
    ],

    'sections' => [
        'event' => 'Event',
        'disruption' => 'Service disruption',
        'loss' => 'Loss',
        'follow_up' => 'Verification and links',
    ],

    'fields' => [
        'code' => 'Code',
        'title' => 'Event title',
        'description' => 'Description',
        'cause' => 'Cause',
        'location' => 'Location',
        'immediate_action' => 'Immediate action',
        'disruption_hours' => 'Disruption (hours)',
        'affected_customers' => 'Affected customers',
        'unit' => 'Work unit',
        'type' => 'Incident type',
        'category' => 'Risk category',
        'risk' => 'Related risk',
        'occurred_at' => 'Date occurred',
        'occurred_time' => 'Time occurred',
        'discovered_at' => 'Date discovered',
        'potential_loss' => 'Potential loss',
        'actual_loss' => 'Actual loss',
        'recovery_amount' => 'Recovery',
        'net_loss' => 'Net loss',
        'verifier' => 'Verifier (Risk Owner)',
        'status' => 'Status',
        'created_by' => 'Reported by',
        'closed_at' => 'Closed',
        'closing_note' => 'Closing note',
        'action_description' => 'Action',
        'pic' => 'PIC',
        'due_date' => 'Due date',
        'completion_note' => 'Completion note',
    ],

    'help' => [
        'code' => 'The incident code is generated from the unit and the year discovered.',
        'description' => 'Do not write the name of anyone suspected of being at fault.',
        'location' => 'Optional. E.g. a street, village, or installation.',
        'occurred_time' => 'Optional. Leave empty if the time is unknown.',
        'immediate_action' => 'Optional. What was done when the event happened.',
        'disruption' => 'Leave empty if the service was not disrupted. Hours may use a decimal comma, e.g. 2,5.',
        'unit' => 'The unit where the event happened. One incident belongs to one unit.',
        'loss' => 'In rupiah. Dots for thousands and a comma for decimals are accepted, e.g. 1.500.000,50. Leave empty for zero. Net loss = actual loss − recovery.',
        'verifier' => 'A Risk Owner of this unit or a parent unit. Reporters cannot verify their own report.',
        'no_verifier' => 'There is no other active Risk Owner for this unit. Contact the Risk Admin.',
        'risk' => 'Optional. Only risks of the same unit can be selected.',
    ],

    'filters' => [
        'search' => 'Search code or title',
        'all_units' => 'All units',
        'all_types' => 'All types',
        'all_status' => 'All statuses',
    ],

    'actions' => [
        'create' => 'Report incident',
        'edit' => 'Edit incident report',
        'save_draft' => 'Save draft',
        'propose_risk' => 'Propose new risk',
        'add_action' => 'Add action',
        'complete_action' => 'Mark complete',
        'close' => 'Close incident',
    ],

    'corrective' => [
        'title' => 'Corrective actions',
        'empty' => 'No corrective actions yet.',
        'after_approval' => 'Corrective actions are recorded after the report is verified.',
        'new' => 'New action',
        'edit' => 'Edit action',
        'open' => 'Open',
        'overdue' => 'Overdue',
        'done' => 'Done',
        'completed_on' => 'completed',
        'confirm_delete' => 'Delete this corrective action?',
    ],

    'close' => [
        'title' => 'Closing',
        'help' => 'The incident can be closed once every corrective action is complete. A closed incident cannot be reopened.',
        'confirm' => 'Close this incident? This cannot be undone.',
    ],

    'attachments' => [
        'title' => 'Supporting evidence',
        'help' => 'Photos, minutes, or other documents. Editable while the report is a draft or returned.',
    ],

    'for_risk' => [
        'title' => 'Related incidents',
        'empty' => 'No incidents are linked to this risk.',
    ],

    'errors' => [
        'amount' => 'Invalid amount. Example: 1.500.000 or 1500000,50.',
        'future_time' => 'The time of the event cannot be later than now.',
        'recovery_exceeds_actual' => 'Recovery cannot exceed the actual loss.',
        'open_actions' => 'Some corrective actions are not complete yet.',
        'stale' => 'The incident has changed. Reload the page and try again.',
    ],

    'flash' => [
        'created' => 'Incident :code saved as a draft.',
        'updated' => 'Incident :code updated.',
        'deleted' => 'Incident :code deleted.',
        'action_added' => 'Corrective action added.',
        'action_updated' => 'Corrective action updated.',
        'action_deleted' => 'Corrective action deleted.',
        'action_completed' => 'Corrective action marked complete.',
        'closed' => 'Incident closed.',
    ],

    'escalation' => [
        'title' => 'Incident escalation',
        'subtitle' => 'Loss threshold that escalates incidents to the Board of Directors and Risk Admins.',
        'threshold' => 'Actual loss threshold',
        'current' => 'Current threshold',
        'disabled' => 'Disabled',
        'updated_at' => 'Last changed',
        'count' => 'Escalated incidents',
        'help' => 'In rupiah, e.g. 100.000.000. Leave empty to disable escalation.',
        'how_title' => 'How it works',
        'how' => 'When an incident report is submitted or resubmitted and its actual loss (before recovery) reaches the threshold, the Board of Directors and Risk Admins receive an in-app and email notification. Each incident is escalated only once. Changing the threshold does not apply to incidents already submitted.',
        'badge' => 'Escalated :date',
        'short' => 'Escalated',
        'filter_label' => 'Escalation',
        'filter_all' => 'All incidents',
        'filter_only' => 'Escalated only',
        'errors' => [
            'positive' => 'The threshold must be greater than zero, or leave it empty to disable.',
        ],
        'flash' => [
            'saved' => 'Escalation threshold saved.',
            'disabled' => 'Incident escalation disabled.',
        ],
    ],

    'types' => [
        'title' => 'Incident types',
        'subtitle' => 'Classification of incident types for incident reports.',
        'search' => 'Search code or name',
        'empty' => 'No incident types yet.',
        'used' => 'Used',
        'confirm_delete' => 'Delete incident type :name?',
        'in_use' => 'Incident type :name is used by incidents. Deactivate it instead.',
        'help_inactive' => 'Inactive types cannot be chosen on new reports.',
        'fields' => [
            'code' => 'Code',
            'name' => 'Name',
            'description' => 'Description',
        ],
        'actions' => [
            'create' => 'Add type',
            'edit' => 'Edit incident type',
        ],
        'flash' => [
            'created' => 'Incident type added.',
            'updated' => 'Incident type updated.',
            'deleted' => 'Incident type :name deleted.',
        ],
    ],
];
