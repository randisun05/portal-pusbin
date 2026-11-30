<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Temuan E2E T-14: batas presensi per alamat IP (peserta satu kantor/wifi acara berbagi IP).
 * Batas ketat (5/menit) tetap berlaku per NIP + kegiatan; lihat RateLimiter `presensi` di RouteServiceProvider.
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('pengaturan')->insertOrIgnore([
            'kunci' => 'presensi.batas_per_ip_menit', 'nilai' => '120', 'tipe' => 'angka',
            'keterangan' => 'Batas kiriman presensi per alamat IP per menit (peserta satu jaringan berbagi IP); per NIP tetap 5/menit',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down()
    {
        DB::table('pengaturan')->where('kunci', 'presensi.batas_per_ip_menit')->delete();
    }
};
