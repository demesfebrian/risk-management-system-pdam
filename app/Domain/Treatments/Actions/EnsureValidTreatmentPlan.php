<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Models\RiskTreatment;
use InvalidArgumentException;

// Penjaga terakhir FR-RT-02 di luar validasi UI, dipakai saat membuat dan mengubah rencana.
final class EnsureValidTreatmentPlan
{
    public static function check(Risk $risk, TreatmentData $data): void
    {
        if (! $data->response->requiresActionPlan()) {
            self::checkAcceptance($risk, $data);

            return;
        }

        if ($data->picId === null || $data->startDate === null || $data->dueDate === null || blank($data->expectedOutput)) {
            throw new InvalidArgumentException('Rencana aksi wajib memiliki PIC, tanggal mulai, tenggat, dan output.');
        }

        if ($data->dueDate->lessThan($data->startDate)) {
            throw new InvalidArgumentException('Tenggat tidak boleh sebelum tanggal mulai.');
        }

        if (! RiskTreatment::picCandidatesFor($risk)->contains('id', $data->picId)) {
            throw new InvalidArgumentException('PIC harus pengguna aktif di unit risiko, unit induk, atau sub-unitnya.');
        }
    }

    private static function checkAcceptance(Risk $risk, TreatmentData $data): void
    {
        if (! $risk->acceptanceAllowed()) {
            throw new InvalidArgumentException('Risiko ini tidak boleh diterima; wajib memiliki rencana mitigasi.');
        }

        $today = RiskTreatment::today();
        if ($data->validUntil === null || $data->validUntil->lessThan($today) || $data->validUntil->greaterThan($today->addDays(RiskTreatment::ACCEPTANCE_MAX_DAYS))) {
            throw new InvalidArgumentException('Penerimaan risiko wajib memiliki masa berlaku paling lama satu tahun.');
        }
    }
}
