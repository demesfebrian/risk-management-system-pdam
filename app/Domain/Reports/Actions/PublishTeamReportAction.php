<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Enums\TeamReportStatus;
use App\Domain\Reports\Exceptions\TeamReportIncompleteException;
use App\Domain\Reports\Jobs\RenderTeamReportFiles;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Reports\Support\ReportSnapshot;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

// FR-RP-08: isi laporan dibekukan saat terbit, sehingga perubahan data sesudahnya tidak mengubah laporan.
class PublishTeamReportAction
{
    public function __construct(private readonly BuildTeamReportAction $buildReport)
    {
    }

    public function execute(TeamReport $report, User $publisher): TeamReport
    {
        return DB::transaction(function () use ($report, $publisher): TeamReport {
            $locked = TeamReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPublished() || ! $locked->hasEnded()) {
                throw new LogicException('Laporan sudah terbit atau periodenya belum berakhir.');
            }

            if ($locked->missingFields() !== []) {
                throw new TeamReportIncompleteException($locked->missingFields());
            }

            $locked->status = TeamReportStatus::Published;
            $locked->published_at = now();
            $locked->published_by = $publisher->id;
            $locked->content = ReportSnapshot::pack($this->buildReport->execute($locked, $publisher));
            $locked->save();

            RenderTeamReportFiles::dispatch($locked->id)->afterCommit();

            return $locked;
        });
    }
}
