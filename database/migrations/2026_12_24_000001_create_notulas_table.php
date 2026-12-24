<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Notula kegiatan (satu per kegiatan) dan notula rapat internal (tanpa kegiatan), beserta izin "Kelola Notula" untuk peran Admin. */
    public function up()
    {
        Schema::create('notulas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            // Hanya untuk rapat internal; notula kegiatan memakai nama, waktu, dan presensi kegiatannya.
            $table->string('judul')->nullable();
            $table->dateTime('waktu')->nullable();
            $table->text('peserta')->nullable();
            $table->string('tempat')->nullable();
            $table->string('pimpinan')->nullable();
            $table->string('notulis')->nullable();
            $table->longText('isi')->nullable();
            $table->json('tindak_lanjut')->nullable();
            $table->boolean('tampil_publik')->default(false);
            $table->timestamp('disahkan_pada')->nullable();
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $id = DB::table('permissions')->where('slug', 'manage-notula')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'slug' => 'manage-notula', 'label' => 'Kelola Notula', 'grup' => 'Operasional',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        $admin = DB::table('roles')->where('name', \App\Models\Role::ADMIN)->value('id');
        if ($admin) {
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $id, 'role_id' => $admin]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('notulas');

        $id = DB::table('permissions')->where('slug', 'manage-notula')->value('id');
        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
