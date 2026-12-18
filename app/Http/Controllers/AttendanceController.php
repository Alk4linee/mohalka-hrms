<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Http\Requests\AttendanceRequest;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $user = $request->user();
        [$from, $to] = $this->period($request);
        $tab = $request->query('tab') === 'rekap' && ! $user->hasRole(Role::Employee) ? 'rekap' : 'daftar';
        $search = trim((string) $request->query('q'));

        $employeeScope = fn (Builder $query) => $this->scopeEmployees($query, $user)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%")))
            ->when($request->filled('department') && $user->hasRole(Role::Admin, Role::Hrd),
                fn (Builder $query) => $query->where('department_id', $request->integer('department')));

        $attendanceQuery = fn () => Attendance::query()
            ->whereHas('employee', $employeeScope)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()]);

        $counts = $attendanceQuery()->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $data = [
            'tab' => $tab,
            'from' => $from,
            'to' => $to,
            'summary' => collect(AttendanceStatus::cases())->map(fn (AttendanceStatus $status) => [
                'status' => $status,
                'count' => (int) ($counts[$status->value] ?? 0),
            ]),
            'statuses' => AttendanceStatus::options(),
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'canManage' => $user->can('manage', Attendance::class),
            'todayAttendance' => $user->employee?->attendances()->whereDate('date', today()->toDateString())->first(),
            'canClockIn' => $user->can('clockIn', Attendance::class),
            'employees' => $user->can('manage', Attendance::class)
                ? Employee::active()->orderBy('full_name')->get(['id', 'full_name', 'nip'])
                : collect(),
        ];

        if ($tab === 'rekap') {
            $employees = Employee::query()
                ->where($employeeScope)
                ->with('department')
                ->orderBy('full_name')
                ->paginate(15)
                ->withQueryString();

            $recapRows = Attendance::query()
                ->whereIn('employee_id', $employees->pluck('id'))
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->toBase()
                ->selectRaw('employee_id, status, count(*) as aggregate')
                ->groupBy('employee_id', 'status')
                ->get()
                ->groupBy('employee_id');

            return view('attendances.index', [...$data, 'employeesRecap' => $employees, 'recapRows' => $recapRows]);
        }

        $attendances = $attendanceQuery()
            ->with('employee.department')
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->orderByDesc('date')
            ->orderBy('employee_id')
            ->paginate(15)
            ->withQueryString();

        return view('attendances.index', [...$data, 'attendances' => $attendances]);
    }

    public function store(AttendanceRequest $request): RedirectResponse
    {
        $attendance = Attendance::create($request->validated());
        $attendance->load('employee');
        ActivityLogger::log('create', "Menambahkan kehadiran {$attendance->employee->full_name} tanggal {$attendance->date->translatedFormat('d M Y')}", $attendance);

        return back()->with('success', 'Data kehadiran berhasil ditambahkan.');
    }

    public function update(AttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $attendance->update($request->validated());
        ActivityLogger::log('update', "Memperbarui kehadiran {$attendance->employee->full_name} tanggal {$attendance->date->translatedFormat('d M Y')}", $attendance);

        return back()->with('success', 'Data kehadiran berhasil diperbarui.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        Gate::authorize('delete', $attendance);

        $attendance->delete();
        ActivityLogger::log('delete', "Menghapus kehadiran {$attendance->employee->full_name} tanggal {$attendance->date->translatedFormat('d M Y')}");

        return back()->with('success', 'Data kehadiran berhasil dihapus.');
    }

    /**
     * Absen masuk mandiri. Terlambat jika lewat jam masuk + toleransi.
     */
    public function clockIn(Request $request): RedirectResponse
    {
        Gate::authorize('clockIn', Attendance::class);

        $employee = $request->user()->employee;

        if (today()->isWeekend()) {
            return back()->with('error', 'Hari ini bukan hari kerja.');
        }

        if ($employee->attendances()->whereDate('date', today()->toDateString())->exists()) {
            return back()->with('error', 'Kehadiran Anda hari ini sudah tercatat.');
        }

        $limit = Carbon::parse(config('hrms.work_start'))->addMinutes((int) config('hrms.late_tolerance_minutes'));
        $status = now()->gt($limit) ? AttendanceStatus::Late : AttendanceStatus::Present;

        $attendance = $employee->attendances()->create([
            'date' => today(),
            'check_in' => now()->format('H:i:s'),
            'status' => $status,
            'note' => 'Absen mandiri',
        ]);
        ActivityLogger::log('create', "{$employee->full_name} absen masuk pukul ".now()->format('H:i'), $attendance);

        return back()->with('success', 'Absen masuk tercatat pukul '.now()->format('H:i').($status === AttendanceStatus::Late ? ' (terlambat).' : '. Selamat bekerja!'));
    }

    public function clockOut(Request $request): RedirectResponse
    {
        Gate::authorize('clockIn', Attendance::class);

        $employee = $request->user()->employee;
        $attendance = $employee->attendances()->whereDate('date', today()->toDateString())->first();

        if (! $attendance?->check_in) {
            return back()->with('error', 'Anda belum absen masuk hari ini.');
        }

        if ($attendance->check_out) {
            return back()->with('error', 'Absen pulang hari ini sudah tercatat.');
        }

        $attendance->update(['check_out' => now()->format('H:i:s')]);
        ActivityLogger::log('update', "{$employee->full_name} absen pulang pukul ".now()->format('H:i'), $attendance);

        return back()->with('success', 'Absen pulang tercatat pukul '.now()->format('H:i').'. Terima kasih!');
    }

    /**
     * Batasi pegawai sesuai role: Pegawai = dirinya, Manager = departemennya, Admin/HRD = semua.
     *
     * @param  Builder<Employee>  $query
     * @return Builder<Employee>
     */
    private function scopeEmployees(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Employee => $query->where('employees.id', $user->employee?->id ?? 0),
            Role::Manager => $query->where('department_id', $user->employee?->department_id ?? 0),
            default => $query,
        };
    }

    /**
     * Periode filter; bawaan: awal bulan ini sampai hari ini.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        try {
            $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : today()->startOfMonth();
            $to = $request->filled('to') ? Carbon::parse($request->query('to'))->startOfDay() : today();
        } catch (\Throwable) {
            [$from, $to] = [today()->startOfMonth(), today()];
        }

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }
}
