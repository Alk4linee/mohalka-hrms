<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Role: string
{
    use HasOptions;

    case Admin = 'admin';
    case Hrd = 'hrd';
    case Manager = 'manager';
    case Employee = 'pegawai';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Hrd => 'HRD',
            self::Manager => 'Manager',
            self::Employee => 'Pegawai',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Admin => 'navy',
            self::Hrd => 'blue',
            self::Manager => 'amber',
            self::Employee => 'gray',
        };
    }
}
