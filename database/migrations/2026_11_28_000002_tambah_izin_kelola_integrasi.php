<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Izin menu Integrasi (POR-01) untuk instalasi yang sudah berjalan. Tidak diberikan ke role mana pun secara bawaan:
     * Super Admin selalu lolos, role lain diberi lewat menu Kelola Role.
     */
    public function up()
    {
        if (! DB::table('permissions')->where('slug', 'kelola-integrasi')->exists()) {
            DB::table('permissions')->insert([
                'slug' => 'kelola-integrasi', 'label' => 'Kelola Integrasi PUSBIN', 'grup' => 'Administrasi',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        $id = DB::table('permissions')->where('slug', 'kelola-integrasi')->value('id');
        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
