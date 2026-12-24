# ARCHITECTURE — Portal Pusbin (POR)

Dokumen ini menjelaskan arsitektur POR sebagaimana ada di kode branch `integrasi`. Penanda: **[FAKTA]** diambil langsung dari kode atau dokumen repo, **[ASUMSI]** kesimpulan yang belum dibuktikan di repo, **[PERLU DILENGKAPI TIM]** informasi yang tidak ada di repo (misalnya server produksi).

Repo ini publik. Tidak ada kredensial, host internal, atau data ASN di dokumen ini. Detail sensitif ada di dokumen internal tim.

Dokumen terkait yang sudah ada: [`INTEGRASI.md`](../../INTEGRASI.md) (standar dan log integrasi ekosistem), [`CLAUDE.md`](../../CLAUDE.md) (aturan komando), [Panduan Admin](../Panduan-Admin-Portal-Pusbin.docx), [Dokumentasi Pengujian](../Dokumentasi-Pengujian-Portal-Pusbin.docx). Dokumen lama tidak diubah.

## 1. Ringkasan

- **[FAKTA]** POR adalah aplikasi web Laravel 12 (PHP `^8.3` di `composer.json`, tes berjalan di PHP 8.3 dan 8.4) dengan tampilan Blade. POR menjadi portal layanan publik Dit. JF MASN: publikasi, kegiatan dan presensi, konsultasi, survei, sertifikat, repositori JDIH, FAQ dan chat AI.
- **[FAKTA]** POR adalah salah satu dari lima aplikasi di ekosistem (DSB, KEB, UJK, POR, KBB). Dashboard PUSBIN (DSB) adalah pusat data: POR mengirim data layanan ke DSB dan membaca referensi, jadwal ukom, dan ringkasan dari DSB.
- **[FAKTA]** POR tidak menyediakan API publik untuk aplikasi lain. `routes/api.php` hanya berisi rute bawaan Laravel Sanctum `GET /api/user`.
- **[FAKTA]** Basis data lokal MySQL; tes memakai SQLite memori (`phpunit.xml`).
- **[PERLU DILENGKAPI TIM]** Server produksi, versi PHP/MySQL produksi, web server, dan mekanisme deploy.

## 2. Topologi sistem

![Gambar 1](gambar/01-topologi-sistem.png)

```text
 Pengunjung publik ──HTTPS──┐
 (peramban)                  │      ┌───────────── Aplikasi POR (Laravel 12) ────────────┐
                             ├────► │ Web: routes/web.php, Controller Public + Admin     │ ◄──► Dashboard PUSBIN (DSB)
 Admin POR ────HTTPS────────┘      │      middleware: auth, permission, throttle,       │      API /api/v1, bearer
 (login + 2FA atau SSO)            │      SecurityHeaders, TrackVisitor                 │
                                   │ Layanan: app/Services (+ Pusbin/)                  │ ───► Penyedia AI (opsional)
                                   │      klien DSB, Outbox, chat AI, SIASN, MyASN      │      Claude atau Gemini
                                   │ Penjadwal: Console/Kernel (cron)                   │
                                   └──────────────────────┬─────────────────────────────┘ ◄──► BKN: SSO SIASN, API SIASN,
                                                          │ Eloquent                           MyASN (opsional)
                                                   ┌──────▼──────┐
                                                   │ Basis data  │       reCAPTCHA, SMTP (opsional)
                                                   │ MySQL       │
                                                   └─────────────┘
```

**[FAKTA]** Semua koneksi keluar ke DSB memakai satu pintu: `app/Services/Pusbin/ApiConnections` dan `PusbinClient`. Alamat dan token koneksi DSB disimpan di tabel `api_connections` (token terenkripsi), diatur dari menu admin Integrasi, bukan dari `.env`.

## 3. Lapisan dan tanggung jawab

| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Routing | `routes/web.php` | Rute publik, rute `admin/*`, pembatas laju (`throttle`), izin (`permission:*`). `routes/api.php` praktis kosong. |
| Controller publik | `app/Http/Controllers/Public` | Formulir publik, halaman, chat, sertifikat, isi-dari-NIP. |
| Controller admin | `app/Http/Controllers/Admin` dan `AdminXxxController` di akar | Pengelolaan konten dan layanan, integrasi, statistik. |
| Middleware | `app/Http/Middleware` | `EnsurePermission`, `EnsureRole`, `SecurityHeaders`, `TrackVisitor`, `PreventBackHistory`. |
| Layanan | `app/Services`, `app/Services/Pusbin` | Logika yang dipakai lebih dari satu controller, termasuk semua panggilan keluar. |
| Sumber dataset | `app/Integrasi/Sumber` | Satu kelas per dataset kirim ke DSB (ambil perubahan sejak kursor). |
| Model | `app/Models` | Eloquent, trait `Auditable` untuk jejak perubahan. |
| Perintah terjadwal | `app/Console/Commands`, `app/Console/Kernel.php` | Kirim outbox, sinkron referensi dan jadwal ukom, normalisasi, rekonsiliasi, pangkas log. |
| Basis data | `database/migrations` | Skema. Migrasi `2026_11_28_*` dan seterusnya menambah tabel integrasi. |

## 4. Alur data

![Gambar 2](gambar/02-alur-data.png)

### 4.1 Jalur kirim data layanan ke DSB

```text
Formulir publik ─► tabel POR ─► Sumber::ambilPerubahan(kursor) ─► Outbox (maks 500 item, Idempotency-Key)
                                                                      │  integrasi:kirim (tiap menit)
                                                                      ▼
                                                  PusbinClient::kirimSatu  POST /api/v1/ingest/{dataset}
                                                                      │
                                      sukses ─► status terkirim/sebagian   gagal sementara ─► jadwal ulang
                                                                      │                         (1,5,15,30,60,120,240,480 menit; 9 percobaan)
                                      ditolak permanen ─► status ditolak (kirim ulang dari konsol)
```

