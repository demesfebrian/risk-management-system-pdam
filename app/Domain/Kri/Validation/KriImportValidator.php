<?php

declare(strict_types=1);

namespace App\Domain\Kri\Validation;

use App\Domain\Kri\Data\KriImportError;
use App\Domain\Kri\Data\KriImportResult;
use App\Domain\Kri\Data\KriImportRow;
use App\Domain\Kri\Enums\KriImportColumn;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Support\ImportableRiskKris;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;

// FR-KRI-03: aturan yang sama dengan pencatatan nilai di halaman KRI (RiskKriShow::recordValue), per baris file impor.
class KriImportValidator
{
    private const int NOTE_MAX_LENGTH = 2000;

    private const float VALUE_LIMIT = 99999999999999;

    /** @var array<string, RiskKri> */
    private array $riskKris = [];

    /** @var array<string, int> */
    private array $seenPeriods = [];

    /** @var list<KriImportError> */
    private array $errors = [];

    /**
     * @param  list<array{row: int, values: array<string, string>}>  $rows
     */
    public function validate(User $user, array $rows): KriImportResult
    {
        $this->errors = [];
        $this->seenPeriods = [];
        $this->riskKris = ImportableRiskKris::for($user)
            ->keyBy(fn (RiskKri $riskKri): string => ImportableRiskKris::key($riskKri->risk->code, $riskKri->kri->code))
            ->all();

        $valid = [];
        foreach ($rows as $row) {
            $data = $this->validateRow($row['row'], $row['values']);
            if ($data !== null) {
                $valid[] = $data;
            }
        }

        return new KriImportResult($valid, $this->errors);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function validateRow(int $row, array $values): ?KriImportRow
    {
        $errorCount = count($this->errors);
        $value = fn (KriImportColumn $column): string => $values[$column->value] ?? '';

        foreach (KriImportColumn::cases() as $column) {
            if ($column->isRequired() && $value($column) === '') {
                $this->fail($row, $column, __('kri.import.errors.required'));
            }
        }

        $riskKri = null;
        if ($value(KriImportColumn::RiskCode) !== '' && $value(KriImportColumn::KriCode) !== '') {
            $riskKri = $this->riskKris[ImportableRiskKris::key($value(KriImportColumn::RiskCode), $value(KriImportColumn::KriCode))] ?? null;
            if ($riskKri === null) {
                $this->fail($row, KriImportColumn::KriCode, __('kri.import.errors.unknown_risk_kri', [
                    'kri' => $value(KriImportColumn::KriCode),
                    'risk' => $value(KriImportColumn::RiskCode),
                ]));
            }
        }

        $date = null;
        if ($value(KriImportColumn::PeriodDate) !== '') {
            $date = $this->parseDate($value(KriImportColumn::PeriodDate));
            if ($date === null) {
                $this->fail($row, KriImportColumn::PeriodDate, __('kri.import.errors.invalid_date'));
            }
        }

        if ($riskKri !== null && $date !== null) {
            $periodStart = $riskKri->kri->frequency->periodStart($date);

            if ($periodStart->greaterThan(RiskKri::today())) {
                $this->fail($row, KriImportColumn::PeriodDate, __('kri.errors.future_period'));
            } else {
                // Satu nilai per periode; dua baris untuk periode yang sama akan saling menimpa tanpa disadari.
                $periodKey = $riskKri->id.'|'.$periodStart->toDateString();
                if (isset($this->seenPeriods[$periodKey])) {
                    $this->fail($row, KriImportColumn::PeriodDate, __('kri.import.errors.duplicate_period', [
                        'period' => $riskKri->kri->frequency->periodLabel($periodStart),
                        'row' => $this->seenPeriods[$periodKey],
                    ]));
                } else {
                    $this->seenPeriods[$periodKey] = $row;
                }
            }
        }

        $number = null;
        if ($value(KriImportColumn::Value) !== '') {
            $number = $this->parseNumber($value(KriImportColumn::Value));
            if ($number === null) {
                $this->fail($row, KriImportColumn::Value, __('kri.import.errors.invalid_value'));
            }
        }

        $note = $value(KriImportColumn::Note);
        if (mb_strlen($note) > self::NOTE_MAX_LENGTH) {
            $this->fail($row, KriImportColumn::Note, __('kri.import.errors.too_long', ['max' => self::NOTE_MAX_LENGTH]));
        }

        if (count($this->errors) > $errorCount || $riskKri === null || $date === null || $number === null) {
            return null;
        }

        return new KriImportRow($row, $riskKri, $date, $number, $note !== '' ? $note : null);
    }

    // Koma diterima sebagai pemisah desimal seperti pada form; pemisah ribuan ditolak karena ambigu.
    private function parseNumber(string $value): ?string
    {
        $value = str_replace(' ', '', $value);
        if (! str_contains($value, '.') && substr_count($value, ',') === 1) {
            $value = str_replace(',', '.', $value);
        }

        if (preg_match('/^-?\d+(\.\d+)?$/', $value) !== 1 || abs((float) $value) > self::VALUE_LIMIT) {
            return null;
        }

        return $value;
    }

    // Diterima: tanggal Excel (sudah diubah ke Y-m-d oleh pembaca), 2027-02-10, atau 10/02/2027 (juga 10-02-2027, 10.02.2027).
    private function parseDate(string $value): ?CarbonImmutable
    {
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m) === 1) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $value, $m) === 1) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        if (! checkdate($month, $day, $year) || $year < 1900) {
            return null;
        }

        return CarbonImmutable::create($year, $month, $day)->startOfDay();
    }

    private function fail(int $row, KriImportColumn $column, string $message): void
    {
        $this->errors[] = new KriImportError($row, $column->label(), $message);
    }
}
