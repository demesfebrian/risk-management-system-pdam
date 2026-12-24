<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Support\KriNumber;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Data\TeamReportFacts;
use App\Domain\Reports\Enums\ColumnType;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Reports\Support\LevelComparison;
use App\Domain\Reports\Support\TeamReportWindow;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

// FR-RP-08: laporan manajemen risiko Tim MR menurut Buku Pedoman 10.2 dan Formulir D.9.
class BuildTeamReportAction
{
    // Laporan bulanan paling banyak dua halaman; baris selebihnya dipindahkan ke lampiran.
    private const array MONTHLY_ROWS = ['kris' => 4, 'mitigations' => 5, 'incidents' => 3, 'changes' => 4];

    private const int MONTHLY_TEXT = 80;

    private const string RED = '#DC2626';

    private const string YELLOW = '#FACC15';

    public function __construct(
        private readonly CollectTeamReportFactsAction $collectFacts,
        private readonly BuildRiskMonitoringReportAction $buildMonitoring,
        private readonly BuildApprovalListAction $buildApprovals,
    ) {
    }

    public function execute(TeamReport $report, User $actor): ReportDocument
    {
        $window = new TeamReportWindow($report);
        $facts = $this->collectFacts->execute($report);
        $sections = $report->type === PeriodType::Monthly
            ? $this->monthly($report, $facts)
            : $this->quarterly($report, $facts, $window, $actor);
        $sections[] = $this->buildApprovals->execute($window);

        return new ReportDocument(
            type: null,
            title: $report->title(),
            meta: $this->meta($report, $facts, $window),
            sections: $sections,
            signatures: [__('reports.signatures.prepared_team'), __('reports.signatures.received_director')],
            banner: $report->isPublished() ? null : __('team-reports.draft_banner'),
            flowing: true,
        );
    }

    /**
     * Sepuluh risiko teratas untuk formulir isian "keputusan yang diminta" per risiko.
     *
     * @return Collection<int, RiskAssessment>
     */
    public function topRisks(TeamReportFacts $facts): Collection
    {
        return $facts->comparable->take(BuildDashboardAction::TOP_RISKS);
    }

    /**
     * @return list<ReportSection>
     */
    private function monthly(TeamReport $report, TeamReportFacts $facts): array
    {
        $full = [
            'kris' => $this->kris($facts),
            'mitigations' => $this->lateMitigations($facts),
            'incidents' => $this->incidents($facts),
            'changes' => $this->changes($facts),
        ];
        $main = [$this->summary($report, $facts)];
        $attachments = [];

        foreach ($full as $key => $section) {
            [$short, $rest] = $this->capped($section, self::MONTHLY_ROWS[$key]);
            $main[] = $short;
            if ($rest !== null) {
                $attachments[] = $rest;
            }
        }

        return [...$main, $this->decisions($report), ...$attachments];
    }

    /**
     * @return list<ReportSection>
     */
    private function quarterly(TeamReport $report, TeamReportFacts $facts, TeamReportWindow $window, User $actor): array
    {
        $annual = $report->type === PeriodType::Annual;
        $sections = [
            $this->summary($report, $facts),
            $this->topTen($report, $facts),
            $this->decisions($report),
            $this->aboveAppetite($facts),
            $this->kris($facts),
            $this->lateMitigations($facts),
            $this->incidents($facts),
            $this->changes($facts),
            $this->acceptances($facts),
            $this->closed($facts),
        ];

        foreach ($annual ? TeamReport::ANNUAL_FIELDS : [] as $field) {
            $sections[] = new ReportSection(__('team-reports.fields.'.$field), [], [], text: $report->getAttribute($field));
        }

        foreach ($this->byMatrix($facts->current) as [$matrix, $group]) {
            array_push($sections, ...BuildRiskMapReportAction::maps($matrix, $group, [ScoreType::Inherent, ScoreType::Residual, ScoreType::Target], __('team-reports.company_map').': '));
        }

        // Pedoman 10.2: laporan triwulan II dan IV memuat Formulir D.5, sehingga tidak perlu laporan semester tersendiri.
        if ($annual || $report->start_date->quarter % 2 === 0) {
            $from = $annual ? $window->start : $window->start->subMonthsNoOverflow(3);
            $monitoring = $this->buildMonitoring->execute($actor, new ReportFilters(from: $from, to: $window->end));
            // Laporan ini punya daftar persetujuan sendiri untuk seluruh periodenya.
            foreach (array_filter($monitoring->sections, fn (ReportSection $section): bool => ! $section->attachment) as $section) {
                $sections[] = $this->asAttachment($section, __('reports.types.risk_monitoring.label'));
            }
        }

        $units = $facts->current->groupBy(fn (RiskAssessment $assessment): string => $assessment->risk->orgUnit->name)->sortKeys();
        foreach ($units as $unit => $assessments) {
            foreach ($this->byMatrix($assessments) as [$matrix, $group]) {
                array_push($sections, ...BuildRiskMapReportAction::maps($matrix, $group, [ScoreType::Residual, ScoreType::Target], $unit.': ', attachment: true));
            }
        }

        return $sections;
    }