**[FAKTA]** Dataset kirim: `kegiatan-pembinaan`, `peserta-pembinaan`, `konsultasi`, `survei-kepuasan`, dan `referensi-usulan` (nilai lokal yang belum terpetakan). Kursor memakai `updated_at|id`; `versi` = stempel waktu agar DSB menerima versi yang lebih besar dan mengabaikan yang sama. Rincian field ada di `API_SPECIFICATION.md` dan `INTEGRASI.md` bagian A6.

**[FAKTA]** Data yang sengaja tidak dikirim: surel, nomor HP, isi konsultasi, jawaban ujian, rekaman.

### 4.2 Jalur baca dari Dashboard (DSB)

| Data | Cara | Penyimpanan di POR | Penjadwalan |
|---|---|---|---|
| Referensi (instansi, jabatan, jenjang, dan lain-lain) | `SinkronReferensi`: `GET /api/v1/referensi...` berkursor | tabel `referensi_jenis`, `referensi_item`, `referensi_alias` | `integrasi:sinkron-referensi` harian 01:30 |
| Jadwal ukom | `SinkronJadwalUkom`: `GET /api/v1/ukom/jadwal` | tabel `jadwal_ukom_dsb` | tiap jam |
| Rekap pembinaan dan capaian MPPH | `AdminEkosistemController`: `GET /api/v1/pembinaan/rekap`, `/api/v1/mpph/capaian` | tidak disimpan, hanya cache; khusus admin | saat halaman dibuka |
| Profil ringkas dari NIP | `ProfilNip`: `GET /api/v1/jf/ringkas/{nip}` | tidak disimpan, tidak dilog | saat pengguna mengisi NIP 18 digit |

**[FAKTA]** Statistik JF terkini, kebutuhan JF, dan jadwal ukom **belum** tampil di beranda publik. Jadwal ukom hanya tampil di menu admin Jadwal Ujikom. Alasan dan keputusan: lihat [ADR 0002](ADR/0002-tanpa-agregat-publik-di-beranda.md).

### 4.3 Jalur chat AI

```text
Pengunjung ─► POST /chat/ask (throttle 12/menit) ─► FaqController
   ─► PengaturanChat::current()->provider  (claude | gemini)
   ─► AiChatService atau GeminiChatService  (konteks: FAQ, Pengetahuan aktif, Repository JDIH)
   ─► penyedia AI ─► jawaban teks
   gagal / kunci kosong ─► {"answer": null} ─► widget chat di peramban mencari kata kunci di FAQ yang dimuat halaman
```

Detail dan batasan: `AI_ENGINE_SPEC.md`.

## 5. Autentikasi dan otorisasi

![Gambar 3](gambar/03-alur-autentikasi-integrasi.png)

- **[FAKTA]** Login admin dengan kata sandi (`throttle:5,1`), 2FA TOTP opsional per admin (`TwoFactorAuthService`), atau SSO SIASN PKCE (`SiasnSsoService`, tersembunyi selama client id kosong).
- **[FAKTA]** Otorisasi memakai peran dan izin (`roles`, `permissions`, middleware `permission:*`). Contoh izin: `manage-publikasi`, `manage-kegiatan`, `kelola-integrasi`, `lihat-status-integrasi`, `view-statistik`.
- **[FAKTA]** Koneksi ke DSB memakai bearer token dari tabel `api_connections`. 401/403 diperlakukan sementara dan dicoba ulang; 404 dan 409 permanen. Setiap panggilan keluar dicatat di `api_request_logs` tanpa token dan tanpa isi.
- **[FAKTA]** Rute publik tidak memakai login; perlindungan lewat honeypot, reCAPTCHA opsional, dan pembatas laju per rute.

## 6. Model data

![Gambar 5](gambar/05-erd-ringkas.png)

```text
kegiatans 1──n absensis 1──n sertifikats
kode_konsultasis 1──n konsultasis
referensi_jenis 1──n referensi_item 1──n referensi_alias
survei_publics (nip, survei_id, indikator_id, velue: string, tanpa FK)
integrasi_dataset (kode, kursor)   integrasi_outbox (dataset, idempotency_key, status, payload)
api_connections 1──n api_request_logs   jadwal_ukom_dsb (dsb_id unik)
```

Hanya tabel inti. Skema lengkap ada di `database/migrations`.

## 7. Deploy

![Gambar 4](gambar/04-alur-deploy.png)

Lihat `DEPLOYMENT_OPS.md`. **[PERLU DILENGKAPI TIM]** topologi produksi.

## 8. Keputusan arsitektur dan batasan yang perlu diketahui

1. **[FAKTA]** Satu pintu keluar ke DSB (`ApiConnections`). Jangan membuat klien HTTP baru untuk DSB.
2. **[FAKTA]** Kirim ke DSB lewat outbox, bukan sinkron di request pengguna. Pengguna tidak menunggu DSB.
3. **[FAKTA]** Data pribadi di halaman publik: hanya agregat, NIP 4 digit akhir, nama tersamar ([ADR 0003](ADR/0003-privasi-halaman-publik.md)).
4. **[FAKTA]** Chat AI mengirim isi FAQ, basis pengetahuan, dan dokumen repository ke penyedia AI eksternal. Lihat risiko di `AI_ENGINE_SPEC.md`.
5. **[ASUMSI]** POR berjalan sebagai satu instance. Pembatas laju dan cache memakai penyimpanan cache Laravel; jika kelak dijalankan beberapa instance, driver cache perlu bersama.
