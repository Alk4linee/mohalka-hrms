<?php

namespace App\Services\Reports;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Menyusun data laporan dalam bentuk netral (kolom + baris) yang dipakai
 * bersama oleh pratinjau di layar, export Excel, dan export PDF.
 */
class ReportService
{
    /**
     * Jenis laporan dan role yang boleh mengaksesnya.
     *
     * @return array<string, array{label: string, icon: string, description: string, usesPeriod: bool}>
     */
    public function typesFor(User $user): array
    {
        $types = [
            'pegawai' => ['label' => 'Data Pegawai', 'icon' => 'users', 'description' => 'Seluruh data kepegawaian', 'usesPeriod' => false],
            'departemen' => ['label' => 'Data Departemen', 'icon' => 'building-2', 'description' => 'Jabatan dan jumlah pegawai', 'usesPeriod' => false],
            'kehadiran' => ['label' => 'Rekap Kehadiran', 'icon' => 'calendar-check', 'description' => 'Rekap per pegawai dalam periode', 'usesPeriod' => true],
            'cuti' => ['label' => 'Rekap Cuti', 'icon' => 'plane', 'description' => 'Pengajuan cuti dalam periode', 'usesPeriod' => true],
            'penggajian' => ['label' => 'Rekap Penggajian', 'icon' => 'wallet', 'description' => 'Gaji per periode bulan', 'usesPeriod' => true],
        ];

        // Informasi gaji dan data seluruh departemen tidak untuk Manager
        if ($user->hasRole(Role::Manager)) {
            unset($types['penggajian'], $types['departemen']);
        }

        return $types;
    }

