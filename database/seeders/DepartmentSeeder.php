<?php

namespace Database\Seeders;

use App\Enums\PositionLevel;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * 5 departemen Mohalka Company beserta jabatannya.
     */
    public function run(): void
    {
        $departments = [
            ['SDM', 'Sumber Daya Manusia', 'Mengelola rekrutmen, pengembangan, administrasi, dan kesejahteraan pegawai.', [
                ['Manajer SDM', PositionLevel::Manager, 'Memimpin strategi dan kebijakan sumber daya manusia.'],
                ['Staf HRD', PositionLevel::Staff, 'Mengelola administrasi kepegawaian, kehadiran, dan cuti.'],
                ['Staf Rekrutmen', PositionLevel::Staff, 'Menjalankan proses seleksi dan penerimaan pegawai baru.'],
            ]],
            ['TI', 'Teknologi Informasi', 'Mengembangkan dan memelihara sistem informasi serta infrastruktur teknologi perusahaan.', [
                ['Manajer TI', PositionLevel::Manager, 'Memimpin pengembangan sistem dan tata kelola TI.'],
                ['Supervisor Infrastruktur', PositionLevel::Supervisor, 'Mengawasi jaringan, server, dan perangkat kerja.'],
                ['Software Engineer', PositionLevel::Staff, 'Merancang dan membangun aplikasi internal perusahaan.'],
                ['IT Support', PositionLevel::Staff, 'Menangani kendala perangkat keras, perangkat lunak, dan jaringan pengguna.'],
            ]],
            ['KEU', 'Keuangan', 'Mengelola anggaran, pencatatan akuntansi, perpajakan, dan penggajian.', [
                ['Manajer Keuangan', PositionLevel::Manager, 'Memimpin perencanaan dan pengendalian keuangan perusahaan.'],
                ['Akuntan', PositionLevel::Staff, 'Menyusun laporan keuangan dan rekonsiliasi transaksi.'],
                ['Staf Pajak', PositionLevel::Staff, 'Mengelola kewajiban dan pelaporan pajak perusahaan.'],
            ]],
            ['MKT', 'Pemasaran', 'Menyusun strategi pemasaran, promosi, dan penjualan produk Mohalka Company.', [
                ['Manajer Pemasaran', PositionLevel::Manager, 'Memimpin strategi pemasaran dan pencapaian target penjualan.'],
                ['Digital Marketing', PositionLevel::Staff, 'Mengelola kampanye digital dan media sosial.'],
                ['Sales Executive', PositionLevel::Staff, 'Menjalin hubungan dengan klien dan mencapai target penjualan.'],
            ]],
            ['OPS', 'Operasional', 'Menjamin kelancaran operasional harian, logistik, dan fasilitas kantor.', [
                ['Supervisor Operasional', PositionLevel::Supervisor, 'Mengawasi kegiatan operasional harian.'],
                ['Staf Operasional', PositionLevel::Staff, 'Menjalankan kegiatan operasional dan administrasi umum.'],
                ['Staf Logistik', PositionLevel::Staff, 'Mengelola pengadaan, gudang, dan distribusi barang.'],
            ]],
        ];

        foreach ($departments as [$code, $name, $description, $positions]) {
            $department = Department::create(compact('code', 'name', 'description'));

            foreach ($positions as [$positionName, $level, $positionDescription]) {
                $department->positions()->create([
                    'name' => $positionName,
                    'level' => $level,
                    'description' => $positionDescription,
                ]);
            }
        }
    }
}
