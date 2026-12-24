<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('treatments.pdf.title') }}</title>
    <style>
        @page { margin: 18mm 12mm 16mm 12mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #171717; }
        .org { font-size: 9pt; color: #525252; margin: 0; }
        h1 { font-size: 14pt; margin: 2px 0 8px; }
        h2 { font-size: 10pt; margin: 14px 0 6px; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        .data th, .data td { border: 0.5pt solid #d4d4d4; padding: 3px 4px; vertical-align: top; text-align: left; }
        .data thead th { background: #f2f2f2; font-weight: bold; }
        .data tr { page-break-inside: avoid; }
        .form th { width: 26%; background: #f2f2f2; font-weight: normal; }
        .text { white-space: pre-line; }
        .draft { border: 1pt solid #b45309; color: #b45309; font-size: 10pt; font-weight: bold; padding: 4px 8px; margin: 0 0 8px; }
        .note { color: #525252; margin: 4px 0 0; }
    </style>
</head>
<body>
    <p class="org">{{ $organization }}</p>
    <h1>{{ __('treatments.pdf.title') }}</h1>
    @unless ($isApproved)
        <p class="draft">{{ __('treatments.pdf.draft', ['status' => $treatment->status->label()]) }}</p>
    @endunless
    <table class="data form">
        <tr><th>{{ __('treatments.pdf.risk') }}</th><td>{{ $risk->code }} · {{ $risk->title }}</td></tr>
        <tr><th>{{ __('master-data.org_units.title') }}</th><td>{{ $risk->orgUnit->name }}</td></tr>
        <tr><th>{{ __('treatments.pdf.category') }}</th><td>{{ $risk->category->name }}</td></tr>
        <tr><th>{{ __('treatments.fields.residual') }}</th><td>{{ $residual ?? __('treatments.pdf.empty') }}</td></tr>
        <tr><th>{{ __('treatments.pdf.matrix') }}</th><td>{{ $matrix ?? '-' }}</td></tr>
        <tr><th>{{ __('treatments.pdf.data_status') }}</th><td>{{ $treatment->status->label() }}</td></tr>
        <tr><th>{{ __('treatments.pdf.reason') }}</th><td class="text">{{ $treatment->action_plan }}</td></tr>
        <tr><th>{{ __('treatments.fields.options_considered') }}</th><td class="text">{{ $treatment->options_considered ?? __('treatments.pdf.empty') }}</td></tr>
        <tr><th>{{ __('treatments.fields.ongoing_controls') }}</th><td class="text">{{ $treatment->ongoing_controls ?? __('treatments.pdf.empty') }}</td></tr>
        <tr><th>{{ __('treatments.fields.monitored_kris') }}</th><td class="text">{{ $treatment->monitored_kris ?? __('treatments.pdf.empty') }}</td></tr>
        <tr><th>{{ __('treatments.fields.valid_until') }}</th><td>{{ $treatment->valid_until?->format('d/m/Y') ?? __('treatments.pdf.empty') }}</td></tr>
        <tr><th>{{ __('treatments.pdf.statement') }}</th><td>{{ $risk->acceptanceAllowed() ? __('treatments.pdf.statement_ok') : __('treatments.pdf.statement_fail') }}</td></tr>
        <tr><th>{{ __('treatments.pdf.printed_at') }}</th><td>{{ now()->timezone($timezone)->format('d/m/Y H:i') }}</td></tr>
    </table>

    @if ($stages !== [])
        <h2>{{ __('treatments.pdf.stages') }}</h2>
        <table class="data">
            <thead><tr>
                <th style="width: 12%">{{ __('treatments.pdf.decision') }}</th>
                <th style="width: 22%">{{ __('treatments.pdf.account') }}</th>
                <th style="width: 18%">{{ __('treatments.pdf.role') }}</th>
                <th style="width: 13%">{{ __('treatments.pdf.time') }}</th>
                <th>{{ __('treatments.pdf.note') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($stages as $stage)
                    <tr>
                        <td>{{ $stage['decision'] }}</td>
                        <td>{{ $stage['account'] }}</td>
                        <td>{{ $stage['role'] }}</td>
                        <td>{{ $stage['at']->timezone($timezone)->format('d/m/Y H:i') }}</td>
                        <td class="text">{{ $stage['note'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($isApproved)
            <p class="note">{{ __('treatments.pdf.electronic') }}</p>
        @endif
    @endif
</body>
</html>
