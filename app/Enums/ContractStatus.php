<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ContractStatus: string
{
    use HasOptions;

    case Active = 'aktif';
    case Ended = 'berakhir';
    case Terminated = 'diputus';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Ended => 'Berakhir',
            self::Terminated => 'Diputus',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Ended => 'gray',
            self::Terminated => 'red',
        };
    }
}
