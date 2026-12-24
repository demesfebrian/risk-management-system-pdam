<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Domain\Assessments\Models\RiskAssessmentScore;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskLevel;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskMatrixScale;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Models\Approval;
use App\Domain\Workflow\Support\Delegations;
use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// Bentuk props yang dipakai bersama oleh beberapa halaman Inertia.
final class Present
{
    /**
     * Enum status yang punya label() dan badge().
     *
     * @return array{value: string, label: string, tone: string}
     */
    public static function status(BackedEnum $status): array
    {
        assert(method_exists($status, 'label') && method_exists($status, 'badge'));

        return ['value' => (string) $status->value, 'label' => $status->label(), 'tone' => $status->badge()];
    }

    /**
     * Pilihan filter unit pada halaman daftar, dibatasi unit pengguna kecuali yang boleh melihat semua.
     *
     * @return list<array{value: string, label: string, depth: int}>
     */
    public static function unitFilterOptions(User $user): array
    {
        $units = OrgUnit::query()
            ->when(! $user->can(Permission::RisksViewAll->value), fn (Builder $query) => $query->whereIn('id', $user->scopedOrgUnitIds()))
            ->get();

        return array_map(fn (array $row): array => [
            'value' => (string) $row['unit']->id,
            'label' => $row['unit']->name,
            'depth' => $row['depth'],
        ], OrgUnit::flattenTree($units));
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{from: ?int, to: ?int, total: int, prev: ?string, next: ?string}
     */
    public static function pagination(LengthAwarePaginator $paginator): array
    {
        return [
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
            'prev' => $paginator->previousPageUrl(),
            'next' => $paginator->nextPageUrl(),
        ];
    }

    /**
     * @param  list<BackedEnum>  $cases
     * @return list<array{value: string, label: string}>
     */
    public static function options(array $cases): array
    {
        return array_map(function (BackedEnum $case): array {
            assert(method_exists($case, 'label'));

            return ['value' => (string) $case->value, 'label' => $case->label()];
        }, $cases);
    }

    public static function date(?DateTimeInterface $date): ?string
    {
        return $date?->format('d/m/Y');
    }

    public static function dateTime(?DateTimeInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return CarbonImmutable::instance($date)->timezone((string) config('app.display_timezone'))->format('d/m/Y H:i');
    }

    /**
     * @return ?array{score: int, level: string, color: string, textColor: string}
     */
    public static function score(?RiskAssessmentScore $score): ?array
    {
        return $score === null ? null : [
            'score' => $score->score,
            'level' => $score->level_name,
            'color' => $score->level_color,
            'textColor' => $score->textColor(),
        ];
    }

    /**
     * Sel heat map menyertakan warna level agar React tidak perlu tahu rentang skor matriks.
     *
     * @return array{name: string, likelihoods: list<array<string, mixed>>, impacts: list<array<string, mixed>>, cells: array<string, array{score: int, level: string, color: string, textColor: string}>}
     */
    public static function matrix(RiskMatrix $matrix): array
    {
        $scale = fn (RiskMatrixScale $item): array => [
            'value' => $item->value,
            'label' => $item->label,
            'description' => trim(($item->description ?? '').($item->financial_criteria ? ' ('.$item->financial_criteria.')' : '')) ?: null,
        ];
        $likelihoods = $matrix->scalesFor(MatrixAxis::Likelihood)->sortByDesc('value')->values();
        $impacts = $matrix->scalesFor(MatrixAxis::Impact)->values();
        $cells = [];

        foreach ($likelihoods as $likelihood) {
            foreach ($impacts as $impact) {
                $score = $matrix->scoreFor($likelihood->value, $impact->value) ?? 0;
                $level = $matrix->levelForScore($score);
                $cells[$likelihood->value.':'.$impact->value] = [
                    'score' => $score,
                    'level' => $level->name ?? '-',
                    'color' => $level->color ?? '#EAEAEA',
                    'textColor' => $level !== null ? $level->textColor() : RiskLevel::textColorFor('#EAEAEA'),
                ];
            }
        }

        return [
            'name' => $matrix->name,
            'likelihoods' => $likelihoods->map($scale)->all(),
            'impacts' => $impacts->map($scale)->all(),
            'cells' => $cells,
        ];
    }

    /**
     * FR-WF-02, FR-WF-03: aksi yang boleh dijalankan pengguna dan riwayat persetujuan.
     *
     * @return array<string, mixed>
     */
    public static function workflow(Approvable&Model $document, User $user, string $approverName): array
    {
        $abilities = ['submit' => 'submit', 'approve' => 'approve', 'return' => 'sendBack', 'reject' => 'reject', 'revise' => 'revise'];
        $actions = array_keys(array_filter(array_map(fn (string $ability): bool => $user->can($ability, $document), $abilities)));

        return [
            'url' => route('workflow.transition', ['type' => $document->getMorphClass(), 'id' => $document->getKey(), 'action' => '__action__']),
            'approverName' => $approverName,
            'actions' => $actions,
            'isOwnSubmission' => $document->workflowState() === WorkflowState::Submitted
                && Delegations::actsFor($user, $document->approverId())
                && $document->isMadeBy($user),
            'history' => $document->approvals()->with('user')->reorder('id', 'desc')->get()->map(fn (Approval $approval): array => [
                'id' => $approval->id,
                'action' => self::status($approval->action),
                'user' => $approval->user->name,
                'at' => self::dateTime($approval->created_at),
                'comment' => $approval->comment,
            ])->all(),
        ];
    }
}
