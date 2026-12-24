<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('contexts.pdf.title') }}</title>
    <style>
        @page { margin: 18mm 12mm 16mm 12mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #171717; }
        .org { font-size: 9pt; color: #525252; margin: 0; }
        h1 { font-size: 14pt; margin: 2px 0 8px; }
        h2 { font-size: 10pt; margin: 14px 0 6px; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        .meta { width: auto; margin-bottom: 6px; }
        .meta td { padding: 1px 12px 1px 0; vertical-align: top; }
        .meta td:first-child { color: #525252; }
        .data th, .data td { border: 0.5pt solid #d4d4d4; padding: 3px 4px; vertical-align: top; text-align: left; }
        .data thead th { background: #f2f2f2; font-weight: bold; }
        .data tr { page-break-inside: avoid; }
        .text { white-space: pre-line; }
        .no { width: 4%; }
        .draft { border: 1pt solid #b45309; color: #b45309; font-size: 10pt; font-weight: bold; padding: 4px 8px; margin: 0 0 8px; }
        .note { color: #525252; margin: 4px 0 0; }
    </style>
</head>
<body>
    <p class="org">{{ $organization }}</p>
    <h1>{{ __('contexts.pdf.title') }}</h1>
    @unless ($isApproved)
        <p class="draft">{{ __('contexts.pdf.draft', ['status' => $context->status->label()]) }}</p>
    @endunless
    <table class="meta">
        <tr><td>{{ __('contexts.fields.unit') }}</td><td>{{ $context->orgUnit->code }} · {{ $context->orgUnit->name }}</td></tr>
        <tr><td>{{ __('contexts.fields.period') }}</td><td>{{ $context->period->name }}</td></tr>
        <tr><td>{{ __('contexts.fields.owner') }}</td><td>{{ $context->owner->name }}</td></tr>
        <tr><td>{{ __('contexts.fields.officer') }}</td><td>{{ $context->creator->name }}</td></tr>
        <tr><td>{{ __('contexts.fields.status') }}</td><td>{{ $context->status->label() }}</td></tr>
        <tr><td>{{ __('contexts.pdf.matrix') }}</td><td>{{ $matrix ?? '-' }}</td></tr>
        <tr><td>{{ __('contexts.pdf.printed_at') }}</td><td>{{ now()->timezone($timezone)->format('d/m/Y H:i') }}</td></tr>
    </table>

    <h2>{{ __('contexts.sections.objectives') }}</h2>
    <table class="data">
        <thead><tr>
            <th class="no">{{ __('contexts.fields.number') }}</th>
            <th>{{ __('contexts.fields.objective') }}</th>
            <th style="width: 22%">{{ __('contexts.fields.target_unit') }}</th>
            <th style="width: 14%">{{ __('contexts.fields.source') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($context->objectives as $row)
                <tr><td>{{ $loop->iteration }}</td><td class="text">{{ $row->description }}</td><td>{{ $row->targetLabel() }}</td><td>{{ $row->source->label() }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>{{ __('contexts.sections.stakeholders') }}</h2>
    <table class="data">
        <thead><tr>
            <th class="no">{{ __('contexts.fields.number') }}</th>
            <th style="width: 30%">{{ __('contexts.fields.stakeholder') }}</th>
            <th style="width: 14%">{{ __('contexts.fields.stakeholder_type') }}</th>
            <th>{{ __('contexts.fields.relationship') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($context->stakeholders as $row)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $row->name }}</td><td>{{ $row->type->label() }}</td><td class="text">{{ $row->relationship }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>{{ __('contexts.sections.regulations') }}</h2>
    <table class="data">
        <thead><tr>
            <th class="no">{{ __('contexts.fields.number') }}</th>
            <th style="width: 40%">{{ __('contexts.fields.regulation') }}</th>
            <th>{{ __('contexts.fields.provision') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($context->regulations as $row)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $row->name }}</td><td class="text">{{ $row->provision }}</td></tr>
            @endforeach
        </tbody>
    </table>

    @if ($approvals->isNotEmpty())
        <h2>{{ __('workflow.history.title') }}</h2>
        <table class="data">
            <thead><tr>
                <th>{{ __('contexts.pdf.decision') }}</th>
                <th>{{ __('contexts.pdf.account') }}</th>
                <th>{{ __('contexts.pdf.role') }}</th>
                <th>{{ __('contexts.pdf.time') }}</th>
                <th>{{ __('workflow.comment') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($approvals as $approval)
                    <tr>
                        <td>{{ $approval->action->label() }}</td>
                        <td>{{ $approval->user->name }} ({{ $approval->user->username }})</td>
                        <td>{{ $approval->user->roles->map(fn ($role) => \App\Domain\Users\Enums\Role::tryFrom($role->name)?->label() ?? $role->name)->implode(', ') }}</td>
                        <td>{{ $approval->created_at->timezone($timezone)->format('d/m/Y H:i') }}</td>
                        <td class="text">{{ $approval->comment }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($isApproved)
            <p class="note">{{ __('contexts.pdf.electronic') }}</p>
        @endif
    @endif
</body>
</html>
