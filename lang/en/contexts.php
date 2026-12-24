<?php

declare(strict_types=1);

return [
    'title' => 'Risk Context',
    'subtitle' => 'Objectives, stakeholders, and regulations of each unit before risks are identified (Form D.1).',
    'form_subtitle' => 'Saved as a Draft until submitted to the Risk Owner.',
    'copied_from' => 'Content copied from the :period context. Review and adjust it before saving it as a new Draft.',
    'empty' => 'No risk contexts yet.',
    'confirm_delete' => 'Delete context :name?',

    'sections' => [
        'identity' => 'Identity',
        'objectives' => 'Unit objectives',
        'stakeholders' => 'Stakeholders',
        'regulations' => 'Regulations and SOPs',
    ],

    'fields' => [
        'number' => 'No',
        'unit' => 'Work unit',
        'period' => 'Period',
        'owner' => 'Risk Owner',
        'officer' => 'Risk Officer',
        'status' => 'Status',
        'updated_at' => 'Updated',
        'objectives' => 'Objectives',
        'stakeholders' => 'Stakeholders',
        'regulations' => 'Regulations and SOPs',
        'objective' => 'Objective',
        'target' => 'Target',
        'measure_unit' => 'Unit of measure',
        'target_unit' => 'Target and unit of measure',
        'source' => 'Source',
        'stakeholder' => 'Name',
        'stakeholder_type' => 'Internal or external',
        'relationship' => 'Relationship with the unit',
        'regulation' => 'Name or number',
        'provision' => 'Provisions relevant to the unit',
    ],

    'help' => [
        'period' => 'Open periods. A unit has only one context per period.',
        'no_period' => 'There is no open period. Ask the Risk Admin to open one in Master Data.',
        'owner' => 'Risk Owner of this unit or its parent; approves this context.',
        'no_owner' => 'This unit has no active Risk Owner. Ask the Super Admin to assign one.',
        'objectives' => 'Derive them from the business plan (Renbis) and annual budget plan (RKAP). They become the choices on the risk form.',
        'stakeholders' => 'Parties that affect or are affected by the work of the unit.',
        'regulations' => 'Regulations and SOPs that apply to the unit.',
    ],

    'sources' => [
        'renbis' => 'Renbis',
        'rkap' => 'RKAP',
        'other' => 'Other',
    ],

    'stakeholder_types' => [
        'internal' => 'Internal',
        'external' => 'External',
    ],

    'filters' => [
        'search' => 'Search units',
        'all_units' => 'All units',
        'all_periods' => 'All periods',
        'all_status' => 'All statuses',
    ],

    'actions' => [
        'create' => 'Create context',
        'edit' => 'Edit context',
        'copy' => 'Copy to another period',
        'print' => 'Download PDF',
        'save_draft' => 'Save Draft',
        'add_objective' => 'Add objective',
        'add_stakeholder' => 'Add stakeholder',
        'add_regulation' => 'Add regulation or SOP',
    ],

    'status' => [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'returned' => 'Returned',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'flash' => [
        'saved' => 'Risk context saved.',
        'deleted' => 'Context :name deleted.',
    ],

    'errors' => [
        'exists' => 'This unit already has a context for that period.',
        'period_closed' => 'The period is closed, so the context cannot be changed.',
        'objective_in_use' => 'The removed objective is still used by risks :codes. Change the objective link on those risks first.',
    ],

    'pdf' => [
        'title' => 'Context Establishment (Form D.1)',
        'draft' => 'DRAFT - not approved yet (status: :status)',
        'matrix' => 'Matrix active when printed',
        'printed_at' => 'Printed at',
        'decision' => 'Decision',
        'account' => 'Account',
        'role' => 'Role',
        'time' => 'Time',
        'electronic' => 'Approved electronically through the application.',
    ],
];
