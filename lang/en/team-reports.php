<?php

declare(strict_types=1);

return [
    'title' => 'Risk Team Reports',
    'subtitle' => 'Monthly, quarterly, and annual risk management reports for the Director. The content does not change once published.',
    'empty' => 'No Risk Management Team reports yet.',

    'types' => [
        'monthly' => 'Monthly Risk Management Report',
        'quarterly' => 'Risk Management Report',
        'annual' => 'Annual Risk Management Report',
    ],

    'status' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],

    'fields' => [
        'report' => 'Report',
        'type' => 'Report type',
        'period' => 'Period',
        'due' => 'Due date',
        'published' => 'Published',
        'scans' => 'Signed scans',
        'status' => 'Status',
        'decisions' => 'Decisions requested',
        'program_achievements' => 'Risk management program achievements',
        'maturity_result' => 'Maturity assessment result',
        'recommendation_followup' => 'Follow-up on recommendations',
        'appetite_proposal' => 'Proposed risk appetite for next year',
    ],

    'form' => [
        'new' => 'Create report',
        'new_help' => 'The last month of each quarter is not offered as a monthly report because the quarterly report covers it.',
        'no_periods' => 'Every period already has a report.',
        'choose_period' => 'Choose a period',
        'narrative' => 'Risk Management Team input',
        'narrative_help' => 'Required before publishing. Write "None" when no decision is requested.',
        'per_risk' => 'Decisions per top risk',
        'per_risk_help' => 'Optional. Shown in the last column of the top ten risks table.',
    ],

    'actions' => [
        'create' => 'Create report',
        'save' => 'Save input',
        'publish' => 'Publish',
        'pdf' => 'Download PDF',
        'xlsx' => 'Download Excel',
    ],

    'confirm' => [
        'publish' => 'Publish this report? Its content is frozen and can no longer be changed or deleted. Make sure your latest input is saved.',
        'delete' => 'Delete this draft report?',
    ],

    'flash' => [
        'created' => 'Draft report created.',
        'saved' => 'Report input saved.',
        'published' => 'Report published. Print the PDF, have it signed, then upload the scan.',
        'deleted' => 'Draft report deleted.',
    ],

    'errors' => [
        'exists' => 'A report for this period already exists.',
        'incomplete' => 'The report cannot be published yet. Complete: :fields.',
        'cannot_publish' => 'The report is already published or its period has not ended.',
    ],

    'scan' => [
        'title' => 'Signed scan',
        'help' => 'Upload the signed report. The upload does not change the report content. PDF, JPG, or PNG; at most 10 MB.',
    ],

    'late' => 'Late',
    'due_on' => 'Due :date',
    'not_ended' => 'The period has not ended. You can prepare the report now and publish it once the period ends.',
    'published_note' => 'The content of this report was frozen when it was published. Later data changes are not included.',
    'attachments' => 'Appendices',
    'attachments_help' => 'The full appendices are in the PDF and Excel files.',
    'rows' => ':count rows',
    'draft_banner' => 'DRAFT: not published. Figures may still change.',
    'not_filled' => 'Not filled in yet',
    'not_assessed' => 'Not assessed in this period',
    'new_risk' => 'New risk',
    'company_map' => 'Company risk map',
    'full_list' => ':title (full list)',

    'meta' => [
        'active' => 'Active risks',
        'above' => 'Above appetite',
        'late' => 'Late units',
        'basis' => 'Assessment basis',
        'data' => 'Data status',
        'data_value' => 'Approved data only; treatment and KRI status as of :date',
        'published' => 'Published',
    ],

    'sections' => [
        'summary' => 'Summary',
        'top_risks' => 'Top ten risks',
        'above_appetite' => 'Risks above appetite and their treatment status',
        'kris' => 'Yellow and red KRIs',
        'mitigations' => 'At Risk and Overdue treatments',
        'incidents' => 'Incidents and losses',
        'changes' => 'New risks and level changes',
        'acceptances' => 'Approved risk acceptances',
        'closed' => 'Closed risks',
        'approvals' => 'Approval list',
    ],

    'summary' => [
        'mitigation' => 'Treatments On Track / At Risk / Overdue',
        'completed' => ':count action plan completed in this period.|:count action plans completed in this period.',
        'kri' => 'KRIs yellow / red',
        'kri_basis' => 'Based on the latest value of each KRI.',
        'incidents' => 'Incidents and net loss',
        'incidents_basis' => 'Verified incidents by date of occurrence.',
        'movements' => 'Risks new / accepted / closed',
        'movements_basis' => 'By approval or closing date in this period.',
    ],

    'columns' => [
        'part' => 'Part',
        'explanation' => 'Short explanation',
        'previous_quarterly' => 'Score last quarter',
        'previous_annual' => 'Score last year',
        'current' => 'Current score',
        'mitigation' => 'Treatment and status',
        'action' => 'Action',
        'change' => 'Change',
        'decided_by' => 'Decided by',
        'data_type' => 'Data type',
        'account' => 'Account',
        'role' => 'Role',
        'decision' => 'Decision',
        'time' => 'Time',
    ],

    'notes' => [
        'unapproved' => 'Not approved and therefore not counted: :list.',
        'other_matrix' => ':count risk was assessed with another matrix and is not ranked; the ranking uses :name.|:count risks were assessed with another matrix and are not ranked; the ranking uses :name.',
        'acceptances' => 'Acceptances of High and Very High risks are reported to the Supervisory Board through this report.',
        'approvals' => 'Copied from the approval history in the application. Opinions of the head of the Risk Management Team are included and are not approvals.',
        'more' => ':count more row is in the appendix.|:count more rows are in the appendix.',
    ],
];
