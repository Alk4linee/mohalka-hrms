<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Role;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestSubmitted;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveAndAttendanceSeeder extends Seeder
{
    /**
     * Pengajuan cuti dan kehadiran hari kerja sejak awal bulan, 5 bulan lalu, sampai kemarin.
     * Hari cuti yang disetujui otomatis tercatat sebagai izin/sakit di kehadiran.
     */
    public function run(): void
    {
        mt_srand(2026);

        $employees = Employee::with('user')->active()->get();
        $hrd = User::where('role', Role::Hrd)->first();
        $leaveDays = $this->seedLeaveRequests($employees, $hrd);

        $periodStart = today()->startOfMonth()->subMonths(5);
        $rows = [];
        $now = now();

        foreach ($employees as $employee) {
            $date = $employee->join_date->gt($periodStart) ? $employee->join_date->copy() : $periodStart->copy();

            // Sampai kemarin saja; hari ini dibiarkan kosong agar absen mandiri bisa dicoba
            for (; $date->lt(today()); $date->addDay()) {
                if ($date->isWeekend()) {
                    continue;
                }

                $rows[] = $this->attendanceRow($employee->id, $date, $leaveDays[$employee->id][$date->toDateString()] ?? null, $now);

                if (count($rows) >= 500) {
                    DB::table('attendances')->insert($rows);
                    $rows = [];
                }
            }
        }

        if ($rows !== []) {
            DB::table('attendances')->insert($rows);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Employee>  $employees
     * @return array<int, array<string, LeaveType>> [employee_id => [tanggal => jenis cuti]] untuk cuti yang disetujui
     */
    private function seedLeaveRequests($employees, ?User $hrd): array
    {
        $byEmail = $employees->keyBy(fn (Employee $employee) => $employee->email);
        $today = today();

        // [email, jenis, mulai (hari dari hari ini), lama hari kerja, status, alasan]
        $requests = [
            ['pegawai@mohalka.test', LeaveType::Annual, -70, 3, LeaveStatus::Approved, 'Acara pernikahan saudara di luar kota.'],
            ['pegawai@mohalka.test', LeaveType::Sick, -20, 2, LeaveStatus::Approved, 'Demam dan perlu istirahat sesuai surat dokter.'],
            ['pegawai@mohalka.test', LeaveType::Annual, 10, 2, LeaveStatus::Pending, 'Keperluan keluarga.'],
            ['intan.permatasari@mohalka.test', LeaveType::Annual, -45, 5, LeaveStatus::Approved, 'Liburan keluarga.'],
            ['dewi.lestari@mohalka.test', LeaveType::Important, -30, 1, LeaveStatus::Approved, 'Mengurus dokumen kependudukan.'],
            ['andi.saputra@mohalka.test', LeaveType::Annual, 14, 4, LeaveStatus::Pending, 'Mudik ke kampung halaman.'],
            ['nadia.safitri@mohalka.test', LeaveType::Annual, -100, 2, LeaveStatus::Rejected, 'Liburan akhir pekan panjang.'],
            ['agus.setiawan@mohalka.test', LeaveType::Sick, -8, 3, LeaveStatus::Approved, 'Rawat jalan pasca operasi kecil.'],
            ['siti.rahmawati@mohalka.test', LeaveType::Maternity, -130, 20, LeaveStatus::Approved, 'Cuti melahirkan anak pertama.'],
            ['bayu.kurniawan@mohalka.test', LeaveType::Annual, 7, 3, LeaveStatus::Pending, 'Menghadiri wisuda adik.'],
            ['teguh.santoso@mohalka.test', LeaveType::Unpaid, -55, 5, LeaveStatus::Approved, 'Mengikuti pelatihan sertifikasi di luar kantor.'],
            ['rudi.hartono@mohalka.test', LeaveType::Annual, -15, 2, LeaveStatus::Approved, 'Keperluan keluarga.'],
            ['rizky.hidayat@mohalka.test', LeaveType::Important, -3, 1, LeaveStatus::Rejected, 'Bertepatan dengan jadwal maintenance server.'],
            ['wulan.sari@mohalka.test', LeaveType::Annual, 21, 2, LeaveStatus::Pending, 'Acara keluarga.'],
        ];

        $approvedDays = [];

        foreach ($requests as [$email, $type, $startOffset, $workDays, $status, $reason]) {
            $employee = $byEmail->get($email);

            if (! $employee) {
                continue;
            }

            $dates = $this->workingDays($today->copy()->addDays($startOffset), $workDays);
            $decided = $status !== LeaveStatus::Pending;

            $leaveRequest = LeaveRequest::create([
                'employee_id' => $employee->id,
                'leave_type' => $type,
                'start_date' => $dates[0],
                'end_date' => end($dates),
                'days' => $workDays,
                'reason' => $reason,
                'status' => $status,
                'approved_by' => $decided ? $hrd?->id : null,
                'approved_at' => $decided ? $dates[0]->copy()->subDays(3)->setTime(10, 0) : null,
                'approval_note' => match ($status) {
                    LeaveStatus::Approved => 'Disetujui. Pastikan pekerjaan sudah didelegasikan.',
                    LeaveStatus::Rejected => 'Ditolak karena bertepatan dengan kebutuhan operasional.',
                    default => null,
                },
            ]);

            if ($status === LeaveStatus::Pending) {
                $leaveRequest->setRelation('employee', $employee);
                $approvers = User::query()
                    ->where('role', Role::Hrd)
                    ->orWhere(fn ($query) => $query->where('role', Role::Manager)
                        ->whereHas('employee', fn ($query) => $query->where('department_id', $employee->department_id)))
                    ->get();

                foreach ($approvers as $approver) {
                    $approver->notify(new LeaveRequestSubmitted($leaveRequest));
                }
            }

            if ($status === LeaveStatus::Approved) {
                foreach ($dates as $date) {
                    $approvedDays[$employee->id][$date->toDateString()] = $type;
                }
            }
        }

        return $approvedDays;
    }

    /**
     * @return array<int, Carbon>
     */
    private function workingDays(Carbon $start, int $count): array
    {
        $dates = [];

        for ($date = $start->copy(); count($dates) < $count; $date->addDay()) {
            if ($date->isWeekday()) {
                $dates[] = $date->copy();
            }
        }

        return $dates;
    }

    /**
     * @return array<string, mixed>
     */
    private function attendanceRow(int $employeeId, Carbon $date, ?LeaveType $leave, Carbon $now): array
    {
        $status = match (true) {
            $leave === LeaveType::Sick => AttendanceStatus::Sick,
            $leave !== null => AttendanceStatus::Permission,
            default => $this->randomStatus(),
        };

        [$checkIn, $checkOut] = match ($status) {
            AttendanceStatus::Present => [sprintf('07:%02d:00', mt_rand(30, 59)), sprintf('%02d:%02d:00', mt_rand(16, 17), mt_rand(0, 59))],
            AttendanceStatus::Late => [sprintf('08:%02d:00', mt_rand(10, 55)), sprintf('17:%02d:00', mt_rand(0, 59))],
            default => [null, null],
        };

        return [
            'employee_id' => $employeeId,
            'date' => $date->toDateString(),
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'status' => $status->value,
            'note' => match ($status) {
                AttendanceStatus::Sick => 'Sakit',
                AttendanceStatus::Permission => $leave ? 'Cuti disetujui' : 'Izin keperluan pribadi',
                AttendanceStatus::Absent => 'Tanpa keterangan',
                default => null,
            },
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function randomStatus(): AttendanceStatus
    {
        $roll = mt_rand(1, 100);

        return match (true) {
            $roll <= 82 => AttendanceStatus::Present,
            $roll <= 91 => AttendanceStatus::Late,
            $roll <= 94 => AttendanceStatus::Permission,
            $roll <= 97 => AttendanceStatus::Sick,
            default => AttendanceStatus::Absent,
        };
    }
}
