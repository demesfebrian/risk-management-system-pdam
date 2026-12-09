<?php

declare(strict_types=1);

return [
    'title' => 'Approval Delegation',
    'subtitle' => 'Temporarily hand your approval authority to another Risk Owner during leave or business trips.',
    'help' => 'During the period, the delegate can approve, return, or reject items waiting for you, and can see your unit data. You can still act as well. The delegate cannot approve data they made themselves.',
    'empty' => 'No delegations yet.',

    'fields' => [
        'delegator' => 'Delegator',
        'delegate' => 'Delegate',
        'period' => 'Period',
        'starts_on' => 'From',
        'ends_on' => 'Until',
        'reason' => 'Reason',
        'status' => 'Status',
    ],

    'status' => [
        'active' => 'Active',
        'scheduled' => 'Scheduled',
        'ended' => 'Ended',
        'revoked' => 'Revoked',
    ],

    'actions' => [
        'create' => 'New delegation',
        'save' => 'Save delegation',
        'revoke' => 'Revoke',
    ],
    'select_delegate' => 'Select a delegate',
    'mine' => 'You',
    'confirm_revoke' => 'Revoke this delegation? The delegate loses the authority immediately.',

    'errors' => [
        'self' => 'You cannot delegate to yourself.',
        'not_approver' => 'The delegate must be an active user with approval rights.',
        'past' => 'The start date cannot be before today.',
        'overlap' => 'A delegation to this person already overlaps this period.',
    ],

    'flash' => [
        'created' => 'Delegation saved.',
        'revoked' => 'Delegation revoked.',
    ],
];
