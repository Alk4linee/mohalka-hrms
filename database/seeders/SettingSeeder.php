<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Profil awal Mohalka Company (data fiktif untuk pengembangan).
     */
    public function run(): void
    {
        Setting::put([
            'company_name' => 'Mohalka Company',
            'company_tagline' => 'Sistem Manajemen Pegawai',
            'company_address' => 'Jl. Babarsari No. 21, Caturtunggal, Depok, Sleman, D.I. Yogyakarta 55281',
            'company_phone' => '(0274) 555-0123',
            'company_email' => 'info@mohalka.test',
            'company_website' => 'https://mohalka.test',
            'company_logo' => null,
        ]);
    }
}
