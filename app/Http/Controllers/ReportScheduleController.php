<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Reports\Models\ReportSchedule;
use App\Http\Requests\Reports\ReportScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

// FR-RP-07: jadwal pengiriman laporan milik pengguna; daftarnya tampil di halaman Laporan.
class ReportScheduleController extends Controller
{
    public function store(ReportScheduleRequest $request): RedirectResponse
    {
        ReportSchedule::query()->create($request->attributesForSave());

        return back()->with('status', __('reports.schedules.flash.created'));
    }

    public function update(ReportScheduleRequest $request, ReportSchedule $schedule): RedirectResponse
    {
        $schedule->update($request->attributesForSave());

        return back()->with('status', __('reports.schedules.flash.updated'));
    }

    public function destroy(ReportSchedule $schedule): RedirectResponse
    {
        Gate::authorize('delete', $schedule);

        $schedule->delete();

        return back()->with('status', __('reports.schedules.flash.deleted'));
    }
}
