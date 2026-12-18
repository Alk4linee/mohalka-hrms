<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Data demo Mohalka Company. Jalankan: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            DepartmentSeeder::class,
            EmployeeSeeder::class,
            LeaveAndAttendanceSeeder::class,
            PayrollSeeder::class,
            ActivityLogSeeder::class,
        ]);

        // Kirim pengingat kontrak hari ini agar notifikasi HRD langsung terisi
        Artisan::call('hrms:contract-reminders');
    }
}
