# DEPLOYMENT_OPS — Setup, Variabel Lingkungan, Migrasi, Pemantauan

Penanda: **[FAKTA]** dari repo, **[ASUMSI]** praktik umum Laravel yang belum dibuktikan di repo, **[PERLU DILENGKAPI TIM]** tidak ada di repo.

Repo publik: dokumen ini hanya memuat NAMA variabel dan fungsinya. Nilai, host, alamat IP, dan kredensial tidak ada di sini; detail ada di dokumen internal tim.

## 1. Prasyarat

| Komponen | Isi |
|---|---|
| PHP | `^8.3` di `composer.json`; tes dijalankan di PHP 8.3 dan 8.4. `composer.lock` dikunci agar bisa dipasang di keduanya (`config.platform.php`). **[FAKTA]** |
| Laravel | 12.x. **[FAKTA]** |
| Basis data | MySQL (lokal); SQLite memori untuk tes. Versi produksi: **[PERLU DILENGKAPI TIM]** |
| Composer, Node + npm | Composer untuk PHP; npm untuk Vite (`npm run build`). **[FAKTA]** |
| Paket penting | `anthropic-ai/sdk`, `laravel/sanctum`, `barryvdh/laravel-dompdf` (PDF sertifikat), `maatwebsite/excel` (ekspor), `pragmarx/google2fa` (2FA). **[FAKTA]** |
| Web server dan PHP-FPM | **[PERLU DILENGKAPI TIM]** |
| Cron | Wajib untuk `schedule:run` setiap menit (lihat bagian 5). **[FAKTA]** |

## 2. Setup lingkungan baru (lokal/staging)

![Alur deploy](gambar/04-alur-deploy.png)

```text
1. git clone / pull branch yang dimaksud
2. composer install --no-dev --optimize-autoloader    (lokal: tanpa --no-dev)
3. npm ci && npm run build
4. salin .env.example menjadi .env, isi variabel (bagian 3)
5. php artisan key:generate                           (sekali untuk lingkungan baru)
6. php artisan migrate                                (cadangkan basis data dulu, bagian 4)
7. php artisan storage:link                           (lampiran pengguna tidak ikut: ada di storage/app/privat, ikut dicadangkan)
8. pasang cron: * * * * * php artisan schedule:run
9. buka halaman admin: Status Integrasi, pastikan lampu hijau
```

Catatan **[FAKTA]**: ada `start_server_8005.bat` di akar repo untuk menjalankan server lokal di port 8005 pada Windows. Menyalakan atau mematikan server lokal pada ekosistem ini hanya atas giliran dari sesi induk (maksimal dua server sekaligus).

Langkah produksi (hak akses folder `storage` dan `bootstrap/cache`, `php artisan config:cache`, `route:cache`, `view:cache`, pengaturan web server dan TLS): **[PERLU DILENGKAPI TIM]**. Jangan menjalankan `config:cache` tanpa memastikan semua `env()` hanya dipakai di `config/*` (aturan `.clauderules`).

## 3. Variabel lingkungan (nama dan fungsi, tanpa nilai)

Sumber: `.env.example` dan `env()` di `config/*`. Isi hanya di `.env` (tidak masuk git; `.gitignore` memuat `.env`).

### Aplikasi dan basis data
| Variabel | Fungsi |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_URL` | Identitas, lingkungan (`production` untuk produksi), URL dasar aplikasi |
| `APP_KEY` | Kunci enkripsi aplikasi. Melindungi sesi dan token terenkripsi (termasuk token DSB di basis data). **Jangan hilang atau diganti sembarangan.** |
| `APP_DEBUG` | Harus `false` di produksi |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi basis data |
| `CACHE_DRIVER`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK` | Penyimpanan cache, sesi, antrean, berkas |
| `LOG_CHANNEL`, `LOG_LEVEL` | Saluran dan tingkat log |

### Surel
| Variabel | Fungsi |
|---|---|
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Pengiriman surel tiket konsultasi dan pendaftaran |

