<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ContractType: string
{
    use HasOptions;

    case Pkwtt = 'pkwtt';
    case Pkwt = 'pkwt';
    case Internship = 'magang';
    case Freelance = 'lepas';

    public function label(): string
    {
        return match ($this) {
            self::Pkwtt => 'PKWTT (Waktu Tidak Tertentu)',
            self::Pkwt => 'PKWT (Waktu Tertentu)',
            self::Internship => 'Magang',
            self::Freelance => 'Pekerja Lepas',
        };
    }

    /**
     * Warna badge: navy, blue, green, amber, red, gray.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pkwtt => 'green',
            self::Pkwt => 'blue',
            self::Internship => 'gray',
            self::Freelance => 'amber',
        };
    }
}
