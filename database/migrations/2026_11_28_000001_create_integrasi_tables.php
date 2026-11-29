<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paket Integrasi (INTEGRASI.md A7, draf skema paket v2 DSB-08). Nama tabel dan kolom dikunci oleh DSB;
 * perubahan berikutnya hanya berupa penambahan kolom. Semua kolom pilihan berupa string, bukan enum (A4).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('api_connections', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('base_url', 255);
            $table->text('token')->nullable();                       // terenkripsi (cast encrypted)
            $table->unsignedSmallInteger('timeout')->default(15);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_called_at')->nullable();
            $table->unsignedSmallInteger('last_status')->nullable(); // 0 = tidak terhubung
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('api_request_logs', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 3)->default('in');
            $table->unsignedBigInteger('api_client_id')->nullable(); // POR tidak punya api_clients: tanpa FK
            $table->foreignId('api_connection_id')->nullable()->constrained('api_connections')->nullOnDelete();
            $table->string('method', 10);
            $table->string('path', 255);
            $table->string('route_name', 100)->nullable();
            $table->unsignedSmallInteger('status');
            $table->string('ip', 45)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['api_client_id', 'created_at']);
            $table->index(['direction', 'created_at']);
        });

        Schema::create('integrasi_dataset', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('kelas_sumber', 255);
            $table->boolean('aktif')->default(false);
            $table->string('jadwal_cron', 60)->nullable();
            $table->unsignedSmallInteger('ukuran_batch')->default(500);
            $table->string('kursor', 255)->nullable();
            $table->timestamp('terakhir_berhasil_pada')->nullable();
            $table->string('terakhir_galat', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('integrasi_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('dataset', 60)->index();
            $table->string('idempotency_key', 150)->unique();
            $table->json('payload');
            $table->unsignedInteger('jumlah_item');
            $table->string('status', 20)->index();
            $table->unsignedSmallInteger('percobaan')->default(0);
            $table->timestamp('jadwal_berikut')->nullable()->index();
            $table->unsignedInteger('diterima')->nullable();
            $table->unsignedInteger('ditolak')->nullable();
            $table->text('galat_terakhir')->nullable();
            $table->timestamp('terkirim_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('referensi_jenis', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('nama', 150);
            $table->string('sumber', 20)->default('internal');
            $table->unsignedBigInteger('versi_data')->default(0);
            $table->timestamp('disinkron_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('referensi_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_id')->constrained('referensi_jenis')->cascadeOnDelete();
            $table->string('kode', 64);
            $table->string('nama', 255);
            $table->boolean('aktif')->default(true);
            $table->string('induk_kode', 64)->nullable();
            $table->string('diganti_oleh_kode', 64)->nullable();
            $table->json('atribut')->nullable();
            $table->timestamp('diperbarui_pusat_pada')->nullable();
            $table->timestamps();
            $table->unique(['jenis_id', 'kode']);
            $table->index(['jenis_id', 'aktif']);
        });

        Schema::create('referensi_alias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_id')->constrained('referensi_jenis')->cascadeOnDelete();
            $table->string('teks_normal', 255);
            $table->string('kode', 64);
            $table->timestamps();
            $table->unique(['jenis_id', 'teks_normal']);
        });

        Schema::create('referensi_peta_lokal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_id')->constrained('referensi_jenis')->cascadeOnDelete();
            $table->string('nilai_lokal', 255);
            $table->string('nilai_normal', 255);
            $table->foreignId('referensi_item_id')->nullable()->constrained('referensi_item')->nullOnDelete();
            $table->string('status', 20)->default('menunggu');
            $table->unsignedInteger('jumlah_kemunculan')->default(1);
            $table->timestamp('diusulkan_pada')->nullable();
            $table->timestamps();
            $table->unique(['jenis_id', 'nilai_normal']);
        });
    }

    public function down()
    {
        foreach (['referensi_peta_lokal', 'referensi_alias', 'referensi_item', 'referensi_jenis', 'integrasi_outbox', 'integrasi_dataset', 'api_request_logs', 'api_connections'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
