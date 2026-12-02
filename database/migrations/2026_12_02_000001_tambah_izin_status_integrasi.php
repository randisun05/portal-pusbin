<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Konsep v2 G5: halaman "Status Integrasi" untuk admin biasa (konsol "Lanjutan" tetap kelola-integrasi). */
    public function up()
    {
        $id = DB::table('permissions')->where('slug', 'lihat-status-integrasi')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'slug' => 'lihat-status-integrasi', 'label' => 'Status Integrasi & Pemetaan Data', 'grup' => 'Administrasi',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        $admin = DB::table('roles')->where('name', \App\Models\Role::ADMIN)->value('id');
        if ($admin) {
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $id, 'role_id' => $admin]);
        }
    }

    public function down()
    {
        $id = DB::table('permissions')->where('slug', 'lihat-status-integrasi')->value('id');
        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
