# MODULE_MAP — Peta Folder dan Modul POR

Tujuan: setiap berkas punya pemilik dan tujuan yang jelas, supaya tidak ada *shadow code* (kode yang hidup tetapi tidak ada yang tahu fungsinya, atau salinan ganda). Penanda: **[FAKTA]** dari kode, **[TINJAU]** temuan yang perlu keputusan tim, bukan perubahan otomatis.

## 1. Peta folder

| Folder | Isi | Tanggung jawab | Boleh bergantung pada |
|---|---|---|---|
| `app/Http/Controllers/Public` | Controller halaman dan formulir publik | Validasi input publik, memanggil model dan layanan, mengembalikan view | Models, Services, Concerns |
| `app/Http/Controllers/Admin` dan `app/Http/Controllers/Admin*.php` | Controller panel admin | CRUD dan laporan admin, dilindungi `auth` + `permission:*` | Models, Services |
| `app/Http/Controllers/Concerns` | Trait controller (`GuardsAgainstSpam`, pembuat QR) | Perilaku bersama controller | tidak bergantung pada controller lain |
| `app/Http/Middleware` | `EnsurePermission`, `EnsureRole`, `SecurityHeaders`, `TrackVisitor`, `PreventBackHistory` | Lintas permintaan | Models (izin) |
| `app/Services` | `AiChatService`, `GeminiChatService`, `GeminiKeyPool`, `HtmlSanitizer`, `SiasnSsoService`, `SiasnApiService`, `MyAsnPublisher`, `TwoFactorAuthService`, `JfManagementService` | Logika dan panggilan keluar non-DSB | Models, config |
| `app/Services/Pusbin` | `ApiConnections`, `PusbinClient`, `Outbox`, `Referensi`, `SinkronReferensi`, `SinkronJadwalUkom`, `ProfilNip`, `PesertaBaku` | Semua yang berhubungan dengan DSB | Models, `app/Integrasi` |
| `app/Integrasi/Sumber` | `KegiatanPembinaan`, `PesertaPembinaan`, `KonsultasiLayanan`, `SurveiKepuasan`, trait `KursorWaktu` | Memetakan tabel POR ke payload dataset DSB | Models, `Services/Pusbin/Referensi` |
| `app/Models` | Model Eloquent, `Concerns/Auditable`, `Concerns/HasLampiran` | Akses data dan relasi | tidak bergantung pada Services |
| `app/Console` | `Kernel.php` (jadwal), `Commands/Integrasi*.php` | Pekerjaan terjadwal dan perintah operasi | Services/Pusbin |
| `app/Jobs` | `KirimKePusbin` | Mengirim satu baris outbox lewat antrean (opsional) | Services/Pusbin/Outbox |
| `app/Mail`, `app/Exports` | Surel dan ekspor Excel | Keluaran ke surel/berkas | Models |
| `app/Providers` | `RouteServiceProvider` (pembatas laju bernama), dan lain-lain | Bootstrap | - |
| `app/helpers.php` | Fungsi global (`mask_nip`, `mask_nip_publik`, dan lain-lain), dimuat lewat `composer.json` | Fungsi kecil tanpa status | tidak bergantung pada Services |
| `routes/` | `web.php` (utama), `api.php` (bawaan Sanctum), `console.php`, `channels.php` | Pemetaan URL | Controllers |
| `resources/views` | `public/`, `admin/`, `layout/`, `portal/` (beranda), `emails/`, `errors/` | Tampilan Blade | helper tampilan |
| `database/migrations` | Skema, diurutkan tanggal | Perubahan skema | - |
| `database/seeders`, `database/factories` | Data awal dan data tiruan | Pengembangan/tes (NIP tiruan saja) | - |
| `tests/Feature`, `tests/Unit` | Tes PHPUnit | Pengaman perubahan | - |
| `public/` | Aset statis, `index.php` | Titik masuk web | - |
| `docs/` | Dokumentasi. `docs/dokumentasi/` adalah paket dokumentasi ini | - | - |

## 2. Arah ketergantungan (satu arah)

