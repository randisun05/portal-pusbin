<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Temuan E2E T-16: peserta yang mencentang "Jabatan saya bukan jabatan fungsional" dicatat, agar teks jabatannya
 * tidak masuk antrean peta / usulan `referensi-usulan` jenis jabatan-fungsional (di luar referensi JF).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->boolean('jabatan_bukan_jf')->default(false)->after('jabatan_item_id');
        });
    }

    public function down()
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn('jabatan_bukan_jf');
        });
    }
};
