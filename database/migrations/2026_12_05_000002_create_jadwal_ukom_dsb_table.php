<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Salinan baca-saja jadwal uji kompetensi dari Dashboard (GET /api/v1/ukom/jadwal, scope `jadwal-ukom`). Tanpa data pribadi. */
return new class extends Migration
{
    public function up()
    {
        Schema::create('jadwal_ukom_dsb', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dsb_id')->unique();
            $table->string('periode_ref', 64);
            $table->string('nama');
            $table->string('jenis_ujian_kode', 64)->nullable();
            $table->date('batas_daftar')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 20)->default('terjadwal');
            $table->timestamp('diperbarui_pusat_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('jadwal_ukom_dsb');
    }
};
