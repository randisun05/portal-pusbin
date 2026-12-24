<?php

/*
| Tombol "Sambungkan" di Status Integrasi (App\Services\Pusbin\Sambungan). `kirim` dan `baca` harus sama dengan config
| pusbin.aplikasi.POR di Dashboard.
*/
return [
    'kirim' => ['kegiatan-pembinaan' => 'data kegiatan', 'peserta-pembinaan' => 'data peserta', 'konsultasi' => 'data konsultasi', 'survei-kepuasan' => 'hasil survei'],
    'baca' => ['referensi', 'pembinaan', 'mpph', 'jadwal-ukom', 'jf-ringkas'],
    'acuan' => ['integrasi:normalisasi-kegiatan', 'integrasi:normalisasi-peserta'],
    'ambil' => ['integrasi:sinkron-jadwal-ukom'],
];
