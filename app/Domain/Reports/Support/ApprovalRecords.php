<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Models\Approval;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

// Catatan persetujuan pada cetakan (Buku Pedoman 1.7.4): nama akun, keputusan, dan waktu, sebagai pengganti kolom tanda tangan.
final class ApprovalRecords
{
    /** Relasi yang dibutuhkan untuk menuliskan kode risiko tiap jenis data. */
    private const array CODE_RELATIONS = [
        RiskContext::class => ['orgUnit'],
        RiskAssessment::class => ['risk'],
        RiskTreatment::class => ['risk'],
        TreatmentProgressUpdate::class => ['treatment.risk'],
        TreatmentExtension::class => ['treatment.risk'],
        RiskKri::class => ['risk'],
    ];

    // Batas jumlah id per query agar register besar tidak melampaui batas parameter MySQL.
    private const int CHUNK = 1000;

    /**
     * Persetujuan yang berlaku untuk data yang dimuat di cetakan.
     *
     * @param  array<string, list<int>>  $documents  id dokumen per alias morph
     */
    public static function section(array $documents): ReportSection
    {
        $rows = [];
        $missing = 0;

        foreach ($documents as $type => $ids) {
            $ids = array_values(array_unique($ids));
            $current = [];

            foreach (array_chunk($ids, self::CHUNK) as $chunk) {
                $history = Approval::query()->where('approvable_type', $type)->whereIn('approvable_id', $chunk)->orderBy('id')->get();
                foreach ($history as $approval) {
                    if ($approval->action === ApprovalAction::Submit) {
                        // Pengajuan baru membuka putaran baru; persetujuan putaran lama tidak berlaku lagi.
                        $current[$approval->approvable_id] = [];
                    } elseif ($approval->action === ApprovalAction::Approve) {
                        $current[$approval->approvable_id][] = $approval;
                    }
                }
            }

            $approvals = self::withDocuments(new Collection(array_merge([], ...array_values($current))));
            $missing += count($ids) - $approvals->pluck('approvable_id')->unique()->count();
            foreach ($approvals as $approval) {
                $rows[] = self::row($approval);
            }
        }

        // Satu risiko mengumpulkan persetujuan register, penilaian, dan mitigasinya secara berurutan.
        usort($rows, fn (array $a, array $b): int => strcmp($a[0], $b[0]));

        return self::table(
            $rows,
            __('reports.electronic').($missing > 0 ? ' '.trans_choice('reports.no_approval_record', $missing, ['count' => $missing]) : ''),
        );
    }

    /**
     * @param  list<list<string>>  $rows
     */
    public static function table(array $rows, string $note): ReportSection
    {
        return new ReportSection(
            title: __('team-reports.sections.approvals'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 20),
                new ReportColumn(__('team-reports.columns.data_type'), width: 26),
                new ReportColumn(__('team-reports.columns.account'), width: 34),
                new ReportColumn(__('team-reports.columns.role'), width: 24),
                new ReportColumn(__('team-reports.columns.decision'), width: 18),
                new ReportColumn(__('team-reports.columns.time'), width: 18),
            ],
            rows: $rows,
            note: $note,
            attachment: true,
        );
    }

    /**
     * @param  Collection<int, Approval>  $approvals
     * @return Collection<int, Approval>
     */
    public static function withDocuments(Collection $approvals): Collection
    {
        return $approvals->load(['user', 'approvable'])->loadMorph('approvable', self::CODE_RELATIONS);
    }

    /**
     * @return list<string>
     */
    public static function row(Approval $approval): array
    {
        $byDireksi = $approval->approvable_type === 'risk_treatment' && $approval->step >= RiskTreatment::DIREKSI_STEP;

        return self::entry(
            self::code($approval->approvable),
            $approval->approvable_type,
            $approval->user,
            ($byDireksi ? Role::Direksi : Role::RiskOwner)->label(),
            $approval->action->label(),
            $approval->created_at,
        );
    }

    /**
     * @return list<string>
     */
    public static function entry(string $code, string $type, User $user, string $role, string $decision, Carbon $at): array
    {
        return [$code, __('audit.entities.'.$type), $user->name.' ('.$user->username.')', $role, $decision, $at->copy()->timezone((string) config('app.display_timezone'))->format('d/m/Y H:i')];
    }

    // Dokumen turunan memakai kode risikonya; konteks risiko tidak terikat satu risiko, jadi yang ditulis unitnya.
    private static function code(?Model $document): string
    {
        return match (true) {
            $document instanceof Risk, $document instanceof Incident => $document->code,
            $document instanceof RiskContext => $document->orgUnit->code,
            $document instanceof RiskAssessment, $document instanceof RiskTreatment, $document instanceof RiskKri => $document->risk->code,
            $document instanceof TreatmentProgressUpdate, $document instanceof TreatmentExtension => $document->treatment->risk->code,
            default => '-',
        };
    }
}