    /**
     * @param  array{from: Carbon, to: Carbon, department_id: int|null, status: string|null}  $filters
     */
    public function build(string $type, array $filters, User $user): ReportData
    {
        // Manager selalu dibatasi ke departemennya sendiri
        if ($user->hasRole(Role::Manager)) {
            $filters['department_id'] = $user->employee?->department_id ?? 0;
        }

        $departmentName = $filters['department_id']
            ? Department::withTrashed()->find($filters['department_id'])?->name
            : null;

        $report = match ($type) {
            'pegawai' => $this->employees($filters),
            'departemen' => $this->departments($filters),
            'kehadiran' => $this->attendance($filters),
            'cuti' => $this->leaves($filters),
            'penggajian' => $this->payroll($filters),
        };

        $report->scope = $departmentName ? "Departemen {$departmentName}" : 'Seluruh departemen';
        $report->generatedBy = $user->name;
        $report->companyName = (string) Setting::get('company_name');
        $report->companyAddress = (string) Setting::get('company_address');

        return $report;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function employees(array $filters): ReportData
    {
        $employees = Employee::query()
            ->with(['department', 'position'])
            ->when($filters['department_id'], fn (Builder $query, $id) => $query->where('department_id', $id))
            ->when($filters['status'] === 'aktif', fn (Builder $query) => $query->where('is_active', true))
            ->when($filters['status'] === 'nonaktif', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('full_name')
            ->get();

        return new ReportData(
            title: 'Laporan Data Pegawai',
            period: 'Per '.today()->translatedFormat('d F Y'),
            columns: [
                ['label' => 'No', 'type' => 'number', 'width' => 6],
                ['label' => 'NIP', 'type' => 'text', 'width' => 14],
                ['label' => 'Nama Lengkap', 'type' => 'text', 'width' => 26],
                ['label' => 'L/P', 'type' => 'text', 'width' => 6],
                ['label' => 'Departemen', 'type' => 'text', 'width' => 22],
                ['label' => 'Jabatan', 'type' => 'text', 'width' => 24],
                ['label' => 'Status Kepegawaian', 'type' => 'text', 'width' => 18],
                ['label' => 'Pendidikan', 'type' => 'text', 'width' => 14],
                ['label' => 'Tgl Bergabung', 'type' => 'date', 'width' => 14],
                ['label' => 'Aktif', 'type' => 'text', 'width' => 10],
            ],
            rows: $employees->values()->map(fn (Employee $employee, int $index) => [
                $index + 1,
                $employee->nip,
                $employee->full_name,
                $employee->gender->value,
                $employee->department->name,
                $employee->position->name,
                $employee->employment_status->label(),
                $employee->education->label(),
                $employee->join_date->format('d/m/Y'),
                $employee->is_active ? 'Aktif' : 'Nonaktif',
            ])->all(),
            summary: [
                'Total pegawai' => $employees->count(),
                'Aktif' => $employees->where('is_active', true)->count(),
                'Nonaktif' => $employees->where('is_active', false)->count(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function departments(array $filters): ReportData
    {
        $departments = Department::query()
            ->withCount([
                'positions',
                'employees as active_count' => fn (Builder $query) => $query->where('is_active', true),
                'employees as inactive_count' => fn (Builder $query) => $query->where('is_active', false),
            ])
            ->when($filters['department_id'], fn (Builder $query, $id) => $query->whereKey($id))
            ->orderBy('name')
            ->get();

        return new ReportData(
            title: 'Laporan Data Departemen',
            period: 'Per '.today()->translatedFormat('d F Y'),
            columns: [
                ['label' => 'No', 'type' => 'number', 'width' => 6],
                ['label' => 'Kode', 'type' => 'text', 'width' => 8],
                ['label' => 'Departemen', 'type' => 'text', 'width' => 26],
                ['label' => 'Jabatan', 'type' => 'number', 'width' => 10],
                ['label' => 'Pegawai Aktif', 'type' => 'number', 'width' => 14],
                ['label' => 'Pegawai Nonaktif', 'type' => 'number', 'width' => 16],
                ['label' => 'Deskripsi', 'type' => 'text', 'width' => 60],
            ],
            rows: $departments->values()->map(fn (Department $department, int $index) => [
                $index + 1,
                $department->code,
                $department->name,
                $department->positions_count,
                $department->active_count,
                $department->inactive_count,
                (string) $department->description,
            ])->all(),
            summary: [
                'Total departemen' => $departments->count(),
                'Total pegawai aktif' => $departments->sum('active_count'),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function attendance(array $filters): ReportData
    {
        $employees = Employee::query()
            ->with('department')
            ->when($filters['department_id'], fn (Builder $query, $id) => $query->where('department_id', $id))
            ->when($filters['status'] !== 'nonaktif', fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('full_name')
            ->get();

        $counts = Attendance::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('date', [$filters['from']->toDateString(), $filters['to']->toDateString()])
            ->toBase()
            ->selectRaw('employee_id, status, count(*) as aggregate')
            ->groupBy('employee_id', 'status')
            ->get()
            ->groupBy('employee_id');

        $statusColumns = array_map(fn (AttendanceStatus $status) => ['label' => $status->label(), 'type' => 'number', 'width' => 12], AttendanceStatus::cases());
        $grand = array_fill_keys(array_map(fn (AttendanceStatus $status) => $status->value, AttendanceStatus::cases()), 0);

        $rows = $employees->values()->map(function (Employee $employee, int $index) use ($counts, &$grand) {
            $byStatus = $counts->get($employee->id, collect())->pluck('aggregate', 'status');
            $values = [];

            foreach (AttendanceStatus::cases() as $status) {
                $value = (int) ($byStatus[$status->value] ?? 0);
                $values[] = $value;
                $grand[$status->value] += $value;
            }

            $total = array_sum($values);
            $present = $values[0] + $values[1];

            return [
                $index + 1,
                $employee->nip,
                $employee->full_name,
                $employee->department->name,
                ...$values,
                $total,
                $total > 0 ? round($present / $total * 100, 1) : 0,
            ];
        })->all();

        $grandTotal = array_sum($grand);

        return new ReportData(
            title: 'Laporan Rekap Kehadiran',
            period: $this->periodLabel($filters),
            columns: [
                ['label' => 'No', 'type' => 'number', 'width' => 6],
                ['label' => 'NIP', 'type' => 'text', 'width' => 14],
                ['label' => 'Nama Pegawai', 'type' => 'text', 'width' => 26],
                ['label' => 'Departemen', 'type' => 'text', 'width' => 22],
                ...$statusColumns,
                ['label' => 'Total Hari', 'type' => 'number', 'width' => 11],
                ['label' => '% Kehadiran', 'type' => 'percent', 'width' => 13],
            ],
            rows: $rows,
            summary: [
                'Jumlah pegawai' => $employees->count(),
                'Total catatan' => $grandTotal,
                'Rata-rata kehadiran' => ($grandTotal > 0
                    ? round(($grand[AttendanceStatus::Present->value] + $grand[AttendanceStatus::Late->value]) / $grandTotal * 100, 1)
                    : 0).'%',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function leaves(array $filters): ReportData
    {
        $leaves = LeaveRequest::query()
            ->with(['employee.department', 'approver'])
            ->whereHas('employee', fn (Builder $query) => $query
                ->when($filters['department_id'], fn (Builder $query, $id) => $query->where('department_id', $id)))
            ->where('start_date', '<=', $filters['to']->toDateString())
            ->where('end_date', '>=', $filters['from']->toDateString())
            ->when($filters['status'] && ! in_array($filters['status'], ['aktif', 'nonaktif'], true),
                fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderBy('start_date')
            ->get();

        return new ReportData(
            title: 'Laporan Rekap Cuti',
            period: $this->periodLabel($filters),
            columns: [
                ['label' => 'No', 'type' => 'number', 'width' => 6],
                ['label' => 'Nama Pegawai', 'type' => 'text', 'width' => 24],
                ['label' => 'Departemen', 'type' => 'text', 'width' => 22],
                ['label' => 'Jenis Cuti', 'type' => 'text', 'width' => 22],
                ['label' => 'Mulai', 'type' => 'date', 'width' => 12],
                ['label' => 'Selesai', 'type' => 'date', 'width' => 12],
                ['label' => 'Hari Kerja', 'type' => 'number', 'width' => 11],
                ['label' => 'Status', 'type' => 'text', 'width' => 12],
                ['label' => 'Diputuskan Oleh', 'type' => 'text', 'width' => 22],
                ['label' => 'Alasan', 'type' => 'text', 'width' => 40],
            ],
            rows: $leaves->values()->map(fn (LeaveRequest $leave, int $index) => [
                $index + 1,
                $leave->employee->full_name,
                $leave->employee->department->name,
                $leave->leave_type->label(),
                $leave->start_date->format('d/m/Y'),
                $leave->end_date->format('d/m/Y'),
                $leave->days,
                $leave->status->label(),
                $leave->approver?->name ?? '-',
                $leave->reason,
            ])->all(),
            summary: [
                'Jumlah pengajuan' => $leaves->count(),
                'Total hari disetujui' => $leaves->where('status', \App\Enums\LeaveStatus::Approved)->sum('days'),
                'Menunggu' => $leaves->where('status', \App\Enums\LeaveStatus::Pending)->count(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function payroll(array $filters): ReportData
    {
        $payrolls = Payroll::query()
            ->with('employee.department')
            ->whereHas('employee', fn (Builder $query) => $query
                ->when($filters['department_id'], fn (Builder $query, $id) => $query->where('department_id', $id)))
            ->whereBetween('period', [$filters['from']->copy()->startOfMonth()->toDateString(), $filters['to']->copy()->endOfMonth()->toDateString()])
            ->when(in_array($filters['status'], ['draft', 'dibayar'], true), fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderBy('period')
            ->get()
            ->sortBy(fn (Payroll $payroll) => $payroll->period->format('Y-m').$payroll->employee->full_name)
            ->values();

        return new ReportData(
            title: 'Laporan Rekap Penggajian',
            period: $this->periodLabel($filters, monthly: true),
            columns: [
                ['label' => 'No', 'type' => 'number', 'width' => 6],
                ['label' => 'Periode', 'type' => 'text', 'width' => 14],
                ['label' => 'NIP', 'type' => 'text', 'width' => 14],
                ['label' => 'Nama Pegawai', 'type' => 'text', 'width' => 24],
                ['label' => 'Departemen', 'type' => 'text', 'width' => 22],
                ['label' => 'Gaji Pokok', 'type' => 'money', 'width' => 16],
                ['label' => 'Tunjangan', 'type' => 'money', 'width' => 15],
                ['label' => 'Potongan', 'type' => 'money', 'width' => 15],
                ['label' => 'Total', 'type' => 'money', 'width' => 16],
                ['label' => 'Status', 'type' => 'text', 'width' => 11],
            ],
            rows: $payrolls->map(fn (Payroll $payroll, int $index) => [
                $index + 1,
                $payroll->period->translatedFormat('M Y'),
                $payroll->employee->nip,
                $payroll->employee->full_name,
                $payroll->employee->department->name,
                (float) $payroll->basic_salary,
                (float) $payroll->allowance,
                (float) $payroll->deduction,
                (float) $payroll->total,
                $payroll->status->label(),
            ])->all(),
            summary: [
                'Jumlah slip' => $payrolls->count(),
                'Total gaji pokok' => 'Rp '.number_format($payrolls->sum(fn ($p) => (float) $p->basic_salary), 0, ',', '.'),
                'Total dibayarkan' => 'Rp '.number_format($payrolls->sum(fn ($p) => (float) $p->total), 0, ',', '.'),
            ],
            totals: [
                5 => $payrolls->sum(fn ($p) => (float) $p->basic_salary),
                6 => $payrolls->sum(fn ($p) => (float) $p->allowance),
                7 => $payrolls->sum(fn ($p) => (float) $p->deduction),
                8 => $payrolls->sum(fn ($p) => (float) $p->total),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function periodLabel(array $filters, bool $monthly = false): string
    {
        if ($monthly) {
            $from = $filters['from']->translatedFormat('F Y');
            $to = $filters['to']->translatedFormat('F Y');

            return $from === $to ? "Periode {$from}" : "Periode {$from} – {$to}";
        }

        return 'Periode '.$filters['from']->translatedFormat('d F Y').' – '.$filters['to']->translatedFormat('d F Y');
    }
}
