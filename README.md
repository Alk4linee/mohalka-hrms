# Mohalka HRMS — Sistem Manajemen Pegawai Mohalka Company

Aplikasi web internal untuk mengelola administrasi sumber daya manusia Mohalka Company: data pegawai, departemen, jabatan, kehadiran, cuti, kontrak, penggajian, laporan, dan pengguna dengan hak akses berbasis role.

Desain antarmuka mengusung konsep **Milky Liquid Glass**: panel kaca transparan bernuansa navy dan putih susu.

---

## Teknologi

| Teknologi | Versi | Fungsi |
|---|---|---|
| Laravel | 13.x | Backend framework (MVC) |
| PHP | 8.5 (dari Laravel Herd) | Bahasa pemrograman |
| Blade | — | Template engine |
| Tailwind CSS | 4.x | Styling |
| Alpine.js | 3.x | Interaksi frontend (modal, dropdown, tabs, toast) |
| Chart.js | 4.x | Grafik dashboard |
| Lucide | 1.x | Ikon |
| Vite | 8.x | Bundling aset |
| dompdf | 3.x | Export PDF |
| OpenSpout | 5.x | Export Excel (.xlsx) |
| Pest | 5.x | Pengujian otomatis |
| SQLite / MySQL | — | Database |

---

## Kebutuhan

- Windows dengan **Laravel Herd** (sudah termasuk PHP 8.5 dan Composer)
- **Node.js** versi LTS beserta npm
- Visual Studio Code
- (Opsional) MySQL. Secara bawaan aplikasi memakai **SQLite**, jadi tidak perlu server database.

---

## Instalasi

Jalankan perintah berikut di terminal VS Code, di dalam folder `C:\Users\<nama>\Herd`.

```bash
# 1. Masuk ke folder proyek
cd mohalka-hrms

# 2. Pasang dependensi PHP dan JavaScript
composer install
npm install

# 3. Siapkan konfigurasi (lewati jika file .env sudah ada)
copy .env.example .env
php artisan key:generate

# 4. Buat tabel dan isi data demo
php artisan migrate:fresh --seed

# 5. Hubungkan folder upload (foto pegawai & logo)
php artisan storage:link

# 6. Jalankan Vite (biarkan terminal ini tetap terbuka)
npm run dev
```

Buka **http://mohalka-hrms.test** di browser. Herd otomatis menyajikan semua folder di dalam folder `Herd`.

### Pengaturan `.env` yang disarankan

```env
APP_NAME="Mohalka HRMS"
APP_URL=http://mohalka-hrms.test
APP_LOCALE=id
APP_FAKER_LOCALE=id_ID
```

### Beralih ke MySQL (opsional)