```text
routes ─► Controllers ─► Services ─► Models
                 │            └────► Integrasi/Sumber ─► Models
                 └─────────────────► Models
Console/Commands ─► Services/Pusbin
Jobs ─► Services/Pusbin/Outbox
```

Aturan: Models tidak memanggil Services; Services tidak memanggil Controllers; panggilan keluar ke DSB hanya lewat `Services/Pusbin`.

## 3. Modul fitur dan berkas intinya

| Modul | Berkas inti |
|---|---|
| Publikasi dan komentar | `Public/PostController`, `Admin/AdminPostController`, `Admin/AdminCommentController`, model `Post`, `Comment`, `Reaction`, `HtmlSanitizer` |
| Kegiatan dan presensi | `AdminKegiatanController`, `Public/PublicKegiatanController`, `Public/PublicAbsensiController`, `Kegiatan`, `Absensi` |
| Konsultasi | `Public/KonsultasiController`, `AdminKonsultasiController`, `Konsultasi`, `KodeKonsultasi` |
| Survei | `Public/SurveiPublicController`, `Admin/AdminSurvei*Controller`, `Survei*` |
| Sertifikat | `Admin/AdminSertifikat*Controller`, `Public/Sertifikat*Controller`, `MyAsnPublisher`, `Sertifikat*` |
| Repositori JDIH, FAQ, pengetahuan, chat | `Public/JdihController`, `Public/FaqController`, `Admin/AdminFaqController`, `Admin/AdminPengetahuanController`, `AiChatService`, `GeminiChatService` |
| Formulir dinamis | `Public/PublicFormulirController`, `Admin/AdminFormulirController`, `Formulir*` |
| Integrasi DSB | `Admin/AdminIntegrasiController`, `Admin/AdminStatusIntegrasiController`, `Admin/AdminEkosistemController`, `Services/Pusbin/*`, `Integrasi/Sumber/*` |
| Akun, peran, 2FA | `LoginController`, `Admin/AdminRoleController`, `Admin/AdminTwoFactorController`, `TwoFactorAuthService`, `SiasnSsoService`, `Role`, `Permission` |
| Jejak dan statistik | `Admin/AdminAuditLogController`, `Auditable`, `Admin/AdminPengunjungController`, `TrackVisitor`, `PageView` |

## 4. Temuan shadow code dan duplikasi (hanya dicatat, belum diubah)

- **[TINJAU]** `laravel-mail/` berisi kerangka aplikasi Laravel utuh (83 berkas terlacak git) di akar repo. Tidak dimuat oleh `composer.json` aplikasi. Tanyakan pemiliknya: dihapus, dipindah ke repo sendiri, atau dibuktikan masih dipakai.
- **[TINJAU]** Ada dua `AdminPostController`: `app/Http/Controllers/AdminPostController.php` (hanya dipakai untuk `checkSlug` di `routes/web.php`) dan `app/Http/Controllers/Admin/AdminPostController.php` (resource utama). Risiko: perubahan dilakukan di berkas yang salah.
- **[TINJAU]** `app/Http/Controllers/AdminHomeController.php` diimpor di `routes/web.php` tetapi tidak dipakai oleh rute mana pun yang terlihat. Beranda admin memakai `AdminDashboardController::home`.
- **[TINJAU]** Dua berkas kosong (0 byte) terlacak git di akar repo: `satisfiable` dan `your` (kemungkinan sisa salah ketik perintah), serta `public/storage.rar`. Tidak dipakai kode.
- **[FAKTA]** Logika serupa dengan sengaja ada di `AiChatService` dan `GeminiChatService` (prompt sistem yang sama dituliskan dua kali). Jika prompt diubah, ubah di keduanya atau pindahkan ke satu tempat (lihat `AI_ENGINE_SPEC.md`).

Tindak lanjut setiap temuan harus lewat persetujuan pemilik; dokumen ini tidak menghapus apa pun.

## 5. Cara menambah modul baru tanpa membuat shadow code

1. Cari dulu di tabel bagian 3: apakah modul serupa sudah ada.
2. Taruh berkas di folder sesuai bagian 1, bukan di akar `app/`.
3. Tambahkan baris di dokumen ini pada commit yang sama.
4. Tambahkan tes di `tests/Feature` dan rute dengan izin yang sesuai.
