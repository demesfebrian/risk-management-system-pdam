<?php

declare(strict_types=1);

return [
    'title' => 'Risk Assessment',
    'title_for' => 'Assessment :period',
    'not_set' => 'Not set.',
    'empty_controls' => 'No controls recorded yet.',
    'confirm_delete' => 'Delete the :period assessment? Only Draft assessments can be deleted.',

    'status' => [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'returned' => 'Returned',
        'reviewed' => 'Reviewed',
        'rejected' => 'Rejected',
        'approved' => 'Approved',
    ],

    'types' => [
        'inherent' => 'Inherent',
        'residual' => 'Residual',
        'target' => 'Target',
    ],

    'control_types' => [
        'preventive' => 'Preventive',
        'detective' => 'Detective',
        'corrective' => 'Corrective',
    ],

    'design' => [
        'A' => 'A - Exists',
        'T' => 'T - Missing',
        'unset' => 'Design not filled in',
    ],

    'effectiveness' => [
        'effective' => 'Effective',
        'partially_effective' => 'Partially Effective',
        'ineffective' => 'Ineffective',
    ],

    'sections' => [
        'inherent' => 'Inherent risk',
        'controls' => 'Existing controls',
        'residual' => 'Residual risk',
        'target' => 'Target risk',
        'heat_map' => 'Position on the matrix',
    ],

    'fields' => [
        'period' => 'Assessment period',
        'likelihood' => 'Likelihood',
        'impact' => 'Impact',
        'justification' => 'Justification',
        'residual_increase_reason' => 'Reason residual is higher than inherent',
        'control_name' => 'Control name',
        'control_type' => 'Control type',
        'control_design' => 'Design',
        'effectiveness' => 'Effectiveness',
        'control_description' => 'Control notes (optional)',
        'with_target' => 'Set a risk target after mitigation',
        'matrix' => 'Matrix',
        'appetite' => 'Category risk appetite',
    ],

    'help' => [
        'design_unset' => 'Choose A when the control exists and runs, T when it does not. Design T locks effectiveness to Ineffective.',
        'period' => 'Only open periods that do not yet have an assessment for this risk.',
        'inherent' => 'Risk level before taking existing controls into account.',
        'controls' => 'Controls already in place and how effective they are; the basis of the residual assessment.',
        'residual' => 'Risk level after taking the effectiveness of existing controls into account.',
        'target' => 'Risk level to reach once the mitigation plan is carried out.',
        'residual_increase' => 'A residual score higher than the inherent score can only be saved with a written reason.',
    ],

    'warnings' => [
        'exceeds_appetite' => 'The residual score exceeds the category risk appetite (:appetite). This risk must have a mitigation plan or a risk acceptance approved by the Board of Directors.',
    ],

    'actions' => [
        'create' => 'Assess risk',
        'edit' => 'Edit assessment',
        'add_control' => 'Add control',
    ],

    'history' => [
        'title' => 'Assessment history',
        'empty' => 'This risk has not been assessed yet.',
        'exceeds' => 'Exceeds appetite',
    ],

    'markers' => [
        'inherent' => 'I',
        'residual' => 'R',
        'target' => 'T',
        'legend' => 'I = inherent, R = residual, T = target.',
    ],

    'errors' => [
        'design_missing_effective' => 'A control with design T (missing) can only be Ineffective.',
        'mitigation_required' => 'This risk cannot be accepted (category or public health), so it must have a treatment plan whatever its score (BR-03).',
        'mitigation_approval_required' => 'This risk cannot be accepted, so its treatment plan must be approved before this assessment is approved (BR-03).',
        'residual_increase' => 'Give a reason because the residual score is higher than the inherent score.',
        'already_assessed' => 'This risk has already been assessed in that period.',
        'period_closed' => 'Period :name is closed.',
        'no_matrix' => 'There is no active risk matrix yet. Ask the Risk Admin to activate one first.',
        'treatment_required' => 'The residual score exceeds the risk appetite. Submit a treatment plan, or get the Board of Directors to approve a risk acceptance, before submitting this assessment (BR-03).',
        'treatment_approval_required' => 'The residual score exceeds the risk appetite. Approve its treatment plan first, or make sure a risk acceptance has been approved by the Board of Directors, before approving this assessment (BR-03).',
        'no_open_period' => 'There is no open period left to assess for this risk. Ask the Risk Admin to open or create an assessment period.',
    ],

    'flash' => [
        'saved' => 'Assessment saved as Draft.',
        'deleted' => 'The :period assessment was deleted.',
    ],

    'library' => ['pick' => 'Add from the control library', 'choose' => 'Select a control template'],
];
