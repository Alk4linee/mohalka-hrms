<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\Education;
use App\Enums\EmploymentStatus;
use App\Enums\PositionLevel;
use App\Models\Employee;
use Illuminate\Support\Carbon;

class PayrollCalculator
{
    /**
     * Hitung komponen gaji pegawai untuk satu periode (bulan).
     *
     * @return array{basic_salary: int, allowance: int, deduction: int, total: int, note: string|null}
     */
    public function calculate(Employee $employee, Carbon $period): array
    {
        $basic = $this->basicSalary($employee);
        $allowance = (int) config('hrms.base_allowance')
            + (int) (config('hrms.level_allowance')[$employee->position->level->value] ?? 0);

        $lateCount = $employee->attendances()
            ->where('status', AttendanceStatus::Late)
            ->whereBetween('date', [$period->copy()->startOfMonth()->toDateString(), $period->copy()->endOfMonth()->toDateString()])
            ->count();

        $deduction = (int) round($basic * (float) config('hrms.bpjs_rate'))
            + $lateCount * (int) config('hrms.late_penalty');

        return [
            'basic_salary' => $basic,
            'allowance' => $allowance,
            'deduction' => $deduction,
            'total' => $basic + $allowance - $deduction,
            'note' => $lateCount > 0 ? "Potongan keterlambatan {$lateCount}x" : null,
        ];
    }

    public function basicSalary(Employee $employee): int
    {
        if ($employee->employment_status === EmploymentStatus::Intern) {
            return 3000000;
        }

        return match ($employee->position->level) {
            PositionLevel::Director => 30000000,
            PositionLevel::Manager => 18000000,
            PositionLevel::Supervisor => 11000000,
            PositionLevel::Staff => match ($employee->education) {
                Education::S3, Education::S2 => 9500000,
                Education::S1 => 8000000,
                Education::D3 => 6500000,
                Education::Sma => 5200000,
            },
        };
    }
}
