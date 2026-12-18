<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveService
{
    /**
     * Jumlah hari kerja (Senin–Jumat) di antara dua tanggal, inklusif.
     */
    public function workingDays(Carbon $start, Carbon $end): int
    {
        $days = 0;

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if ($date->isWeekday()) {
                $days++;
            }
        }

        return $days;
    }

    /**
     * Hari cuti tahunan yang sudah disetujui atau masih menunggu pada tahun tertentu.
     */
    public function annualLeaveTaken(Employee $employee, int $year, ?int $exceptId = null): int
    {
        return (int) $employee->leaveRequests()
            ->where('leave_type', LeaveType::Annual)
            ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::Pending])
            ->whereYear('start_date', $year)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->sum('days');
    }

    public function hasOverlap(Employee $employee, Carbon $start, Carbon $end, ?int $exceptId = null): bool
    {
        return $employee->leaveRequests()
            ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::Pending])
            ->where('start_date', '<=', $end->toDateString())
            ->where('end_date', '>=', $start->toDateString())
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    /**
     * Setujui/tolak pengajuan. Jika disetujui, hari kerja yang sudah lewat
     * (sampai hari ini) dicatat sebagai Izin/Sakit di kehadiran.
     */
    public function decide(LeaveRequest $leaveRequest, User $approver, LeaveStatus $status, ?string $note): void
    {
        DB::transaction(function () use ($leaveRequest, $approver, $status, $note): void {
            $leaveRequest->update([
                'status' => $status,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'approval_note' => $note,
            ]);

            if ($status !== LeaveStatus::Approved) {
                return;
            }

            $attendanceStatus = $leaveRequest->leave_type === LeaveType::Sick
                ? AttendanceStatus::Sick
                : AttendanceStatus::Permission;
            $lastDate = $leaveRequest->end_date->min(today());

            for ($date = $leaveRequest->start_date->copy(); $date->lte($lastDate); $date->addDay()) {
                if ($date->isWeekend()) {
                    continue;
                }

                Attendance::updateOrCreate(
                    ['employee_id' => $leaveRequest->employee_id, 'date' => $date->toDateString()],
                    ['status' => $attendanceStatus, 'check_in' => null, 'check_out' => null, 'note' => 'Cuti disetujui'],
                );
            }
        });
    }
}
