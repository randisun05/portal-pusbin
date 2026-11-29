<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * POR-04, kontrak survei-kepuasan v2 (DSB openapi 1.5.0): payload kini membawa `skala_maks` dan versi naik
 * (SurveiKepuasan::VERSI_KONTRAK). Kursor dataset dikosongkan agar semua agregat lama dihitung ulang dan dikirim ulang
 * pada `integrasi:kirim` berikutnya; DSB mengisi `nilai_normal` dari kiriman ini.
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('integrasi_dataset')->where('kode', 'survei-kepuasan')->update(['kursor' => null, 'updated_at' => now()]);
    }

    public function down()
    {
        // Tidak perlu: kursor terisi lagi pada kiriman berikutnya.
    }
};
