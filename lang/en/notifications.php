<?php

declare(strict_types=1);

return [
    'title' => 'Notifications',
    'subtitle' => 'Tasks, deadlines and KRI alerts for you.',
    'empty' => 'No notifications yet.',
    'unread_marker' => '(unread)',

    'bell' => [
        'none' => 'Notifications',
        'unread' => '{1} Notifications, :count unread|[2,*] Notifications, :count unread',
    ],

    'filters' => [
        'label' => 'Show',
        'all' => 'All notifications',
        'unread' => 'Unread (:count)',
    ],

    'actions' => [
        'mark_read' => 'Mark as read',
        'mark_all' => 'Mark all as read',
    ],

    'mail' => [
        'greeting' => 'Dear :name,',
        'open' => 'Open in the application',
        'salutation' => 'Regards, :app',
    ],

    'workflow' => [
        'comment' => 'Comment: ":comment"',
        'awaiting' => [
            'title' => ':type awaiting your approval',
            'body' => ':actor submitted the :type ":title" for your approval.',
        ],
        'approved' => [
            'title' => ':type approved',
            'body' => ':actor approved the :type ":title".',
        ],
        'returned' => [
            'title' => ':type returned',
            'body' => ':actor returned the :type ":title" for correction.',
        ],
        'escalated' => [
            'title' => ':type has waited more than :days working days',
            'body' => ':type ":title" in :unit has not been decided for more than :days working days. Current approvers: :approvers.',
        ],
        'rejected' => [
            'title' => ':type rejected',
            'body' => ':actor rejected the :type ":title".',
        ],
    ],

    'kri_breach' => [
        'title' => 'KRI :kri on :risk is :status',
        'body' => ':kri on risk :risk for :period is :value (:status). Yellow threshold :yellow, red threshold :red.',
    ],

    'kri_missing' => [
        'title' => 'KRI :kri value on :risk not recorded',
        'body' => 'The :kri value on risk :risk for :period has not been recorded.',
    ],

    'treatment_due' => [
        'due_title' => '{0} Mitigation plan for :risk is due today|{1} Mitigation plan for :risk is due tomorrow|[2,*] Mitigation plan for :risk is due in :days days',
        'due_body' => '{0} Mitigation plan ":title" is due today (:date). Verified progress :progress%.|{1} Mitigation plan ":title" is due tomorrow (:date). Verified progress :progress%.|[2,*] Mitigation plan ":title" is due on :date, in :days days. Verified progress :progress%.',
        'overdue_title' => 'Mitigation plan for :risk is overdue',
        'overdue_body' => 'Mitigation plan ":title" passed its :date deadline :days days ago. Verified progress :progress%. Update the progress or request a deadline extension.',
    ],

    'incident_escalated' => [
        'title' => 'Incident escalation :code: loss :loss',
        'body' => 'Incident :code ":title" at :unit recorded an actual loss of :loss, reaching the escalation threshold of :threshold. Report status: :status.',
    ],

    'command' => [
        'treatments' => 'Mitigation reminders sent to :count recipients.',
        'kri' => 'KRI value reminders sent to :count recipients.',
        'escalated' => 'Approval escalations sent to :count recipients.',
        'scheduled_reports' => 'Scheduled reports requested for :count schedules.',
    ],
    'report_scheduled' => [
        'title' => 'Scheduled report: :type',
        'body' => 'The :type report (:format) from your schedule is ready and attached to this email. The file is also available on the Reports page for :days days.',
    ],
    'report_ready' => [
        'title' => 'Report ready to download: :type',
        'body' => 'The :type report (:format) you requested is ready. The file is available on the Reports page for :days days.',
    ],
];