    // Formulir D.9b.
    private function summary(TeamReport $report, TeamReportFacts $facts): ReportSection
    {
        $status = fn (TreatmentProgressStatus $status): int => $facts->mitigationCount($status);
        $counts = fn (int ...$numbers): string => implode(' / ', $numbers);

        return new ReportSection(
            title: __('team-reports.sections.summary'),
            columns: [
                new ReportColumn(__('team-reports.columns.part'), width: 40),
                new ReportColumn(__('reports.columns.count'), width: 26),
                new ReportColumn(__('team-reports.columns.explanation'), width: 70),
            ],
            rows: [
                [
                    __('team-reports.summary.mitigation'),
                    $counts($status(TreatmentProgressStatus::OnTrack), $status(TreatmentProgressStatus::AtRisk), $status(TreatmentProgressStatus::Overdue)),
                    trans_choice('team-reports.summary.completed', $facts->completedMitigations, ['count' => $facts->completedMitigations]),
                ],
                [
                    __('team-reports.summary.kri'),
                    $counts($facts->breachCount(KriStatus::Yellow), $facts->breachCount(KriStatus::Red)),
                    __('team-reports.summary.kri_basis'),
                ],
                [
                    __('team-reports.summary.incidents'),
                    $facts->incidents->count().' / '.Rupiah::format($facts->netLoss),
                    __('team-reports.summary.incidents_basis'),
                ],
                [
                    __('team-reports.summary.movements'),
                    $counts($facts->newRisks->count(), $facts->acceptances->count(), $facts->closedRisks->count()),
                    __('team-reports.summary.movements_basis'),
                ],
                [
                    __('team-reports.fields.decisions'),
                    null,
                    filled($report->decisions) ? Str::limit(Str::squish((string) $report->decisions), 160) : __('team-reports.not_filled'),
                ],
            ],
            note: $this->unapprovedNote($facts),
        );
    }

