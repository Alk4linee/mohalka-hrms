<?php

namespace Database\Seeders;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\Education;
use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Enums\Role;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class EmployeeSeeder extends Seeder
{
    /**
     * Kata sandi semua akun demo (khusus pengembangan).
     */
    public const DEMO_PASSWORD = 'password';

    /**
     * 1 Administrator, 2 HRD, 3 Manager, 17 Pegawai, lengkap dengan kontrak.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Administrator Sistem',
            'email' => 'admin@mohalka.test',
            'password' => self::DEMO_PASSWORD,
            'role' => Role::Admin,
            'email_verified_at' => now(),
        ]);

        $today = today();

        // [nama, gender, jabatan, role, email, tgl bergabung, status, pendidikan, aktif, kota lahir, tgl lahir]
        $people = [
            ['Rina Kusumawati', 'P', 'Manajer SDM', Role::Hrd, 'hrd@mohalka.test', '2019-03-04', 'tetap', 's2', true, 'Yogyakarta', '1986-05-12'],
            ['Dimas Prasetyo', 'L', 'Staf HRD', Role::Hrd, 'hrd2@mohalka.test', '2021-07-12', 'tetap', 's1', true, 'Sleman', '1994-09-23'],
            ['Bagus Wicaksono', 'L', 'Manajer TI', Role::Manager, 'manager@mohalka.test', '2018-01-15', 'tetap', 's2', true, 'Semarang', '1984-02-08'],
            ['Sari Anggraini', 'P', 'Manajer Keuangan', Role::Manager, 'manager.keuangan@mohalka.test', '2019-09-02', 'tetap', 's1', true, 'Solo', '1987-11-30'],
            ['Yoga Pratama', 'L', 'Manajer Pemasaran', Role::Manager, 'manager.pemasaran@mohalka.test', '2020-02-10', 'tetap', 's1', true, 'Bandung', '1989-06-17'],
            ['Fajar Nugroho', 'L', 'Software Engineer', Role::Employee, 'pegawai@mohalka.test', '2023-08-01', 'kontrak', 's1', true, 'Klaten', '1998-03-14'],
            ['Intan Permatasari', 'P', 'Software Engineer', Role::Employee, 'intan.permatasari@mohalka.test', '2022-04-18', 'tetap', 's1', true, 'Magelang', '1996-12-02'],
            ['Rizky Hidayat', 'L', 'IT Support', Role::Employee, 'rizky.hidayat@mohalka.test', '2024-11-04', 'kontrak', 'd3', true, 'Bantul', '2000-07-21'],
            ['Dewi Lestari', 'P', 'Supervisor Infrastruktur', Role::Employee, 'dewi.lestari@mohalka.test', '2020-06-15', 'tetap', 's1', true, 'Purworejo', '1991-04-05'],
            ['Andi Saputra', 'L', 'Akuntan', Role::Employee, 'andi.saputra@mohalka.test', '2021-01-11', 'tetap', 's1', true, 'Kebumen', '1993-08-19'],
            ['Putri Maharani', 'P', 'Staf Pajak', Role::Employee, 'putri.maharani@mohalka.test', $today->copy()->subDays(20)->toDateString(), 'percobaan', 's1', true, 'Wonosobo', '2001-01-27'],
            ['Hendra Gunawan', 'L', 'Akuntan', Role::Employee, 'hendra.gunawan@mohalka.test', '2022-10-03', 'kontrak', 's1', false, 'Cilacap', '1995-10-10'],
            ['Nadia Safitri', 'P', 'Digital Marketing', Role::Employee, 'nadia.safitri@mohalka.test', '2023-03-06', 'kontrak', 's1', true, 'Jakarta', '1997-05-29'],
            ['Agus Setiawan', 'L', 'Sales Executive', Role::Employee, 'agus.setiawan@mohalka.test', '2019-05-20', 'tetap', 'sma', true, 'Gunungkidul', '1990-12-15'],
            ['Maya Puspita', 'P', 'Sales Executive', Role::Employee, 'maya.puspita@mohalka.test', $today->copy()->subDays(12)->toDateString(), 'magang', 'd3', true, 'Kulon Progo', '2003-02-11'],
            ['Rudi Hartono', 'L', 'Supervisor Operasional', Role::Employee, 'rudi.hartono@mohalka.test', '2017-08-14', 'tetap', 'd3', true, 'Surabaya', '1985-09-03'],
            ['Siti Rahmawati', 'P', 'Staf Operasional', Role::Employee, 'siti.rahmawati@mohalka.test', '2021-12-01', 'kontrak', 'sma', true, 'Temanggung', '1996-06-06'],
            ['Bayu Kurniawan', 'L', 'Staf Logistik', Role::Employee, 'bayu.kurniawan@mohalka.test', '2022-07-25', 'kontrak', 'sma', true, 'Boyolali', '1997-01-18'],
            ['Lina Marlina', 'P', 'Staf Operasional', Role::Employee, 'lina.marlina@mohalka.test', '2020-03-09', 'tetap', 'sma', false, 'Tasikmalaya', '1992-03-22'],
            ['Teguh Santoso', 'L', 'Staf Rekrutmen', Role::Employee, 'teguh.santoso@mohalka.test', '2024-02-12', 'kontrak', 's1', true, 'Pati', '1999-11-08'],
            ['Wulan Sari', 'P', 'IT Support', Role::Employee, 'wulan.sari@mohalka.test', '2025-12-01', 'kontrak', 'd3', true, 'Sleman', '2002-08-30'],
            ['Eko Purnomo', 'L', 'Akuntan', Role::Employee, 'eko.purnomo@mohalka.test', '2018-04-02', 'tetap', 's1', false, 'Madiun', '1983-07-25'],
        ];

        // Kontrak PKWT aktif yang akan segera berakhir (untuk demo pengingat kontrak)
        $contractEndsInDays = [
            'rizky.hidayat@mohalka.test' => 7,
            'wulan.sari@mohalka.test' => 14,
            'nadia.safitri@mohalka.test' => 30,
        ];

        $positions = Position::all()->keyBy('name');
        $sequencePerYear = [];
        $contractSequence = 0;

        foreach ($people as [$name, $gender, $positionName, $role, $email, $joinDate, $status, $education, $isActive, $birthPlace, $birthDate]) {
            $position = $positions[$positionName];
            $joinDate = Carbon::parse($joinDate);
            $employmentStatus = EmploymentStatus::from($status);
            $contractType = match ($employmentStatus) {
                EmploymentStatus::Permanent => ContractType::Pkwtt,
                EmploymentStatus::Intern => ContractType::Internship,
                default => ContractType::Pkwt,
            };

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => self::DEMO_PASSWORD,
                'role' => $role,
                'is_active' => $isActive,
                'email_verified_at' => now(),
            ]);

            $year = $joinDate->year;
            $sequencePerYear[$year] = ($sequencePerYear[$year] ?? 0) + 1;

            $employee = Employee::create([
                'user_id' => $user->id,
                'nip' => sprintf('MHK%d%03d', $year, $sequencePerYear[$year]),
                'full_name' => $name,
                'gender' => Gender::from($gender),
                'birth_place' => $birthPlace,
                'birth_date' => $birthDate,
                'address' => 'Jl. '.fake()->streetName().' No. '.fake()->numberBetween(1, 120).', '.$birthPlace,
                'phone' => '08'.fake()->numerify('##########'),
                'email' => $email,
                'department_id' => $position->department_id,
                'position_id' => $position->id,
                'join_date' => $joinDate,
                'employment_status' => $employmentStatus,
                'contract_type' => $contractType,
                'education' => Education::from($education),
                'is_active' => $isActive,
            ]);

            $this->createContracts($employee, $contractEndsInDays[$email] ?? null, $contractSequence);
        }
    }

    /**
     * Buat riwayat kontrak sesuai status kepegawaian.
     */
    private function createContracts(Employee $employee, ?int $endsInDays, int &$sequence): void
    {
        $today = today();
        $join = $employee->join_date->copy();
        $make = function (ContractType $type, Carbon $start, ?Carbon $end, ContractStatus $status, ?string $note = null) use ($employee, &$sequence): void {
            $sequence++;
            Contract::create([
                'employee_id' => $employee->id,
                'contract_number' => sprintf('MHK/%s/%d/%03d', Str::upper($type->value), $start->year, $sequence),
                'contract_type' => $type,
                'start_date' => $start,
                'end_date' => $end,
                'status' => $status,
                'note' => $note,
            ]);
        };

        if (! $employee->is_active) {
            $end = $today->copy()->subMonths(2)->endOfMonth();
            $make($employee->contract_type, $join, $end, ContractStatus::Terminated, 'Pegawai mengundurkan diri.');

            return;
        }

        switch ($employee->employment_status) {
            case EmploymentStatus::Permanent:
                $make(ContractType::Pkwtt, $join, null, ContractStatus::Active, 'Pegawai tetap.');
                break;

            case EmploymentStatus::Probation:
                $make(ContractType::Pkwt, $join, $join->copy()->addMonths(3), ContractStatus::Active, 'Masa percobaan 3 bulan.');
                break;

            case EmploymentStatus::Intern:
                $make(ContractType::Internship, $join, $join->copy()->addMonths(6), ContractStatus::Active, 'Program magang 6 bulan.');
                break;

            default:
                $end = $endsInDays !== null
                    ? $today->copy()->addDays($endsInDays)
                    : $today->copy()->addMonths(fake()->numberBetween(3, 10));
                $start = $end->copy()->subYear()->addDay();

                if ($start->lt($join)) {
                    $start = $join->copy();
                } else {
                    $make(ContractType::Pkwt, $join, $start->copy()->subDay(), ContractStatus::Ended, 'Kontrak sebelumnya, telah diperpanjang.');
                }

                $make(ContractType::Pkwt, $start, $end, ContractStatus::Active);
        }
    }
}
