<?php

declare(strict_types=1);

return [
    'title' => 'Treatment Plans',
    'subtitle' => 'Risk treatment action plans and their progress.',
    'form_subtitle' => 'A new plan is saved as Draft and can be edited until it is submitted to the Risk Owner.',
    'empty' => 'No treatment plans match.',
    'empty_for_risk' => 'This risk has no treatment plan yet.',
    'confirm_delete' => 'Delete this treatment plan? Only plans that were never submitted can be deleted.',

    'responses' => [
        'avoid' => 'Avoid',
        'reduce' => 'Reduce',
        'transfer' => 'Transfer',
        'accept' => 'Accept',
    ],

    'status' => [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'returned' => 'Returned',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'progress_status' => [
        'on_track' => 'On Track',
        'at_risk' => 'At Risk',
        'overdue' => 'Overdue',
        'completed' => 'Completed',
    ],

    'fields' => [
        'risk' => 'Risk',
        'response' => 'Risk response',
        'action_plan' => 'Action plan',
        'pic' => 'PIC',
        'start_date' => 'Start date',
        'due_date' => 'Due date',
        'budget' => 'Budget (IDR)',
        'expected_output' => 'Output',
        'progress' => 'Progress',
        'progress_status' => 'Monitoring status',
        'status' => 'Approval status',
        'completed_at' => 'Completion date',
        'created_by' => 'Created by',
        'note' => 'Progress note',
        'evidence' => 'Supporting evidence',
        'requested_due_date' => 'New due date',
        'previous_due_date' => 'Previous due date',
        'reason' => 'Extension reason',
        'acceptance_justification' => 'Risk acceptance justification',
    ],

    'help' => [
        'pic' => 'An active user in the risk unit, its parent units, or its sub-units.',
        'no_pic' => 'There is no active user in this unit yet. Ask the Super Admin to create the PIC account first.',
        'budget' => 'Optional. Enter the number without thousand separators.',
        'progress' => 'Completion percentage of the action plan, 0 to 100.',
        'evidence' => 'Attach at least one piece of evidence before submitting. PDF, DOCX, XLSX, JPG, or PNG; up to 10 MB per file.',
        'verified_progress' => 'The progress shown is the latest update verified by the Risk Owner.',
        'extension' => 'The new due date must be later than the current one and takes effect once approved by the Risk Owner.',
        'acceptance_owner' => 'The residual score in the latest assessment is within the risk appetite, so the Risk Owner approval is enough.',
        'acceptance_direksi' => 'The residual score in the latest assessment exceeds the risk appetite. The acceptance must be approved by the Risk Owner, then by the Board of Directors.',
    ],

    'filters' => [
        'search' => 'Search risk code or action plan',
        'all_units' => 'All units',
        'all_status' => 'All approval statuses',
        'all_progress' => 'All monitoring statuses',
    ],

    'actions' => [
        'create' => 'Add treatment plan',
        'edit' => 'Edit treatment plan',
        'save_draft' => 'Save draft',
        'add_progress' => 'Create progress update',
        'request_extension' => 'Request extension',
        'open' => 'Open',
    ],

    'acceptance' => [
        'title' => 'Risk acceptance',
        'route' => 'Approval route',
        'route_owner' => 'Risk Owner',
        'route_direksi' => 'Risk Owner, then the Board of Directors',
    ],

    'progress' => [
        'title' => 'Progress updates',
        'title_for' => 'Progress update :progress%',
        'empty' => 'No progress updates yet.',
        'new' => 'New progress update',
        'created' => 'Progress update saved as Draft. Attach evidence, then submit it to the Risk Owner.',
        'saved' => 'Progress update saved.',
        'deleted' => 'Progress update deleted.',
        'confirm_delete' => 'Delete this progress update?',
    ],

    'extensions' => [
        'title' => 'Due date extensions',
        'title_for' => 'Due date extension to :date',
        'empty' => 'No extension requests yet.',
        'new' => 'New extension request',
        'created' => 'Extension request saved as Draft. Submit it to the Risk Owner for processing.',
        'saved' => 'Extension request saved.',
        'deleted' => 'Extension request deleted.',
        'confirm_delete' => 'Delete this extension request?',
    ],

    'errors' => [
        'pending_children' => 'Finish the progress update or extension request still in progress before opening a revision.',
        'treatment_not_active' => 'The action plan is not approved yet or is already completed.',
        'evidence_required' => 'Attach at least one piece of supporting evidence before submitting the progress update.',
        'extension_not_later' => 'The new due date must be later than the current due date (:date).',
        'start_before_due' => 'The due date cannot be before the start date.',
        'pending_progress' => 'A progress update is still being processed.',
        'pending_extension' => 'An extension request is still being processed.',
    ],

    'flash' => [
        'created' => 'Treatment plan saved as Draft.',
        'updated' => 'Treatment plan saved.',
        'deleted' => 'Treatment plan deleted.',
    ],
];
