<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $guarded = ['id'];

    /**
     * Daftar tetap permission yang dikenali sistem, dikelompokkan per modul.
     * Dipakai untuk seeding & untuk membangun form checkbox di admin/role.
     */
    public static function definitions(): array
    {
        return [
            'Konten' => [
                'manage-publikasi' => 'Kelola Publikasi',
                'manage-layanan' => 'Kelola Layanan',
                'manage-kegiatan' => 'Kelola Kegiatan',
                'manage-highlight' => 'Kelola Highlight',
                'manage-comment' => 'Moderasi Komentar',
                'manage-faq' => 'Kelola FAQ',
                'manage-pengetahuan' => 'Kelola Basis Pengetahuan (Chat AI)',
                'manage-chat-ai' => 'Kelola Pengaturan Provider Chat AI',
            ],
            'Organisasi' => [
                'manage-organisasi' => 'Kelola Struktur Organisasi',
                'manage-profil' => 'Kelola Profil Organisasi',
                'manage-misi' => 'Kelola Misi',
                'manage-pesankontak' => 'Kelola Pesan Kontak',
            ],
            'Operasional' => [
                'manage-konsultasi' => 'Kelola Konsultasi',
                'manage-jadwalukom' => 'Kelola Jadwal Ujikom',
                'manage-repository' => 'Kelola Repository',
                'manage-survei' => 'Kelola Survei',
                'manage-absensi' => 'Kelola Absensi',
                'manage-notula' => 'Kelola Notula Kegiatan',
                'manage-formulir' => 'Kelola Formulir',
                'manage-kodekonsultasi' => 'Kelola Kode Konsultasi',
                'manage-dashboard' => 'Kelola Dashboard Eksternal',
                'manage-sertifikat' => 'Kelola Sertifikat',
                'manage-sertifikat-template' => 'Kelola Template & Penomoran Sertifikat',
            ],
            'Laporan & Monitoring' => [
                'view-auditlog' => 'Lihat Audit Trail',
                'view-pengunjung' => 'Lihat Monitoring Pengunjung',
                'view-statistik' => 'Lihat Statistik Survei & Absensi',
            ],
            'Administrasi' => [
                'manage-users' => 'Kelola Admin & Role',
                'export-data-pribadi' => 'Ekspor Data Pribadi per NIP',
                'kelola-integrasi' => 'Kelola Integrasi PUSBIN',
                'lihat-status-integrasi' => 'Status Integrasi & Pemetaan Data',
            ],
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }
}
