<?php

declare(strict_types=1);

namespace App\Domain\Kri\Enums;

// FR-KRI-02: Kuning dimulai tepat di batas Kuning dan Merah tepat di batas Merah.
enum KriStatus: string
{
    case Green = 'green';
    case Yellow = 'yellow';
    case Red = 'red';
    case NoThreshold = 'no_threshold';

    public static function evaluate(float $value, ?float $yellow, ?float $red, KriDirection $direction): self
    {
        if ($yellow === null || $red === null) {
            return self::NoThreshold;
        }

        return match ($direction) {
            KriDirection::HigherWorse => match (true) {
                $value >= $red => self::Red,
                $value >= $yellow => self::Yellow,
                default => self::Green,
            },
            KriDirection::LowerWorse => match (true) {
                $value <= $red => self::Red,
                $value <= $yellow => self::Yellow,
                default => self::Green,
            },
        };
    }

    public function label(): string
    {
        return __('kri.statuses.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Green => 'success',
            self::Yellow => 'warning',
            self::Red => 'danger',
            self::NoThreshold => 'neutral',
        };
    }

    public function isBreach(): bool
    {
        return $this === self::Yellow || $this === self::Red;
    }
}
