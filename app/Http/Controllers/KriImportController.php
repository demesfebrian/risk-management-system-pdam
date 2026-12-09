<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Kri\Actions\BuildKriImportTemplateAction;
use App\Domain\Kri\Actions\ImportKriValuesAction;
use App\Domain\Kri\Actions\ReadKriImportFileAction;
use App\Domain\Kri\Data\KriImportError;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Exceptions\InvalidKriImportFileException;
use App\Domain\Kri\Exceptions\KriImportFailedException;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Validation\KriImportValidator;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Kri\KriImportRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// FR-KRI-03: impor nilai KRI dari template Excel; satu baris error berarti tidak ada nilai yang disimpan.
class KriImportController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('importValues', RiskKri::class);

        /** @var array{created: int, corrected: int, statuses: array<string, int>}|null $summary */
        $summary = $request->session()->get('kri_import_summary');

        return Inertia::render('kri/import', [
            'pageTranslations' => Translations::groups(['kri', 'risks']),
            'maxRows' => (int) config('rms.kri_import.max_rows'),
            'rules' => (array) __('kri.import.rules.items'),
            'report' => $request->session()->get('kri_import_report'),
            'failure' => $request->session()->get('kri_import_failure'),
            'summary' => $summary === null ? null : [
                'created' => $summary['created'],
                'corrected' => $summary['corrected'],
                'statuses' => array_values(array_filter(array_map(fn (KriStatus $status): array => [
                    ...Present::status($status),
                    'count' => $summary['statuses'][$status->value] ?? 0,
                ], KriStatus::cases()), fn (array $row): bool => $row['count'] > 0)),
            ],
            'urls' => [
                'kri' => route('kri.index'),
                'template' => route('kri.import.template'),
                'store' => route('kri.import.store'),
            ],
        ]);
    }

    public function template(Request $request, BuildKriImportTemplateAction $buildTemplate): StreamedResponse
    {
        Gate::authorize('importValues', RiskKri::class);

        $spreadsheet = $buildTemplate->execute($this->actor($request));

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-impor-nilai-kri.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function store(KriImportRequest $request, ReadKriImportFileAction $readFile, KriImportValidator $validator, ImportKriValuesAction $importValues): RedirectResponse
    {
        $user = $this->actor($request);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        try {
            $rows = $readFile->execute((string) $file->getRealPath());
            $result = $validator->validate($user, $rows);
        } catch (InvalidKriImportFileException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        if (! $result->isValid()) {
            return to_route('kri.import')->with('kri_import_report', [
                'total' => count($result->errors),
                'checkedRows' => count($rows),
                'errors' => array_map(
                    fn (KriImportError $error): array => ['row' => $error->row, 'column' => $error->column, 'message' => $error->message],
                    array_slice($result->errors, 0, (int) config('rms.kri_import.max_reported_errors')),
                ),
            ]);
        }

        try {
            $summary = $importValues->execute($user, $result);
        } catch (KriImportFailedException $e) {
            return to_route('kri.import')->with('kri_import_failure', $e->getMessage());
        }

        return to_route('kri.import')->with('kri_import_summary', $summary);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
