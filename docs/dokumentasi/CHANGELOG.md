# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan penomoran [Semantic Versioning](https://semver.org/lang/id/).

Catatan: repo belum memakai tag rilis. **v0.1.0 adalah baseline dokumentasi** (6 Desember 2026): ringkasan keadaan kode di branch `integrasi` saat paket dokumentasi dibuat, disusun dari riwayat git. Rincian per commit ada di `git log` dan di `INTEGRASI.md` bagian C2.

## [Unreleased]

### Added
- **POR-M16 (26 Des 2026):** Dokumen Perancangan Teknis di `docs/perancangan-teknis/`: alur dari awal sampai akhir beserta teknologi, masukan, validasi, keluaran, dan penanganan gagal per langkah. Berkas Word, naskah, dan penyusunnya. Tidak ada perubahan kode aplikasi.
- **POR-M11 (24 Des 2026):** tombol **Sambungkan** di Status Integrasi: alamat dan token Dashboard ditempel sekali, sisanya (izin, acuan, kirim, ambil, pencocokan) berjalan berurutan dan berhenti dengan satu pesan perbaikan bila gagal. Satu keadaan Lancar, Perlu tindakan, atau Terputus menggantikan lampu dan ringkasan lama. Paket klien Dashboard 2.4.0; kontrak data tidak berubah.
- Notula kegiatan (Kegiatan > Notula) dan notula rapat internal (menu Notula): tulis draf, tindak lanjut, sahkan (terkunci sampai dibuka kembali), cetak PDF. Notula kegiatan bisa ditampilkan di halaman publik kegiatan; rapat internal tidak pernah bisa. Izin baru `manage-notula`, diberikan ke peran Admin lewat migrasi `2026_12_24_000001`; Editor tidak mendapatkannya. Isi notula tidak disalin ke jejak audit dan tidak dikirim ke Dashboard.

### Fixed
- **POR-M17 (26 Des 2026):** lampiran kiriman pengguna (pendaftaran, presensi, konsultasi, kontak, formulir) disimpan di disk `privat` (`storage/app/privat`) dan dibuka lewat `/admin/lampiran/{id}` sesuai izin menu pemiliknya. Lampiran lama dipindahkan otomatis oleh migrasi `2026_12_26_000001`; ulangi atau periksa dengan `php artisan lampiran:amankan [--periksa]`. Tautan lampiran di unduhan Excel formulir kini meminta login admin.
- **POR-M14 (25 Des 2026):** 12 ikon admin yang kosong (beranda, Layanan, Dashboard Eksternal) kini tampil; memakai huruf ikon Boxicons yang sudah ada, bukan `<box-icon>` yang skripnya tidak pernah dimuat.
- Hasil uji menyeluruh (25 Des 2026): halaman publik tidak lagi bergetar saat digulir 100-140 px; pesan "Absen Berhasil" langsung terlihat di HP; pratinjau Dashboard Eksternal pas di layar HP; `/admin/faq|misi|pengetahuan/{id}` membuka halaman ubah (sebelumnya error 500) dan rute mati `checkSlug` dihapus; token formulir tidak lagi ikut di alamat saringan Absensi dan Konsultasi.
- **POR-M12 (25 Des 2026):** tombol **Daftar** kegiatan, usul konsultasi, dan pesan notifikasi kini bekerja di jaringan yang memblokir `cdn.jsdelivr.net`. Berkas dialog (SweetAlert2 11.26.29, MIT) disimpan di `public/vendor/sweetalert2/`.
- Kegiatan yang tanggalnya sudah lewat bisa disunting lagi (mis. dibuat Non Aktif) selama waktunya tidak diubah.
- Daftar Absensi, Export Excel, dan menu Sertifikat menampilkan Kehadiran (Hadir/Terdaftar); menerbitkan sertifikat untuk yang belum presensi meminta konfirmasi.
- Peserta yang mendaftar lewat Rencana Hadir kini bisa mengisi presensi; sebelumnya ditolak karena dianggap sudah presensi.
- Status kegiatan (Aktif, Kuota Penuh, Non Aktif) kini tersimpan saat disunting; sebelumnya pilihan diabaikan walau muncul pesan berhasil.
- Kegiatan, presensi, konsultasi, survei, dan indikator survei yang dihapus di Portal kini ikut dihapus di Dashboard (kontrak 1.9.0; pasang Dashboard lebih dulu) (24 Des 2026). Berlaku untuk penghapusan sejak versi ini.
- Paket klien Dashboard 2.3.0 (24 Des 2026): kiriman yang gagal 9 kali dicoba sekali sehari, tidak berhenti; rekonsiliasi membandingkan 30 hari terakhir di kedua sisi.
- Paket klien Dashboard 2.2.1 (24 Des 2026): data yang diubah lalu dikembalikan ke isi semula (A, B, A) kini terkirim lagi; sebelumnya Dashboard tertinggal di isi tengah.

### Security
- **POR-M15 (25 Des 2026):** `public/storage.rar` dihapus dan berkas arsip ditolak lewat `.gitignore`. Hapus juga berkas itu di server.
- `.envgit` (memuat sandi email dan `APP_KEY`) dihapus dari repo. Nilainya masih ada di riwayat git, jadi tetap harus diganti: `docs/GANTI-APP-KEY.md`.
- Perintah `kunci:enkripsi-ulang` menulis ulang token Dashboard dan data 2FA dengan `APP_KEY` baru, supaya kunci lama bisa dibuang.
- Chat AI hanya mengirim dokumen Repository berstatus terbit ke penyedia AI; NIP 18 digit, nomor HP Indonesia, dan surel disamarkan pada pertanyaan dan jawaban; widget memberi peringatan jangan memasukkan data pribadi.

