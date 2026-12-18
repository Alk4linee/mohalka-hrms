<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum LeaveStatus: string
{
    use HasOptions;

    case Pending = 'menunggu';
    case Approved = 'disetujui';
    case Rejected = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Approved => 'green',
            self::Rejected => 'red',
        };
    }
}
