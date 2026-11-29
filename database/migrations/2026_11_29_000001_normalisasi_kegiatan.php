<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * POR-03: kegiatan dapat dihitung per jenis baku dan per tanggal. Kolom teks lama (`waktu`, `jenis`) tetap sebagai riwayat asli.
 * Backfill dijalankan `php artisan integrasi:normalisasi-kegiatan` (juga terjadwal harian).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('kegiatans', function (Blueprint $table) {
            $table->date('tanggal_mulai')->nullable()->after('waktu');
            $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
            $table->string('moda', 20)->nullable()->after('tanggal_selesai');
            $table->foreignId('jenis_item_id')->nullable()->after('jenis')->constrained('referensi_item')->nullOnDelete();
            $table->index('tanggal_mulai');
        });

        Schema::table('kode_konsultasis', function (Blueprint $table) {
            $table->foreignId('topik_item_id')->nullable()->after('kode')->constrained('referensi_item')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('kode_konsultasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('topik_item_id');
        });
        Schema::table('kegiatans', function (Blueprint $table) {
            $table->dropIndex(['tanggal_mulai']);
            $table->dropConstrainedForeignId('jenis_item_id');
            $table->dropColumn(['tanggal_mulai', 'tanggal_selesai', 'moda']);
        });
    }
};