### AI dan anti-spam
| Variabel | Fungsi |
|---|---|
| `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL` | Kunci penyedia Claude untuk chat (kosong = fallback ke penyedia lain lalu pencarian FAQ); nama model (opsional) |
| `GEMINI_API_KEY`, `GEMINI_API_KEY_1` sampai `GEMINI_API_KEY_5` | Satu sampai lima kunci Gemini, dipakai bergantian |
| `GEMINI_MODEL` | Nama model Gemini |
| `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY` | reCAPTCHA v2 untuk formulir publik; kosong = hanya honeypot |

### BKN: SSO SIASN, API SIASN, MyASN
| Variabel | Fungsi |
|---|---|
| `SIASN_MODE`, `SIASN_SSO_CLIENT_ID`, `SIASN_SSO_CLIENT_ID_TRAINING`, `SIASN_SSO_URL`, `SIASN_SSO_URL_TRAINING`, `SIASN_SSO_REDIRECT_URI` | Login SSO SIASN. Tersembunyi selama client id kosong; diaktifkan setelah uji di lingkungan pelatihan |
| `BKN_API_URL`, `BKN_CLIENT_ID`, `BKN_CLIENT_SECRET`, `SIASN_CLIENT_ID`, `SIASN_USERNAME`, `SIASN_PASSWORD`, `SIASN_AUTH_TOKEN` | Akses API BKN untuk profil SIASN dan publikasi sertifikat |
| `MYASN_CERT_URL` | Alamat unggah sertifikat ke MyASN. Kosong = tombol "Kirim ke MyASN" nonaktif |
| `MYASN_CERT_TIMEOUT`, `MYASN_CERT_UPLOAD_TIMEOUT`, `MYASN_CERT_ID_REF_DOKUMEN`, `MYASN_CERT_LEMBAGA_ID`, `MYASN_CERT_LEMBAGA_NAMA`, `MYASN_CERT_RUMPUN_ID` | Parameter publikasi sertifikat ke MyASN |

Kredensial BKN memakai nilai yang sama dengan project UJK menurut komentar `config/services.php`; sumber nilainya: dokumen internal.

### Bukan lewat `.env`
- Koneksi DSB (alamat dasar, token, timeout, aktif): tabel `api_connections`, menu admin Integrasi (ADR 0005).
- Jadwal dan ukuran batch dataset kirim: tabel `integrasi_dataset`, konsol Integrasi.
- Pengaturan runtime (mis. batas presensi per IP): tabel `pengaturan` lewat `Pengaturan::nilai/simpan`.
- Pilihan penyedia chat AI: tabel `pengaturan_chats`, menu Pengaturan Chat AI.

Variabel bawaan Laravel lain (`AWS_*`, `REDIS_*`, `PUSHER_*`, `MEMCACHED_*`, `SQS_*`, `MAILGUN_*`, `POSTMARK_TOKEN`, `SWEET_ALERT_*`, dan lain-lain) ada di config tetapi tidak dipakai oleh fitur POR yang terlihat di kode. **[ASUMSI]** boleh dibiarkan kosong.

## 4. Migrasi basis data

| Perintah | Kapan |
|---|---|
| `php artisan migrate:status` | Melihat migrasi yang belum jalan |
| `php artisan migrate` | Menerapkan migrasi. Cadangkan basis data lebih dulu |
| `php artisan migrate --pretend` | Melihat SQL tanpa menjalankan |

Aturan (**[FAKTA]** dari `.clauderules`): migrasi baru, tidak mengubah yang sudah jalan, ada `down()`, tidak menghapus data tanpa persetujuan. AI tidak menjalankan `migrate` pada data nyata tanpa perintah pengguna. `migrate:fresh`, `migrate:refresh`, dan `db:wipe` tidak boleh dijalankan pada data nyata.

