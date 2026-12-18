<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActivityLogSeeder extends Seeder
{
    /**
     * Beberapa jejak aktivitas awal agar panel aktivitas tidak kosong.
     */
    public function run(): void
    {
        $admin = User::where('role', Role::Admin)->first();
        $hrd = User::where('role', Role::Hrd)->first();
        $newest = Employee::latest('join_date')->first();

        $logs = [
            [$admin, 'create', 'Administrator menyiapkan data awal Mohalka HRMS', null, 6 * 24 * 60],
            [$hrd, 'update', 'Memperbarui data departemen Teknologi Informasi', null, 3 * 24 * 60],
            [$hrd, 'approve', 'Menyetujui pengajuan cuti sakit Agus Setiawan', null, 2 * 24 * 60],
            [$hrd, 'create', "Menambahkan pegawai baru {$newest?->full_name}", $newest, 26 * 60],
            [$hrd, 'update', 'Memperbarui kontrak kerja Wulan Sari', null, 5 * 60],
        ];

        foreach ($logs as [$user, $action, $description, $subject, $minutesAgo]) {
            ActivityLog::create([
                'user_id' => $user?->id,
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'ip_address' => '127.0.0.1',
            ])->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();
        }
    }
}