    // Formulir D.9a.
    private function topTen(TeamReport $report, TeamReportFacts $facts): ReportSection
    {
        $plans = $facts->mitigations->groupBy(fn (array $row): int => $row['treatment']->risk_id);
        $otherMatrix = $facts->current->count() - $facts->comparable->count();

        return new ReportSection(
            title: __('team-reports.sections.top_risks'),
            columns: [
                new ReportColumn(__('reports.columns.number'), ColumnType::Integer, 6),
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('reports.columns.risk'), width: 40),
                new ReportColumn(__('risks.fields.unit'), width: 22),
                new ReportColumn(__('team-reports.columns.previous_'.$report->type->value), width: 22),
                new ReportColumn(__('team-reports.columns.current'), width: 22),
                new ReportColumn(__('reports.columns.movement'), width: 16),
                new ReportColumn(__('team-reports.columns.mitigation'), width: 40),
                new ReportColumn(__('team-reports.fields.decisions'), width: 36),
            ],
            rows: $this->topRisks($facts)->values()->map(fn (RiskAssessment $assessment, int $index): array => [
                $index + 1,
                $assessment->risk->code,
                $assessment->risk->title,
                $assessment->risk->orgUnit->name,
                LevelComparison::level($facts->previous[$assessment->risk_id]) ?? __('reports.monitoring.no_previous'),
                LevelComparison::level($assessment),
                $this->direction($facts, $assessment),
                $this->planText($plans->get($assessment->risk_id)),
                $report->risk_decisions[$assessment->risk_id] ?? null,
            ])->all(),
            note: $otherMatrix > 0 ? trans_choice('team-reports.notes.other_matrix', $otherMatrix, ['count' => $otherMatrix, 'name' => $facts->matrix->name ?? '-']) : null,
        );
    }

    private function decisions(TeamReport $report): ReportSection
    {
        return new ReportSection(
            title: __('team-reports.fields.decisions'),
            columns: [],
            rows: [],
            text: filled($report->decisions) ? $report->decisions : __('team-reports.not_filled'),
        );
    }

    private function aboveAppetite(TeamReportFacts $facts): ReportSection
    {
        $plans = $facts->mitigations->groupBy(fn (array $row): int => $row['treatment']->risk_id);

        return new ReportSection(
            title: __('team-reports.sections.above_appetite'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('reports.columns.risk'), width: 44),
                new ReportColumn(__('risks.fields.unit'), width: 24),
                new ReportColumn(__('team-reports.columns.current'), width: 22),
                new ReportColumn(__('reports.columns.appetite'), ColumnType::Integer, 12),
                new ReportColumn(__('team-reports.columns.mitigation'), width: 50),
            ],
            rows: $facts->aboveAppetite->values()->map(fn (RiskAssessment $assessment): array => [
                $assessment->risk->code,
                $assessment->risk->title,
                $assessment->risk->orgUnit->name,
                LevelComparison::level($assessment),
                $assessment->appetite(),
                $this->planText($plans->get($assessment->risk_id)),
            ])->all(),
        );
    }

    private function kris(TeamReportFacts $facts): ReportSection
    {
        $plans = $facts->mitigations->groupBy(fn (array $row): int => $row['treatment']->risk_id);

        return new ReportSection(
            title: __('team-reports.sections.kris'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('reports.columns.kri'), width: 40),
                new ReportColumn(__('risks.fields.unit'), width: 24),
                new ReportColumn(__('reports.columns.value'), width: 16),
                new ReportColumn(__('reports.columns.period'), width: 16),
                new ReportColumn(__('reports.columns.status'), width: 12),
                new ReportColumn(__('team-reports.columns.action'), width: 50),
            ],
            rows: $facts->breaches->map(fn (KriValue $value): array => [
                $value->riskKri->risk->code,
                $value->riskKri->kri->name,
                $value->riskKri->risk->orgUnit->name,
                trim(KriNumber::format($value->value).' '.$value->riskKri->kri->unit),
                $value->periodLabel(),
                new ReportCell($value->status->label(), $value->status === KriStatus::Red ? self::RED : self::YELLOW),
                filled($value->note) ? $value->note : $this->planText($plans->get($value->riskKri->risk_id)),
            ])->values()->all(),
        );
    }

    private function lateMitigations(TeamReportFacts $facts): ReportSection
    {
        $rank = [TreatmentProgressStatus::Overdue->value => 0, TreatmentProgressStatus::AtRisk->value => 1];

        return new ReportSection(
            title: __('team-reports.sections.mitigations'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('treatments.fields.action_plan'), width: 50),
                new ReportColumn(__('risks.fields.unit'), width: 24),
                new ReportColumn(__('treatments.fields.pic'), width: 22),
                new ReportColumn(__('treatments.fields.due_date'), ColumnType::Date, 13),
                new ReportColumn(__('reports.columns.progress'), ColumnType::Integer, 12),
                new ReportColumn(__('reports.columns.status'), width: 14),
            ],
            rows: $facts->mitigations
                ->filter(fn (array $row): bool => isset($rank[$row['status']->value]))
                ->sortBy(fn (array $row): int => $rank[$row['status']->value])
                ->map(fn (array $row): array => [
                    $row['treatment']->risk->code,
                    $row['treatment']->action_plan,
                    $row['treatment']->risk->orgUnit->name,
                    $row['treatment']->pic?->name,
                    $row['treatment']->due_date,
                    $row['treatment']->progress,
                    $row['status']->label(),
                ])->values()->all(),
        );
    }

    private function incidents(TeamReportFacts $facts): ReportSection
    {
        return new ReportSection(
            title: __('team-reports.sections.incidents'),
            columns: [
                new ReportColumn(__('incidents.fields.code'), width: 20),
                new ReportColumn(__('incidents.fields.title'), width: 50),
                new ReportColumn(__('incidents.fields.unit'), width: 24),
                new ReportColumn(__('incidents.fields.occurred_at'), ColumnType::Date, 13),
                new ReportColumn(__('reports.columns.status'), width: 14),
                new ReportColumn(__('incidents.fields.net_loss'), ColumnType::Money, 20),
            ],
            rows: $facts->incidents->map(fn (Incident $incident): array => [
                $incident->code,
                $incident->title,
                $incident->orgUnit->name,
                $incident->occurred_at,
                $incident->status->label(),
                $incident->net_loss,
            ])->values()->all(),
            footer: $facts->incidents->isNotEmpty() ? [__('reports.columns.total'), null, null, null, null, $facts->netLoss] : null,
        );
    }

    // Risiko baru dan risiko yang levelnya berubah pada periode laporan.
    private function changes(TeamReportFacts $facts): ReportSection
    {
        $row = fn (Risk $risk, ?RiskAssessment $previous, ?RiskAssessment $current, ?string $change): array => [
            $risk->code,
            $risk->title,
            $risk->orgUnit->name,
            LevelComparison::level($previous) ?? __('reports.monitoring.no_previous'),
            LevelComparison::level($current),
            $change,
        ];
        $rows = $facts->newRisks->map(fn (Risk $risk): array => $row($risk, null, $facts->current->get($risk->id), __('team-reports.new_risk')))->values()->all();
        $newIds = $facts->newRisks->pluck('id')->all();

        foreach ($facts->current as $riskId => $assessment) {
            $previous = $facts->previous[$riskId];
            if (in_array($riskId, $newIds, true) || ! in_array($riskId, $facts->assessedNow, true) || ! $this->levelChanged($previous, $assessment)) {
                continue;
            }

            $rows[] = $row($assessment->risk, $previous, $assessment, LevelComparison::direction($previous, $assessment));
        }

        return new ReportSection(
            title: __('team-reports.sections.changes'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('reports.columns.risk'), width: 50),
                new ReportColumn(__('risks.fields.unit'), width: 24),
                new ReportColumn(__('reports.columns.previous_level'), width: 22),
                new ReportColumn(__('reports.columns.current_level'), width: 22),
                new ReportColumn(__('team-reports.columns.change'), width: 18),
            ],
            rows: $rows,
        );
    }

    // Pedoman 8.2.17: penerimaan risiko tingkat Tinggi dan Sangat Tinggi dilaporkan kepada Dewan Pengawas.
    private function acceptances(TeamReportFacts $facts): ReportSection
    {
        return new ReportSection(
            title: __('team-reports.sections.acceptances'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('reports.columns.risk'), width: 44),
                new ReportColumn(__('risks.fields.unit'), width: 24),
                new ReportColumn(__('treatments.fields.residual'), width: 34),
                new ReportColumn(__('treatments.fields.valid_until'), ColumnType::Date, 13),
                new ReportColumn(__('team-reports.columns.decided_by'), width: 16),
            ],
            rows: $facts->acceptances->map(fn (RiskTreatment $treatment): array => [
                $treatment->risk->code,
                $treatment->risk->title,
                $treatment->risk->orgUnit->name,
                $treatment->residualSummary(),
                $treatment->valid_until,
                $treatment->isApprovedByDireksi() ? __('users.roles.direksi') : __('users.roles.risk-owner'),
            ])->values()->all(),
            note: __('team-reports.notes.acceptances'),
        );
    }

    private function closed(TeamReportFacts $facts): ReportSection
    {
        return new ReportSection(
            title: __('team-reports.sections.closed'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('reports.columns.risk'), width: 60),
                new ReportColumn(__('risks.fields.unit'), width: 24),
            ],
            rows: $facts->closedRisks->map(fn (Risk $risk): array => [$risk->code, $risk->title, $risk->orgUnit->name])->values()->all(),
        );
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function meta(TeamReport $report, TeamReportFacts $facts, TeamReportWindow $window): array
    {
        $basis = $facts->current
            ->countBy(fn (RiskAssessment $assessment): string => $assessment->period->name)
            ->map(fn (int $count, string $period): string => $period.' ('.trans_choice('reports.map.total', $count, ['count' => $count]).')')
            ->implode('; ');
        $matrices = $facts->current->map(fn (RiskAssessment $assessment): string => $assessment->matrix->name)->unique()->values();
        $values = [
            'reports.fields.period' => $report->periodLabel().' ('.$window->start->format('d/m/Y').' - '.$window->end->format('d/m/Y').')',
            'team-reports.meta.active' => (string) $facts->activeRisks,
            'team-reports.meta.above' => (string) $facts->aboveAppetite->count(),
            'team-reports.meta.late' => $facts->lateUnits === [] ? '0' : count($facts->lateUnits).' ('.implode(', ', $facts->lateUnits).')',
            'team-reports.meta.basis' => $basis !== '' ? $basis : __('reports.monitoring.no_previous'),
            'reports.fields.matrix' => $matrices->isEmpty() ? '-' : $matrices->implode('; ').($matrices->count() > 1 ? '. '.__('reports.mixed_matrices') : ''),
            'team-reports.meta.data' => __('team-reports.meta.data_value', ['date' => $window->asOf->format('d/m/Y')]),
            'team-reports.meta.published' => $report->published_at !== null
                ? $report->published_at->copy()->timezone((string) config('app.display_timezone'))->format('d/m/Y H:i').' · '.($report->publisher->name ?? '-')
                : __('team-reports.status.draft'),
        ];

        return array_map(fn (string $label, string $value): array => ['label' => __($label), 'value' => $value], array_keys($values), $values);
    }

    private function unapprovedNote(TeamReportFacts $facts): ?string
    {
        if ($facts->unapproved === []) {
            return null;
        }

        $parts = [];
        foreach ($facts->unapproved as $type => $count) {
            $parts[] = Str::lower(__('audit.entities.'.$type)).' '.$count;
        }

        return __('team-reports.notes.unapproved', ['list' => implode(', ', $parts)]);
    }

    private function levelChanged(?RiskAssessment $previous, RiskAssessment $current): bool
    {
        return in_array(LevelComparison::directionKey($previous, $current), ['up', 'down'], true)
            && $previous?->score(ScoreType::Residual)?->level_name !== $current->score(ScoreType::Residual)?->level_name;
    }

    private function direction(TeamReportFacts $facts, RiskAssessment $assessment): ?string
    {
        return in_array($assessment->risk_id, $facts->assessedNow, true)
            ? LevelComparison::direction($facts->previous[$assessment->risk_id], $assessment)
            : __('team-reports.not_assessed');
    }

    /**
     * @param  ?Collection<int, array{treatment: RiskTreatment, status: TreatmentProgressStatus}>  $plans
     */
    private function planText(?Collection $plans): string
    {
        return $plans === null
            ? __('reports.monitoring.no_plan')
            : $plans->map(fn (array $row): string => Str::limit(Str::squish($row['treatment']->action_plan), 100).' ('.$row['status']->label().', '.$row['treatment']->progress.'%)')->implode("\n");
    }

    /**
     * @return array{0: ReportSection, 1: ?ReportSection} bagian ringkas dan, bila ada yang terpotong, daftar lengkapnya
     */
    private function capped(ReportSection $section, int $limit): array
    {
        $shorten = fn (array $row): array => array_map(fn (mixed $value): mixed => is_string($value) ? Str::limit(Str::squish($value), self::MONTHLY_TEXT) : $value, $row);
        $hidden = count($section->rows) - $limit;
        $short = new ReportSection(
            $section->title,
            $section->columns,
            array_map($shorten, array_slice($section->rows, 0, $limit)),
            $section->footer,
            $hidden > 0 ? trans_choice('team-reports.notes.more', $hidden, ['count' => $hidden]) : $section->note,
        );

        return [$short, $hidden > 0 ? $this->asAttachment($section, __('team-reports.full_list', ['title' => $section->title])) : null];
    }

    private function asAttachment(ReportSection $section, string $title): ReportSection
    {
        return new ReportSection($title, $section->columns, $section->rows, $section->footer, $section->note, attachment: true);
    }

    /**
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return list<array{0: RiskMatrix, 1: Collection<int, RiskAssessment>}>
     */
    private function byMatrix(Collection $assessments): array
    {
        return array_values($assessments
            ->sortBy(fn (RiskAssessment $assessment): string => $assessment->risk->code)
            ->groupBy('risk_matrix_id')
            ->map(fn (Collection $group): array => [$group->firstOrFail()->matrix, $group])
            ->all());
    }
}
