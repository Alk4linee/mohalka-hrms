<?php

namespace Database\Seeders;

use App\Enums\PayrollStatus;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\PayrollCalculator;
use Illuminate\Database\Seeder;

class PayrollSeeder extends Seeder
{
    /**
     * Penggajian 3 bulan terakhir. Dua bulan sebelumnya sudah dibayar, bulan berjalan masih draft.
     */
    public function run(PayrollCalculator $calculator): void
    {
        $employees = Employee::with('position')->active()->get();

        for ($monthsAgo = 2; $monthsAgo >= 0; $monthsAgo--) {
            $period = today()->startOfMonth()->subMonths($monthsAgo);

            foreach ($employees as $employee) {
                if ($employee->join_date->gt($period->copy()->endOfMonth())) {
                    continue;
                }

                $isPaid = $monthsAgo > 0;

                Payroll::create([
                    ...$calculator->calculate($employee, $period),
                    'employee_id' => $employee->id,
                    'period' => $period,
                    'status' => $isPaid ? PayrollStatus::Paid : PayrollStatus::Draft,
                    'paid_at' => $isPaid ? $period->copy()->setDay(25)->setTime(9, 0) : null,
                ]);
            }
        }
    }
}
