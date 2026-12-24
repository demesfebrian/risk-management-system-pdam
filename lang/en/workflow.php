<?php

declare(strict_types=1);

return [
    'title' => 'Approval',
    'approver' => 'Approver: :name',
    'no_actions' => 'There is no approval action you can take at this status.',
    'self_approval' => 'You created or submitted this record, so you cannot approve, return, or reject it.',

    'actions' => [
        'submit' => 'Submit',
        'approve' => 'Approve',
        'return' => 'Return',
        'reject' => 'Reject',
        'revise' => 'Revise',
    ],

    'comment' => 'Comment',
    'comment_help' => 'Required for Return, Reject, and Revise. Maximum 2,000 characters.',

    'confirm' => [
        'submit' => 'Submit this record to the approver? It cannot be edited while awaiting approval.',
        'approve' => 'Approve this record?',
        'return' => 'Return this record to the maker for correction?',
        'reject' => 'Reject this record? Rejection is final and the record cannot be submitted again.',
        'revise' => 'Open a revision of this approved record? It returns to Draft and must be approved again.',
    ],

    'history' => [
        'title' => 'Approval history',
        'empty' => 'Not submitted yet.',
    ],

    'flash' => [
        'submit' => 'Record submitted to the approver.',
        'approve' => 'Record approved.',
        'forwarded' => 'Approved and forwarded to the next approval step.',
        'return' => 'Record returned to the maker.',
        'reject' => 'Record rejected.',
        'revise' => 'Revision opened. The record is back in Draft.',
    ],

    'errors' => [
        'comment_required' => 'Enter a comment for this action.',
        'stale' => 'The record status has changed. Reload the page and try again.',
        'period_closed' => 'The assessment period is closed, so the record cannot be processed.',
        'self_approval' => 'A maker cannot process the approval of a record they created or submitted.',
    ],

    'inbox' => [
        'title' => 'Inbox',
        'subtitle' => 'Records waiting for your action.',
        'awaiting' => 'Awaiting your approval',
        'opinions' => 'Awaiting your opinion',
        'returned' => 'Returned for correction',
        'empty' => 'Nothing is waiting for your action.',
        'type' => 'Type',
        'item' => 'Record',
        'unit' => 'Work unit',
        'since' => 'Since',
        'types' => [
            'risk_context' => 'Risk Context',
            'risk' => 'Risk',
            'risk_assessment' => 'Assessment',
            'risk_treatment' => 'Treatment plan',
            'treatment_progress_update' => 'Treatment progress',
            'treatment_extension' => 'Due date extension',
            'risk_kri' => 'Risk KRI',
            'incident' => 'Incident',
        ],
    ],
];
