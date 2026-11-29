<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * POR-02: peserta (absensis) dan konsultasi terhubung ke instansi/jabatan baku (salinan referensi PUSBIN).
 * Kolom teks lama (`instansi`, `jabatan`) tetap sebagai riwayat asli. Backfill: `php artisan integrasi:normalisasi-peserta`.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->foreignId('instansi_item_id')->nullable()->after('instansi')->constrained('referensi_item')->nullOnDelete();
            $table->foreignId('jabatan_item_id')->nullable()->after('jabatan')->constrained('referensi_item')->nullOnDelete();
        });

        Schema::table('konsultasis', function (Blueprint $table) {
            $table->foreignId('instansi_item_id')->nullable()->after('instansi')->constrained('referensi_item')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('konsultasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instansi_item_id');
        });
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jabatan_item_id');
            $table->dropConstrainedForeignId('instansi_item_id');
        });
    }
};
