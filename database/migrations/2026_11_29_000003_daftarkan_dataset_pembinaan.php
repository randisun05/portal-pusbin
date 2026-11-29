<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * POR-04: daftarkan empat dataset layanan pembinaan di integrasi_dataset. Awalnya NONAKTIF (admin mengaktifkan di
 * konsol Integrasi > Dataset Kirim setelah koneksi diuji); jadwal dan ukuran batch dapat diubah dari konsol.
 */
return new class extends Migration
{
    private const DATASET = [
        'kegiatan-pembinaan' => \App\Integrasi\Sumber\KegiatanPembinaan::class,
        'peserta-pembinaan' => \App\Integrasi\Sumber\PesertaPembinaan::class,
        'konsultasi' => \App\Integrasi\Sumber\KonsultasiLayanan::class,
        'survei-kepuasan' => \App\Integrasi\Sumber\SurveiKepuasan::class,
    ];

    public function up()
    {
        foreach (self::DATASET as $kode => $kelas) {
            if (! DB::table('integrasi_dataset')->where('kode', $kode)->exists()) {
                DB::table('integrasi_dataset')->insert([
                    'kode' => $kode, 'kelas_sumber' => $kelas, 'aktif' => false, 'jadwal_cron' => '*/10 * * * *',
                    'ukuran_batch' => 500, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down()
    {
        DB::table('integrasi_dataset')->whereIn('kode', array_keys(self::DATASET))->delete();
    }
};
