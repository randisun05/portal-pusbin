<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pengaturan sistem yang diatur dari konsol (draf paket v2 DSB-08; sama dengan tabel DSB-04). */
return new class extends Migration
{
    public function up()
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->text('nilai')->nullable();
            $table->string('tipe', 20)->default('teks');
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->timestamps();
        });

        DB::table('pengaturan')->insert([
            'kunci' => 'integrasi.log_retensi_hari', 'nilai' => '90', 'tipe' => 'angka',
            'keterangan' => 'Lama penyimpanan log panggilan API dan outbox terkirim (hari)',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('pengaturan');
    }
};
