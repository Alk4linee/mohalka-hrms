<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Education: string
{
    use HasOptions;

    case Sma = 'sma';
    case D3 = 'd3';
    case S1 = 's1';
    case S2 = 's2';
    case S3 = 's3';

    public function label(): string
    {
        return match ($this) {
            self::Sma => 'SMA/SMK',
            self::D3 => 'Diploma (D3)',
            self::S1 => 'Sarjana (S1)',
            self::S2 => 'Magister (S2)',
            self::S3 => 'Doktor (S3)',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Sma => 'gray',
            self::D3 => 'blue',
            self::S1 => 'navy',
            self::S2 => 'green',
            self::S3 => 'amber',
        };
    }
}
