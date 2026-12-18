<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum EmploymentStatus: string
{
    use HasOptions;

    case Permanent = 'tetap';
    case Contract = 'kontrak';
    case Probation = 'percobaan';
    case Intern = 'magang';

    public function label(): string
    {
        return match ($this) {
            self::Permanent => 'Tetap',
            self::Contract => 'Kontrak',
            self::Probation => 'Masa Percobaan',
            self::Intern => 'Magang',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Permanent => 'green',
            self::Contract => 'blue',
            self::Probation => 'amber',
            self::Intern => 'gray',
        };
    }
}
