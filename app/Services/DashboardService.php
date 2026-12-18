<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Contract;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * Jatah cuti tahunan per pegawai (hari).
     */
    public const ANNUAL_LEAVE_QUOTA = 12; // nilai bawaan; yang dipakai: config('hrms.annual_leave_quota')

    /**
     * Data dashboard untuk Administrator, HRD, dan Manager.
     * Manager hanya melihat pegawai di departemennya sendiri.
     *
     * @return array<string, mixed>
     */
    public function forManagement(User $user): array
    {
        $departmentId = $user->hasRole(Role::Manager) ? $user->employee?->department_id : null;
        $isScoped = $user->hasRole(Role::Manager);

        $employees = fn (): Builder => Employee::query()
            ->when($isScoped, fn (Builder $query) => $query->where('department_id', $departmentId));

        $employeeIds = $employees()->pluck('id');

        return [
            'scopeLabel' => $isScoped
                ? 'Departemen '.($user->employee?->department?->name ?? '-')
                : 'Seluruh Mohalka Company',
            'stats' => [
                'total' => $employees()->count(),
                'active' => $employees()->where('is_active', true)->count(),
                'inactive' => $employees()->where('is_active', false)->count(),
                'departments' => $isScoped ? 1 : Department::count(),
                'new' => $employees()->where('join_date', '>=', today()->subDays(30)->toDateString())->count(),
            ],
            'attendanceThisMonth' => $this->attendanceSummary(
                Attendance::query()
                    ->whereIn('employee_id', $employeeIds)
                    ->whereBetween('date', [today()->startOfMonth()->toDateString(), today()->toDateString()])
            ),
            'charts' => [
                'perDepartment' => $this->employeesPerDepartment($isScoped ? $departmentId : null),
                'monthlyAttendance' => $this->monthlyAttendance($employeeIds->all()),
                'composition' => $this->employmentComposition($employees()),
            ],
            'latestEmployees' => $employees()
                ->with(['department', 'position'])
                ->latest('join_date')
                ->limit(5)
                ->get(),
            'activities' => ActivityLog::query()
                ->with('user')
                ->when($isScoped, fn (Builder $query) => $query->where('user_id', $user->id))
                ->latest()
                ->limit(6)
                ->get(),
            'alerts' => $this->alerts($employeeIds->all()),
        ];
    }

    /**
     * Data dashboard pribadi untuk role Pegawai.
     *
     * @return array<string, mixed>
     */
    public function forEmployee(User $user): array
    {
        $employee = $user->employee?->load(['department', 'position', 'activeContract']);

        if (! $employee) {
            return ['employee' => null];
        }

        $annualLeaveUsed = (int) $employee->leaveRequests()
            ->where('leave_type', LeaveType::Annual)
            ->where('status', LeaveStatus::Approved)
            ->whereYear('start_date', today()->year)
            ->sum('days');

        return [
            'employee' => $employee,
            'attendanceThisMonth' => $this->attendanceSummary(
                $employee->attendances()->whereBetween('date', [today()->startOfMonth()->toDateString(), today()->toDateString()])
            ),
            'monthlyAttendance' => $this->monthlyAttendance([$employee->id]),
            'leave' => [
                'quota' => (int) config('hrms.annual_leave_quota', self::ANNUAL_LEAVE_QUOTA),
                'used' => $annualLeaveUsed,
                'remaining' => max(0, (int) config('hrms.annual_leave_quota', self::ANNUAL_LEAVE_QUOTA) - $annualLeaveUsed),
                'pending' => $employee->leaveRequests()->where('status', LeaveStatus::Pending)->count(),
            ],
            'latestPayroll' => $employee->payrolls()->latest('period')->first(),
            'recentLeaves' => $employee->leaveRequests()->latest()->limit(4)->get(),
        ];
    }

    /**
     * Jumlah dan persentase per status kehadiran.
     *
     * @param  Builder<Attendance>|\Illuminate\Database\Eloquent\Relations\HasMany<Attendance, Employee>  $query
     * @return array{total: int, items: array<int, array{label: string, tone: string, count: int, percent: float}>, presentRate: float}
     */
    private function attendanceSummary($query): array
    {
        $counts = $query->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $total = (int) $counts->sum();
        $items = [];

        foreach (AttendanceStatus::cases() as $status) {
            $count = (int) ($counts[$status->value] ?? 0);
            $items[] = [
                'label' => $status->label(),
                'tone' => $status->tone(),
                'count' => $count,
                'percent' => $total > 0 ? round($count / $total * 100, 1) : 0.0,
            ];
        }

        $present = (int) (($counts[AttendanceStatus::Present->value] ?? 0) + ($counts[AttendanceStatus::Late->value] ?? 0));

        return [
            'total' => $total,
            'items' => $items,
            'presentRate' => $total > 0 ? round($present / $total * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function employeesPerDepartment(?int $departmentId): array
    {
        $departments = Department::query()
            ->when($departmentId, fn (Builder $query) => $query->whereKey($departmentId))
            ->withCount(['employees' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return [
            'labels' => $departments->pluck('name')->all(),
            'data' => $departments->pluck('employees_count')->all(),
        ];
    }

    /**
     * Kehadiran 6 bulan terakhir: hadir (termasuk terlambat) vs tidak hadir (izin, sakit, alpa).
     * Dihitung di PHP agar sama di SQLite maupun MySQL.
     *
     * @param  array<int, int>  $employeeIds
     * @return array{labels: array<int, string>, present: array<int, int>, absent: array<int, int>}
     */
    private function monthlyAttendance(array $employeeIds): array
    {
        $start = today()->startOfMonth()->subMonths(5);
        $presentStatuses = [AttendanceStatus::Present, AttendanceStatus::Late];

        $rows = Attendance::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('date', [$start->toDateString(), today()->toDateString()])
            ->get(['date', 'status'])
            ->groupBy(fn (Attendance $attendance): string => $attendance->date->format('Y-m'));

        $result = ['labels' => [], 'present' => [], 'absent' => []];

        for ($month = $start->copy(); $month <= today(); $month->addMonth()) {
            $monthRows = $rows->get($month->format('Y-m'), collect());
            $present = $monthRows->filter(fn (Attendance $row): bool => in_array($row->status, $presentStatuses, true))->count();

            $result['labels'][] = $month->translatedFormat('M Y');
            $result['present'][] = $present;
            $result['absent'][] = $monthRows->count() - $present;
        }

        return $result;
    }

    /**
     * @param  Builder<Employee>  $employees
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function employmentComposition(Builder $employees): array
    {
        $counts = $employees->where('is_active', true)
            ->toBase()
            ->selectRaw('employment_status, count(*) as aggregate')
            ->groupBy('employment_status')
            ->pluck('aggregate', 'employment_status');

        $labels = [];
        $data = [];

        foreach (EmploymentStatus::cases() as $status) {
            $labels[] = $status->label();
            $data[] = (int) ($counts[$status->value] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Notifikasi penting: cuti menunggu persetujuan dan kontrak yang segera berakhir.
     *
     * @param  array<int, int>  $employeeIds
     * @return array<int, array{icon: string, tone: string, title: string, description: string}>
     */
    private function alerts(array $employeeIds): array
    {
        $alerts = [];

        $pendingLeaves = LeaveRequest::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('status', LeaveStatus::Pending)
            ->count();

        if ($pendingLeaves > 0) {
            $alerts[] = [
                'icon' => 'clock',
                'tone' => 'amber',
                'title' => "{$pendingLeaves} pengajuan cuti menunggu",
                'description' => 'Perlu ditinjau dan diberi keputusan.',
            ];
        }

        $endingContracts = Contract::query()
            ->with('employee')
            ->whereIn('employee_id', $employeeIds)
            ->endingWithin(30)
            ->orderBy('end_date')
            ->get();

        foreach ($endingContracts as $contract) {
            $daysLeft = (int) today()->diffInDays($contract->end_date);
            $alerts[] = [
                'icon' => 'file-warning',
                'tone' => $daysLeft <= 7 ? 'red' : 'blue',
                'title' => "Kontrak {$contract->employee->full_name} berakhir",
                'description' => $contract->end_date->translatedFormat('d F Y')." ({$daysLeft} hari lagi)",
            ];
        }

        return $alerts;
    }

    /**
     * Sapaan sesuai jam.
     */
    public function greeting(?Carbon $time = null): string
    {
        $hour = ($time ?? now())->hour;

        return match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
