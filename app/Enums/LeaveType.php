<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum LeaveType: string
{
    use HasOptions;

    case Annual = 'tahunan';
    case Sick = 'sakit';
    case Maternity = 'melahirkan';
    case Important = 'penting';
    case Unpaid = 'tanpa_gaji';

    public function label(): string
    {
        return match ($this) {
            self::Annual => 'Cuti Tahunan',
            self::Sick => 'Cuti Sakit',
            self::Maternity => 'Cuti Melahirkan',
            self::Important => 'Cuti Alasan Penting',
            self::Unpaid => 'Cuti di Luar Tanggungan',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Annual => 'blue',
            self::Sick => 'navy',
            self::Maternity => 'green',
            self::Important => 'amber',
            self::Unpaid => 'gray',
        };
    }
}
