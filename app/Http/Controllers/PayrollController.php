<?php

namespace App\Http\Controllers;

use App\Enums\PayrollStatus;
use App\Enums\Role;
use App\Http\Requests\PayrollRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\ActivityLogger;
use App\Services\PayrollCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payroll::class);

        $user = $request->user();

        // Pegawai: hanya riwayat gajinya sendiri
        if ($user->hasRole(Role::Employee)) {
            return view('payrolls.mine', [
                'employee' => $user->employee,
                'payrolls' => Payroll::query()
                    ->where('employee_id', $user->employee?->id ?? 0)
                    ->latest('period')
                    ->paginate(12),
            ]);
        }

        $period = $this->period($request);
        $search = trim((string) $request->query('q'));

        $base = fn () => Payroll::query()
            ->whereDate('period', $period->toDateString())
            ->when($request->filled('department'), fn (Builder $query) => $query->whereHas('employee',
                fn (Builder $query) => $query->where('department_id', $request->integer('department'))));

        $payrolls = $base()
            ->with('employee.department', 'employee.position')
            ->when($search !== '', fn (Builder $query) => $query->whereHas('employee', fn (Builder $query) => $query
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->join('employees', 'employees.id', '=', 'payrolls.employee_id')
            ->select('payrolls.*')
            ->orderBy('employees.full_name')
            ->paginate(15)
            ->withQueryString();

        $missing = Employee::active()
            ->where('join_date', '<=', $period->copy()->endOfMonth()->toDateString())
            ->whereDoesntHave('payrolls', fn (Builder $query) => $query->whereDate('period', $period->toDateString()))
            ->count();

        return view('payrolls.index', [
            'payrolls' => $payrolls,
            'period' => $period,
            'summary' => [
                'count' => $base()->count(),
                'total' => (float) $base()->sum('total'),
                'paid' => $base()->where('status', PayrollStatus::Paid)->count(),
                'draft' => $base()->where('status', PayrollStatus::Draft)->count(),
                'missing' => $missing,
            ],
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'statuses' => PayrollStatus::options(),
        ]);
    }

    /**
     * Buat draft gaji untuk semua pegawai aktif yang belum punya data gaji pada periode tersebut.
     */
    public function generate(Request $request, PayrollCalculator $calculator): RedirectResponse
    {
        Gate::authorize('manage', Payroll::class);

        $request->validate(['period' => ['required', 'date_format:Y-m']], [], ['period' => 'periode']);
        $period = Carbon::createFromFormat('!Y-m', $request->input('period'))->startOfMonth();

        $created = DB::transaction(function () use ($period, $calculator): int {
            $employees = Employee::active()
                ->with('position')
                ->where('join_date', '<=', $period->copy()->endOfMonth()->toDateString())
                ->whereDoesntHave('payrolls', fn (Builder $query) => $query->whereDate('period', $period->toDateString()))
                ->get();

            foreach ($employees as $employee) {
                Payroll::create([
                    ...$calculator->calculate($employee, $period),
                    'employee_id' => $employee->id,
                    'period' => $period,
                    'status' => PayrollStatus::Draft,
                ]);
            }

            return $employees->count();
        });

        if ($created === 0) {
            return back()->with('error', 'Semua pegawai aktif sudah memiliki data gaji untuk periode ini.');
        }

        ActivityLogger::log('create', "Membuat {$created} draft gaji periode {$period->translatedFormat('F Y')}");

        return redirect()->route('payrolls.index', ['period' => $period->format('Y-m')])
            ->with('success', "{$created} draft gaji periode {$period->translatedFormat('F Y')} berhasil dibuat.");
    }

    public function update(PayrollRequest $request, Payroll $payroll): RedirectResponse
    {
        $data = $request->validated();
        $data['total'] = $data['basic_salary'] + $data['allowance'] - $data['deduction'];

        if ($data['total'] < 0) {
            return back()->withErrors(['deduction' => 'Potongan tidak boleh melebihi gaji pokok + tunjangan.'])->withInput();
        }

        $payroll->update($data);
        ActivityLogger::log('update', "Memperbarui gaji {$payroll->employee->full_name} periode {$payroll->period->translatedFormat('F Y')}", $payroll);

        return back()->with('success', "Gaji {$payroll->employee->full_name} berhasil diperbarui.");
    }

    public function pay(Payroll $payroll): RedirectResponse
    {
        Gate::authorize('update', $payroll);

        $payroll->update(['status' => PayrollStatus::Paid, 'paid_at' => now()]);
        ActivityLogger::log('update', "Membayar gaji {$payroll->employee->full_name} periode {$payroll->period->translatedFormat('F Y')}", $payroll);

        return back()->with('success', "Gaji {$payroll->employee->full_name} ditandai sudah dibayar.");
    }

    public function payAll(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Payroll::class);

        $request->validate(['period' => ['required', 'date_format:Y-m']]);
        $period = Carbon::createFromFormat('!Y-m', $request->input('period'))->startOfMonth();

        $count = Payroll::query()
            ->whereDate('period', $period->toDateString())
            ->where('status', PayrollStatus::Draft)
            ->update(['status' => PayrollStatus::Paid->value, 'paid_at' => now()]);

        if ($count === 0) {
            return back()->with('error', 'Tidak ada draft gaji yang perlu dibayar pada periode ini.');
        }

        ActivityLogger::log('update', "Membayar {$count} gaji periode {$period->translatedFormat('F Y')}");

        return back()->with('success', "{$count} gaji periode {$period->translatedFormat('F Y')} ditandai sudah dibayar.");
    }

    public function destroy(Payroll $payroll): RedirectResponse
    {
        Gate::authorize('delete', $payroll);

        $payroll->delete();
        ActivityLogger::log('delete', "Menghapus draft gaji {$payroll->employee->full_name} periode {$payroll->period->translatedFormat('F Y')}");

        return back()->with('success', 'Draft gaji berhasil dihapus.');
    }

    private function period(Request $request): Carbon
    {
        $value = (string) $request->query('period');

        if (preg_match('/^\d{4}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('!Y-m', $value)->startOfMonth();
        }

        return today()->startOfMonth();
    }
}