### Changed
- **POR-M13 (25 Des 2026):** huruf (Roboto, Raleway, Inter) dan ikon (Font Awesome 5.15.4) disimpan di `public/vendor/`, tidak lagi diambil dari Google Fonts dan cdnjs. CSP hanya mengizinkan Google untuk reCAPTCHA.
- Status kegiatan berlaku di halaman publik: Non Aktif disembunyikan serta menutup pendaftaran dan presensi; Kuota Penuh tetap tampil dan bisa presensi, hanya pendaftarannya ditutup. Sertifikat kegiatan Non Aktif tetap bisa diunduh.
- Upgrade Laravel 9 ke 12 dan PHP minimal 8.3 (diuji di 8.3 dan 8.4). Paket yang ikut naik versi mayor: Sanctum 4, eloquent-sluggable 12, endroid/qr-code 6, sweet-alert 7, PHPUnit 11. `doctrine/dbal` dilepas karena Laravel 12 tidak memerlukannya. Struktur aplikasi (`app/Http/Kernel.php`, `app/Console/Kernel.php`) sengaja dipertahankan; tidak ada migrasi basis data baru.
- Laravel 12 menolak SVG pada aturan `image`. Formulir publikasi tetap menerima SVG (`image:allow_svg`); unggahan gambar lain tidak lagi menerimanya.
- Prompt, batas token, dan nama model chat AI disatukan di `KonteksChat`; model Claude dapat diatur lewat `ANTHROPIC_MODEL`.
- Bila penyedia chat utama gagal, server mencoba penyedia lain sebelum jatuh ke pencarian FAQ di peramban.

## [0.1.0] - 2026-12-06

### Added
- Portal publik: beranda dinamis, publikasi dengan komentar dan reaksi, layanan, kegiatan dan pendaftaran, presensi dengan QR dan batas waktu, konsultasi dengan tiket, survei kepuasan skala 5, verifikasi dan unduh sertifikat, repositori JDIH, FAQ, formulir dinamis, kontak.
- Panel admin dengan peran dan izin, 2FA TOTP, SSO SIASN opsional, jejak audit, statistik pengunjung.
- Chat AI untuk pengunjung (Claude atau Gemini, dipilih admin) dengan fallback ke pencarian FAQ.
- Paket Integrasi v2 ke Dashboard PUSBIN (DSB): koneksi di basis data, outbox dengan `Idempotency-Key`, kursor, dataset `kegiatan-pembinaan`, `peserta-pembinaan`, `konsultasi`, `survei-kepuasan`, dan `referensi-usulan` (POR-01 sampai POR-04).
- Referensi baku dari DSB (instansi, jabatan, jenjang, dan lain-lain) dan pemetaan nilai lokal (POR-02, POR-03).
- Halaman admin Status Integrasi (lampu dan "Perlu tindakan"), Ringkasan dari Dashboard (instansi sudah/belum dibina, capaian MPPH), dan Jadwal Ujikom dari DSB (V2-G5, V2-G6).
- Isi otomatis jabatan dan instansi dari NIP lewat DSB `jf/ringkas`, nama tersamar, batas 5/menit dan 300/hari per IP (V2-G3).
- `peserta-pembinaan` membawa `jabatan_siasn_id` dan `jenjang_kode` (V2-G6).
- Paket dokumentasi `docs/dokumentasi/`.

### Changed
- Konsol Integrasi teknis dipindah menjadi menu "Lanjutan"; halaman Status Integrasi menjadi pintu utama admin.
- Instansi yang baru mendaftar dihitung sudah dibina pada Ringkasan dari Dashboard (keputusan pengguna 2026-12-03).
- Survei Skala Lima tampil sebagai lima pilihan dan divalidasi; kontrak `survei-kepuasan` naik ke v2.
- Presensi: batas per NIP+kegiatan dan per IP diambil dari pengaturan.
- Kegiatan: slug dari `Str::slug` dan tetap saat disunting; gambar wajib.

### Deprecated
- Isian manual Jadwal Ujikom: dipertahankan sebagai cadangan, jadwal utama dari DSB. Nasibnya menunggu keputusan pengguna.

### Removed
- Jalur sertifikat Manajemen JF dihapus; jalur MyASN dipertahankan (POR-05).
- Lencana dan hitungan survei per NIP di halaman publik.

### Fixed
- 409 konflik kunci idempoten diperlakukan permanen; 401/403 diperlakukan sementara dan dicoba ulang (T-18, T-19).
- Jabatan bukan JF tidak dipetakan dan tidak diusulkan ke referensi JF (T-16).
- Pencarian referensi lewat alias DSB; kode terisi saat teks berupa alias.
- Kunci idempoten panjang diringkas (awalan + hash) agar tidak bertabrakan.

### Security
- Halaman publik hanya agregat: NIP tampil 4 digit akhir, nama pada sertifikat tersamar, tanpa data per orang (ADR 0003).
- Header keamanan (CSP, `X-Frame-Options`, dan lain-lain) lewat middleware `SecurityHeaders`.
- Pembatas laju pada semua rute publik yang menerima input; reCAPTCHA opsional dan honeypot.
- Token koneksi DSB terenkripsi di basis data; log panggilan tanpa token dan tanpa isi.
