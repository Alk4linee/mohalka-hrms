<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PositionLevel: string
{
    use HasOptions;

    case Staff = 'staff';
    case Supervisor = 'supervisor';
    case Manager = 'manager';
    case Director = 'direktur';

    public function label(): string
    {
        return match ($this) {
            self::Staff => 'Staf',
            self::Supervisor => 'Supervisor',
            self::Manager => 'Manajer',
            self::Director => 'Direktur',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Staff => 'gray',
            self::Supervisor => 'blue',
            self::Manager => 'amber',
            self::Director => 'navy',
        };
    }
}