1. Buat database kosong bernama `mohalka_hrms` di MySQL (misalnya lewat XAMPP, Laragon, atau Herd Pro).
2. Ubah `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=mohalka_hrms
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan `php artisan migrate:fresh --seed`.

Semua query tanggal ditulis agar hasilnya sama di SQLite maupun MySQL.

---

## Akun Demo

> Hanya untuk pengembangan. **Kata sandi semua akun: `password`**

| Role | Email | Nama | Catatan |
|---|---|---|---|
| Administrator | `admin@mohalka.test` | Administrator Sistem | Akses penuh |
| HRD | `hrd@mohalka.test` | Rina Kusumawati | Manajer SDM |
| HRD | `hrd2@mohalka.test` | Dimas Prasetyo | Staf HRD |
| Manager | `manager@mohalka.test` | Bagus Wicaksono | Departemen Teknologi Informasi |
| Manager | `manager.keuangan@mohalka.test` | Sari Anggraini | Departemen Keuangan |
| Manager | `manager.pemasaran@mohalka.test` | Yoga Pratama | Departemen Pemasaran |
| Pegawai | `pegawai@mohalka.test` | Fajar Nugroho | Software Engineer (TI) |
| Pegawai (nonaktif) | `lina.marlina@mohalka.test` | Lina Marlina | Untuk menguji penolakan login |

Akun pegawai lain mengikuti pola `nama.belakang@mohalka.test`. Daftar lengkapnya ada di menu **Pengguna** (login sebagai Admin).

### Data demo

- 5 departemen dan 16 jabatan
- 22 pegawai (3 di antaranya nonaktif), masing-masing dengan riwayat kontrak
- Kehadiran hari kerja selama 6 bulan terakhir, sampai kemarin. Hari ini sengaja dibiarkan kosong supaya fitur absen mandiri bisa dicoba.
- 14 pengajuan cuti (menunggu, disetujui, dan ditolak) beserta notifikasinya
- Penggajian 3 bulan terakhir (2 bulan sudah dibayar, bulan berjalan masih draft)
- 3 kontrak yang segera berakhir (7, 14, dan 30 hari lagi) beserta notifikasi pengingatnya

---

## Hak Akses

| Fitur | Admin | HRD | Manager | Pegawai |
|---|:-:|:-:|:-:|:-:|
| Dashboard | Perusahaan | Perusahaan | Departemennya | Pribadi |
| Pegawai | ✔ kelola | ✔ kelola | 👁 departemennya | 👁 profil sendiri |
| Departemen & Jabatan | ✔ | ✔ | — | — |
| Kehadiran | ✔ kelola | ✔ kelola | 👁 departemennya | Absen mandiri + riwayat sendiri |
| Cuti | ✔ putuskan semua | ✔ putuskan semua | ✔ putuskan departemennya | Ajukan & batalkan milik sendiri |
| Kontrak | ✔ | ✔ | — | — |
| Penggajian | ✔ kelola | ✔ kelola | — | 👁 gaji sendiri |
| Laporan | ✔ 5 jenis | ✔ 5 jenis | 3 jenis, departemennya | — |
| Pengguna, Log Aktivitas, Pengaturan | ✔ | — | — | — |

Hak akses dijaga di **backend**, bukan cuma dengan menyembunyikan menu:
- Middleware `role:` membatasi route.
- **Policy** (`app/Policies`) membatasi setiap tindakan, misalnya Manager hanya bisa menyetujui cuti dari departemennya sendiri, dan tidak ada yang boleh memutuskan cutinya sendiri.
- Akses langsung lewat URL yang tidak diizinkan menghasilkan halaman **403 Akses Ditolak**.

---

## Fitur Utama

- **Autentikasi**: login, logout, "Ingat saya", tampilkan/sembunyikan kata sandi, batas 5 kali percobaan, lupa & reset kata sandi, dan penolakan akun nonaktif (termasuk saat sesi masih berjalan).
- **Dashboard**: semua angka dari database dengan animated counter, 3 grafik (kehadiran bulanan, komposisi status, pegawai per departemen), progress bar kehadiran, pegawai terbaru, serta tab notifikasi dan aktivitas.
- **Pegawai**: CRUD lengkap, upload foto dengan pratinjau, pencarian langsung, filter, sorting, pagination, profil dengan tab (Profil, Kehadiran, Cuti, Kontrak, Gaji), dan pembuatan akun login sekaligus. Hapus berupa arsip (soft delete).
- **Kehadiran**: absen masuk/pulang mandiri (terlambat jika lewat 08:05), daftar dan rekap per pegawai, serta pengelolaan oleh HRD.
- **Cuti**: pengajuan dengan hitungan hari kerja otomatis, cek bentrok tanggal, kuota cuti tahunan 12 hari, persetujuan/penolakan dengan catatan, dan notifikasi dua arah. Cuti yang disetujui otomatis tercatat di kehadiran.
- **Kontrak**: CRUD, satu kontrak aktif per pegawai, dan pengingat kontrak yang akan berakhir.
- **Penggajian**: generate draft per bulan, edit draft, bayar satu per satu atau sekaligus, dan slip gaji.
- **Laporan**: 5 jenis laporan dengan filter, **export Excel (.xlsx)** dan **PDF** berkop perusahaan.
- **Notifikasi**: lonceng di navbar dan halaman pusat notifikasi.
- **Log Aktivitas**: jejak semua tindakan pengguna.
- **Pengaturan**: profil dan logo perusahaan (dipakai di sidebar, login, dan laporan), pengaturan akun, foto, dan ganti kata sandi.

---

## Perintah Berguna

```bash
npm run dev                          # Mode pengembangan (wajib saat membuka aplikasi)
npm run build                        # Build aset untuk produksi
php artisan migrate:fresh --seed     # Reset database + data demo
php artisan test                     # Jalankan pengujian otomatis
php artisan hrms:contract-reminders  # Kirim pengingat kontrak secara manual
php artisan schedule:work            # Jalankan penjadwal (pengingat kontrak harian 07.00)
php artisan route:list --except-vendor
```

### Aturan yang bisa diubah

Semua ada di `config/hrms.php`: jam masuk, toleransi terlambat, kuota cuti tahunan, tunjangan per level, persentase BPJS, dan denda keterlambatan.

### Email reset kata sandi

Secara bawaan `MAIL_MAILER=log`, jadi email tidak benar-benar dikirim. Tautan reset kata sandi bisa dilihat di `storage/logs/laravel.log`. Untuk mengirim email sungguhan, isi konfigurasi SMTP di `.env`.

---

## Struktur Folder Penting

```
app/
├── Casts/DateOnly.php              # Kolom tanggal tanpa jam (konsisten SQLite/MySQL)
├── Console/Commands/               # Perintah pengingat kontrak
├── Enums/                          # Role, status, jenis cuti, dll. (label + warna badge)
├── Http/
│   ├── Controllers/                # Satu controller per modul
│   ├── Middleware/                 # EnsureUserHasRole, EnsureUserIsActive
│   └── Requests/                   # Validasi backend (Form Request)
├── Models/                         # Eloquent + relasi
├── Notifications/                  # Notifikasi database (cuti, kontrak)
├── Policies/                       # Otorisasi per tindakan
├── Services/                       # Dashboard, cuti, gaji, laporan & export, log aktivitas
└── Support/Navigation.php          # Menu sidebar sesuai role
config/hrms.php                     # Aturan kepegawaian
database/
├── migrations/
├── factories/
└── seeders/                        # Data demo Mohalka Company
lang/id/                            # Pesan validasi Bahasa Indonesia
resources/
├── css/app.css                     # Design token + utilitas glass
├── js/app.js                       # Alpine, Chart.js, Lucide, toast, sidebar
└── views/
    ├── components/                 # Komponen Blade reusable
    └── <modul>/                    # Halaman per modul
