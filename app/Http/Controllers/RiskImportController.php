<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Actions\BuildRiskImportTemplateAction;
use App\Domain\Risks\Actions\QueueRiskImportAction;
use App\Domain\Risks\Actions\ReadRiskImportFileAction;
use App\Domain\Risks\Data\RiskImportError;
use App\Domain\Risks\Enums\RiskImportStatus;
use App\Domain\Risks\Exceptions\InvalidRiskImportFileException;
use App\Domain\Risks\Models\RiskImport;
use App\Domain\Risks\Validation\RiskImportValidator;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Risks\RiskImportRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// FR-RR-05: impor register dari template Excel; satu baris error berarti tidak ada yang disimpan.
class RiskImportController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('create', RiskImport::class);
        $user = $this->actor($request);

        $current = $request->integer('import') > 0 ? RiskImport::find($request->integer('import')) : null;
        if ($current !== null) {
            Gate::authorize('view', $current);
        }

        return Inertia::render('risks/import', [
            'pageTranslations' => Translations::groups(['risks']),
            'maxRows' => (int) config('rms.risk_import.max_rows'),
            'periods' => RiskPeriod::query()->open()->orderByDesc('start_date')->get()->map(fn (RiskPeriod $period): array => ['value' => (string) $period->id, 'label' => $period->name])->all(),
            'report' => $request->session()->get('import_report'),
            'current' => $current === null ? null : [
                'id' => $current->id,
                'status' => Present::status($current->status),
                'finished' => $current->status->isFinished(),
                'completed' => $current->status === RiskImportStatus::Completed,
                'rowCount' => $current->row_count,
                'createdCodes' => $current->created_codes ?? [],
                'error' => $current->error,
            ],
            'recent' => RiskImport::query()->where('user_id', $user->id)->latest('id')->limit(5)->get()
                ->map(fn (RiskImport $import): array => [
                    'id' => $import->id,
                    'at' => Present::dateTime($import->created_at),
                    'name' => $import->original_name,
                    'rows' => $import->row_count,
                    'status' => Present::status($import->status),
                ])->all(),
            'urls' => [
                'risks' => route('risks.index'),
                'template' => route('risks.import.template'),
                'store' => route('risks.import.store'),
                'drafts' => route('risks.index', ['status' => 'draft']),
            ],
        ]);
    }

    public function template(Request $request, BuildRiskImportTemplateAction $buildTemplate): StreamedResponse
    {
        Gate::authorize('create', RiskImport::class);

        $spreadsheet = $buildTemplate->execute($this->actor($request));

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-impor-risiko.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function store(RiskImportRequest $request, ReadRiskImportFileAction $readFile, RiskImportValidator $validator, QueueRiskImportAction $queueImport): RedirectResponse
    {
        Gate::authorize('create', RiskImport::class);
        $user = $this->actor($request);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        try {
            $rows = $readFile->execute((string) $file->getRealPath());
            $period = $request->integer('risk_period_id') > 0 ? RiskPeriod::query()->open()->find($request->integer('risk_period_id')) : null;
            $result = $validator->validate($user, $rows, $period);
        } catch (InvalidRiskImportFileException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        if (! $result->isValid()) {
            return to_route('risks.import')->with('import_report', [
                'total' => count($result->errors),
                'checkedRows' => count($rows),
                'errors' => array_map(
                    fn (RiskImportError $error): array => ['row' => $error->row, 'column' => $error->column, 'message' => $error->message],
                    array_slice($result->errors, 0, (int) config('rms.risk_import.max_reported_errors')),
                ),
            ]);
        }

        $import = $queueImport->execute($user, $file->getClientOriginalName(), $result, $request->ip(), $request->userAgent());

        return to_route('risks.import', ['import' => $import->id]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