Migrasi yang mengubah data lama (contoh nyata): `2026_11_29_000002_normalisasi_peserta`, `2026_11_30_000002_kirim_ulang_survei_kepuasan_kontrak_v2`, `2026_12_05_000001_kirim_ulang_peserta_pembinaan_jabatan` (mengosongkan kursor dataset agar data lama terkirim ulang). Dampaknya: kiriman besar ke DSB pada siklus berikutnya.

Cadangan dan pemulihan basis data: **[PERLU DILENGKAPI TIM]** (jadwal, lokasi, uji pemulihan).

## 5. Pekerjaan terjadwal

Cron memanggil `php artisan schedule:run` tiap menit. Jadwal di `app/Console/Kernel.php` **[FAKTA]**:

| Perintah | Waktu | Fungsi |
|---|---|---|
| `integrasi:kirim` | tiap menit | Antre perubahan dan kirim outbox ke DSB |
| `integrasi:sinkron-referensi --usulkan=POR` | 01:30 | Salin referensi dari DSB; usulkan nilai lokal yang belum terpetakan |
| `integrasi:normalisasi-kegiatan` | 01:45 | Rapikan data kegiatan |
| `integrasi:normalisasi-peserta` | 01:50 | Rapikan instansi/jabatan peserta |
| `integrasi:sinkron-jadwal-ukom` | tiap jam | Salin jadwal ukom dari DSB |
| `integrasi:pangkas-log` | 02:00 | Pangkas log panggilan lama |
| `integrasi:rekonsiliasi` | 03:00 | Cocokkan jumlah dengan DSB |

Perintah manual: `php artisan integrasi:kirim`, `integrasi:sinkron-referensi --penuh`, `integrasi:sinkron-jadwal-ukom --penuh`. Tanpa cron, antrean kiriman menumpuk dan jadwal ukom tidak diperbarui; halaman Status Integrasi akan menampilkan "Perlu tindakan".

## 6. Pemantauan dan log

| Apa | Di mana |
|---|---|
| Kesehatan integrasi | Admin, menu Status Integrasi: lampu per koneksi, daftar "Perlu tindakan", uji koneksi |
| Antrean kiriman | Konsol Integrasi (Lanjutan): status `menunggu`, `gagal`, `ditolak`, `sebagian`, `terkirim`; tombol kirim ulang |
| Panggilan keluar | Tabel `api_request_logs` (metode, jalur, status, durasi, galat singkat; tanpa token dan isi) |
| Log aplikasi | `storage/logs/laravel.log` (saluran `stack` → `single`, tingkat dari `LOG_LEVEL`). **[FAKTA]** |
| Jejak perubahan admin | Admin, Audit Log |
| Kunjungan | Admin, Pengunjung (`TrackVisitor`) |
| Kegagalan antrean | Tabel `failed_jobs` (bila antrean non-sinkron dipakai). Default `QUEUE_CONNECTION` di config: `sync` |

Yang perlu diperhatikan operator:
- Status `ditolak` atau 409 di outbox: butuh tindakan manusia (perbaiki sumber, naikkan versi, kirim ulang).
- 401/403 berulang: token atau izin klien di DSB perlu diperiksa.
- Lampu merah koneksi: cek DSB tersedia dan koneksi aktif.
- Log tidak boleh berisi NIP atau token; bila ditemukan, itu bug (lihat `AI_CODE_AUDIT_CHECKLIST.md`).

Alert otomatis, dashboard pemantauan server, rotasi log, dan retensi log: **[PERLU DILENGKAPI TIM]**.

## 7. Rilis, rollback, dan uji

- Sebelum rilis: `php -d memory_limit=1G vendor/bin/phpunit` hijau; checklist di `AI_CODE_AUDIT_CHECKLIST.md`.
- Hanya satu proses berat pada satu waktu (memori laptop terbatas).
- Rollback kode: kembali ke commit sebelumnya; rollback skema memakai `php artisan migrate:rollback --step=<n>` hanya jika `down()` aman untuk data. **[PERLU DILENGKAPI TIM]** prosedur rilis produksi.
- Push ke remote hanya atas perintah pengguna.
