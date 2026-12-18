<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AttendanceStatus: string
{
    use HasOptions;

    case Present = 'hadir';
    case Late = 'terlambat';
    case Permission = 'izin';
    case Sick = 'sakit';
    case Absent = 'alpa';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Terlambat',
            self::Permission => 'Izin',
            self::Sick => 'Sakit',
            self::Absent => 'Tidak Hadir',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Present => 'green',
            self::Late => 'amber',
            self::Permission => 'blue',
            self::Sick => 'navy',
            self::Absent => 'red',
        };
    }
}