tests/Feature/                      # Pengujian otomatis (Pest)
```

### Komponen Blade

`x-layouts.app`, `x-layouts.guest`, `x-sidebar`, `x-navbar`, `x-breadcrumb`, `x-page-header`, `x-stat-card`, `x-button`, `x-badge`, `x-avatar`, `x-modal`, `x-confirm-delete`, `x-dropdown`, `x-dropdown-link`, `x-toast`, `x-progress-bar`, `x-empty-state`, `x-search-input`, `x-filter-select`, `x-sort-link`, `x-form.input`, `x-form.password`, `x-form.select`, `x-form.textarea`, ditambah tampilan pagination kustom.

---

## Pengujian

```bash
php artisan test
```

Pengujian memakai database SQLite di memori yang diisi data demo, sehingga **tidak mengubah database pengembangan**. Cakupannya:

- Login, logout, kata sandi salah, akun nonaktif, dan hashing kata sandi
- Hak akses 18 kombinasi role × halaman, termasuk batasan Manager dan Pegawai
- CRUD pegawai: tambah + akun, NIP/email duplikat, jabatan tidak sesuai departemen, arsip, larangan untuk Manager
- Alur cuti: pengajuan + notifikasi, cuti bentrok, persetujuan Manager, larangan lintas departemen, alasan wajib saat menolak
- Absen masuk terlambat dan absen pulang
- Generate gaji dan perhitungan total
- Export laporan Excel dan PDF beserta hak aksesnya

---

## Pemecahan Masalah

| Masalah | Solusi |
|---|---|
| Tampilan polos tanpa gaya | Pastikan `npm run dev` sedang berjalan, lalu refresh dengan `Ctrl + F5` |
| `npm` error "running scripts is disabled" | `Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned` |
| "Found another Vite dev process" | Vite sudah berjalan di terminal lain. Pakai yang itu atau hentikan dengan `Ctrl + C` |
| Foto/logo tidak tampil | Jalankan `php artisan storage:link` |
| Halaman `.test` tidak terbuka | Pastikan aplikasi Herd berjalan dan folder proyek ada di dalam folder `Herd` |
| Data berantakan setelah uji coba | `php artisan migrate:fresh --seed` |

---

© Mohalka Company · Mohalka HRMS. Dokumen dan data demo bersifat fiktif untuk keperluan pengembangan.
