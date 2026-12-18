<?php

/*
 * Aturan kepegawaian Mohalka Company.
 */
return [
    // Jam masuk kantor; absen setelah jam ini + toleransi dicatat "Terlambat"
    'work_start' => '08:00',
    'late_tolerance_minutes' => 5,

    // Jatah cuti tahunan per pegawai (hari kerja)
    'annual_leave_quota' => 12,

    // Komponen gaji (Rupiah)
    'base_allowance' => 1500000,
    'level_allowance' => [
        'direktur' => 5000000,
        'manager' => 3000000,
        'supervisor' => 1500000,
        'staff' => 0,
    ],
    'bpjs_rate' => 0.04,
    'late_penalty' => 50000,
];
