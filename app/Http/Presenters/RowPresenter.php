<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Domain\Attachments\Contracts\Attachable;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Support\KriNumber;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// Baris tabel yang tampil di beberapa halaman (detail risiko, daftar mitigasi, daftar KRI).
final class RowPresenter
{
    /**
     * @param  iterable<RiskTreatment>  $treatments
     * @return list<array<string, mixed>>
     */
    public static function treatments(iterable $treatments): array
    {
        $today = RiskTreatment::today();
        $rows = [];

        foreach ($treatments as $treatment) {
            $monitoring = $treatment->progressStatus($today);
            $rows[] = [
                'id' => $treatment->id,
                'href' => route('treatments.show', $treatment),
                'riskCode' => $treatment->relationLoaded('risk') ? $treatment->risk->code : null,
                'actionPlan' => Str::limit($treatment->action_plan, 90),
                'response' => $treatment->response->label(),
                'pic' => $treatment->pic?->name,
                'dueDate' => Present::date($treatment->due_date),
                'progress' => $treatment->response->requiresActionPlan() ? $treatment->progress.'%' : null,
                'status' => Present::status($treatment->status),
                'monitoring' => $monitoring !== null ? Present::status($monitoring) : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  iterable<RiskKri>  $riskKris
     * @return list<array<string, mixed>>
     */
    public static function kris(iterable $riskKris): array
    {
        $rows = [];

        foreach ($riskKris as $riskKri) {
            $latest = $riskKri->latestValue;
            $rows[] = [
                'id' => $riskKri->id,
                'href' => route('kri.show', $riskKri),
                'riskCode' => $riskKri->risk->code,
                'riskHref' => route('risks.show', $riskKri->risk),
                'name' => $riskKri->kri->name,
                'code' => $riskKri->kri->code,
                'unit' => $riskKri->kri->unit,
                'frequency' => $riskKri->kri->frequency->label(),
                'latestValue' => $latest !== null ? KriNumber::format($latest->value) : null,
                'latestPeriod' => $latest !== null ? $riskKri->kri->frequency->periodLabel($latest->period_start) : null,
                'signal' => $latest !== null ? Present::status($latest->status) : null,
                'status' => Present::status($riskKri->status),
            ];
        }

        return $rows;
    }

    /**
     * @param  iterable<Incident>  $incidents
     * @return list<array<string, mixed>>
     */
    public static function incidents(iterable $incidents): array
    {
        $rows = [];

        foreach ($incidents as $incident) {
            $rows[] = [
                'id' => $incident->id,
                'href' => route('incidents.show', $incident),
                'code' => $incident->code,
                'occurredAt' => Present::date($incident->occurred_at),
                'title' => Str::limit($incident->title, 60),
                'netLoss' => Rupiah::format($incident->net_loss),
                'status' => Present::status($incident->status),
            ];
        }

        return $rows;
    }

    /**
     * FR-RR-06: daftar lampiran beserta batas dan URL unggah.
     *
     * @return array<string, mixed>
     */
    public static function attachments(Attachable&Model $owner, User $user, string $title, string $help): array
    {
        $canManage = $user->can('update', $owner);

        return [
            'title' => $title,
            'help' => $help,
            'canManage' => $canManage,
            'max' => (int) config('rms.attachments.max_per_record'),
            'accept' => implode(',', array_map(fn (string $ext): string => '.'.$ext, config('rms.attachments.extensions'))),
            'uploadUrl' => route('attachments.store', ['type' => $owner->getMorphClass(), 'id' => $owner->getKey()]),
            'items' => $owner->attachments()->with('uploader')->get()->map(fn (Attachment $attachment): array => [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'size' => $attachment->humanSize(),
                'uploader' => $attachment->uploader->name,
                'at' => Present::dateTime($attachment->created_at),
                'downloadUrl' => route('attachments.download', $attachment),
                'deleteUrl' => $canManage ? route('attachments.destroy', $attachment) : null,
            ])->values()->all(),
        ];
    }
}
