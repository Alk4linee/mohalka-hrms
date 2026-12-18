<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * Menu sidebar yang terlihat oleh pengguna.
     *
     * Menu hanya muncul jika route-nya sudah dibuat DAN role pengguna diizinkan,
     * sehingga tidak ada tautan mati selama modul belum selesai dibangun.
     *
     * @return array<string, array<int, array{label: string, icon: string, route: string, active: string}>>
     */
    public static function for(User $user): array
    {
        $all = [Role::Admin, Role::Hrd, Role::Manager, Role::Employee];
        $hr = [Role::Admin, Role::Hrd];

        $groups = [
            'Utama' => [
                ['Dashboard', 'layout-dashboard', 'dashboard', 'dashboard', $all],
                ['Profil Saya', 'user-round', 'profile.show', 'profile.*', [Role::Hrd, Role::Manager, Role::Employee]],
            ],
            'Kepegawaian' => [
                ['Pegawai', 'users', 'employees.index', 'employees.*', [Role::Admin, Role::Hrd, Role::Manager]],
                ['Departemen', 'building-2', 'departments.index', 'departments.*', $hr],
                ['Jabatan', 'briefcase', 'positions.index', 'positions.*', $hr],
            ],
            'Operasional HR' => [
                ['Kehadiran', 'calendar-check', 'attendances.index', 'attendances.*', $all],
                ['Cuti', 'plane', 'leave-requests.index', 'leave-requests.*', $all],
                ['Kontrak', 'file-signature', 'contracts.index', 'contracts.*', $hr],
                ['Penggajian', 'wallet', 'payrolls.index', 'payrolls.*', [Role::Admin, Role::Hrd, Role::Employee]],
            ],
            'Analitik' => [
                ['Laporan', 'file-bar-chart', 'reports.index', 'reports.*', [Role::Admin, Role::Hrd, Role::Manager]],
            ],
            'Sistem' => [
                ['Pengguna', 'user-cog', 'users.index', 'users.*', [Role::Admin]],
                ['Log Aktivitas', 'history', 'activity-logs.index', 'activity-logs.*', [Role::Admin]],
                ['Pengaturan', 'settings', 'settings.index', 'settings.*', [Role::Admin]],
            ],
        ];

        $menu = [];

        foreach ($groups as $group => $items) {
            foreach ($items as [$label, $icon, $route, $active, $roles]) {
                if (Route::has($route) && $user->hasRole(...$roles)) {
                    $menu[$group][] = compact('label', 'icon', 'route', 'active');
                }
            }
        }

        return $menu;
    }
}
