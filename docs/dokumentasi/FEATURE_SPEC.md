# FEATURE_SPEC — Matriks Fitur POR

Penanda: **[FAKTA]** diverifikasi dari kode atau tes di repo, **[ASUMSI]** kesimpulan dari nama atau struktur yang belum diuji, **[PERLU DILENGKAPI TIM]** tidak ada di repo. Aturan bisnis yang menyangkut keputusan pengguna merujuk ke ADR.

Kriteria uji menunjuk ke berkas tes yang sudah ada di `tests/Feature` bila ada. Kolom "Kriteria uji" yang berisi "belum ada tes khusus" adalah celah yang perlu ditutup.

## 1. Fitur publik

| ID | Nama | Input → Output | Aturan bisnis | Kasus tepi | Kriteria uji |
|---|---|---|---|---|---|
| FP-01 | Beranda | - → halaman dengan profil, sorotan (highlight), layanan aktif, kegiatan terbaru (6), publikasi terbaru (3), FAQ (4), peraturan (3), hitungan organisasi/layanan/kegiatan/publikasi | **[FAKTA]** Hanya data lokal POR. Tanpa statistik JF, jadwal ukom, atau kebutuhan JF dari DSB (ADR 0002). Kegiatan jenis Konsultasi dan Uji Kompetensi tidak ditampilkan di daftar kegiatan beranda. | Tabel kosong: halaman tetap tampil | `HomepageDynamicContentTest` |
| FP-02 | Publikasi (berita), komentar, reaksi | slug → artikel; komentar dan reaksi → tersimpan | Komentar 5/menit, reaksi 30/menit per IP; HTML disaring `HtmlSanitizer` **[FAKTA]** | Komentar menunggu moderasi **[ASUMSI]** (lihat `manage-comment`) | `NewFeaturesTest`, `SecurityRegressionTest` |
| FP-03 | Daftar kegiatan dan pendaftaran | form (NIP, nama, instansi, jabatan, dan lain-lain) → pendaftaran tersimpan + surel | Batas 5/menit; NIP 18 digit; instansi/jabatan dipilih dari referensi atau teks bila referensi kosong **[FAKTA]** | Referensi kosong → teks bebas; kegiatan id tidak valid → 404 | `PublicFormsTest`, `KegiatanIdTidakValidTest`, `NipSeragamTest` |
| FP-04 | Presensi (absensi) kegiatan | slug kegiatan + form → catatan kehadiran | Ditolak setelah `batas_presensi` atau bila kegiatan Non Aktif (`isPresensiTertutup`); pendaftar tanpa presensi dilengkapi, bukan ditolak; pembatas laju bernama `presensi`; QR per kegiatan dibuat admin **[FAKTA]** | Presensi dobel NIP; jabatan bukan JF (kolom ditambah 2026-11-30) | `AbsensiCheckInTest`, `BatasPresensiTest` |
| FP-05 | Isi otomatis dari NIP | NIP 18 digit (POST `/referensi/nip`) → jabatan, instansi, nama **tersamar** | Sumber DSB `jf/ringkas`; 5/menit dan 300/hari per IP; tidak disimpan, tidak dilog; kosong jika DSB mati; hanya mengisi kolom kosong **[FAKTA]** (ADR 0003) | NIP tak ditemukan → `{ditemukan:false}`; DSB timeout (maks 5 dtk) → diam | `IsiOtomatisNipTest` (data tiruan; belum diuji ke DSB nyata) |
| FP-06 | Konsultasi: ajukan tiket | form (NIP, nama, surel, instansi, jenis, deskripsi ≤2000, jadwal ≥ hari ini) → nomor tiket + surel | 5/menit; nomor tiket dari kode jenis (`buatNomorTiket`) **[FAKTA]** | Surel gagal → tiket tetap terbit, peringatan dilog tanpa isi | `KonsultasiTiketPublikTest`, `KonsultasiBookingEmailGagalTest` |
| FP-07 | Konsultasi: cek tiket/jadwal | nomor tiket persis → status, jadwal, tautan | Pencarian harus nomor tiket persis (bukan parsial); NIP tampil 4 digit akhir; 20/menit **[FAKTA]** | Pencarian parsial → tidak menampilkan hasil | `KonsultasiAnswerTest`, `PrivasiPublikTest` |
| FP-08 | Survei kepuasan | pilihan indikator (skala 1-5) + NIP → jawaban tersimpan | 5/menit. Halaman publik tanpa lencana/hitungan per NIP **[FAKTA]** (ADR 0003) | Jawaban kosong ditolak | `SurveiKepuasanTest`, `SurveiPublikValidasiTest`, `PrivasiPublikTest` |
| FP-09 | Verifikasi dan unduh sertifikat | nomor/NIP → status sah; unduh PDF | 10/menit; halaman verifikasi menampilkan nama tersamar dan tanpa NIP **[FAKTA]** | Sertifikat tercabut/tidak ada | `PrivasiPublikTest`, `JalurSertifikatTest` |
| FP-10 | Repositori JDIH | daftar dan unduh peraturan | Hanya yang berstatus terbit tampil di publik (`Jdihjfk::published`) **[FAKTA]** | - | `RepositoryAdminTest` |
| FP-11 | FAQ dan chat AI | pertanyaan → jawaban | 12/menit; jatuh ke pencarian FAQ bila AI mati; lihat `AI_ENGINE_SPEC.md` **[FAKTA]** | Kunci kosong, kuota habis, timeout | `PengaturanChatTest`, `GeminiKeyRotationTest` |
| FP-12 | Formulir dinamis | form buatan admin → kiriman tersimpan | 5/menit; reCAPTCHA opsional + honeypot **[FAKTA]** | Aksesibilitas label | `FormulirTest`, `AksesibilitasFormulirTest`, `RecaptchaTest` |
| FP-13 | Kontak kami | form → pesan tersimpan | 5/menit **[FAKTA]** | - | `PublicFormsTest` |
| FP-14 | Pencarian | kata kunci → hasil lintas konten | **[ASUMSI]** hanya konten publik | - | belum ada tes khusus |

## 2. Fitur admin

| ID | Nama | Input → Output | Aturan bisnis | Kasus tepi | Kriteria uji |
|---|---|---|---|---|---|
| FA-01 | Login, 2FA, SSO | kredensial → sesi | Login 5/menit; 2FA TOTP opsional; SSO SIASN tersembunyi bila client id kosong **[FAKTA]** | Kode 2FA salah/berulang | `AdminAccessTest`, `SecurityRegressionTest` |
| FA-02 | Peran dan izin | pengguna ↔ peran ↔ izin | Rute memakai `permission:*`; izin khusus integrasi: `kelola-integrasi`, `lihat-status-integrasi` **[FAKTA]** | Pengguna tanpa izin → 403 | `AdminAccessTest`, `AdminUserValidasiTest` |
| FA-03 | Publikasi, layanan, halaman layanan, highlight, FAQ, pengetahuan, profil, organisasi, misi | CRUD | Izin `manage-*` per modul; perubahan tercatat (`Auditable`) | HTML disaring | `HighlightAdminTest`, `PengetahuanTest`, `HalamanAdminSkripTest` |
| FA-04 | Kegiatan, materi, QR presensi | CRUD + unggah materi | Status Aktif/Kuota Penuh/Non Aktif (aturan di `Kegiatan`), moda (daring/luring/hibrida), tanggal mulai/selesai, `batas_presensi` | Kegiatan lama tanpa moda diisi daring (migrasi 2026-11-30) | `NormalisasiKegiatanTest`, `MateriPaparanTest`, `LampiranUploadTest` |
| FA-04a | Notula kegiatan dan rapat internal | Tulis draf, tindak lanjut, sahkan, PDF, hapus draf | Satu notula per kegiatan; rapat internal punya judul, waktu, dan peserta sendiri; setelah sah terkunci, buka kembali mengembalikan ke draf internal; hanya notula kegiatan yang sah boleh tampil publik; butuh `manage-notula` | Kegiatan dihapus: notulanya ikut terhapus | `NotulaKegiatanTest`, `NotulaRapatInternalTest` |
| FA-05 | Presensi, ekspor, statistik | daftar peserta → Excel, dengan kolom Kehadiran (Hadir/Terdaftar) | Admin melihat NIP samar enam awal + empat akhir (`mask_nip`); izin `view-statistik` **[FAKTA]** | - | `KonsultasiStatistikTest`, `KehadiranAdminTest` |
| FA-06 | Konsultasi: jawab tiket | jadwal pasti, tautan, PIC, keterangan → status "Sudah Dijawab" | Status dikirim ke DSB: diajukan, dijadwalkan, dijawab **[FAKTA]** | - | `KonsultasiAnswerTest` |
| FA-07 | Sertifikat: template, pengaturan, terbit | peserta → PDF bernomor | Nomor urut lanjut lintas prefix, reset tahunan opsional; kirim ke MyASN nonaktif bila `MYASN_CERT_URL` kosong **[FAKTA]** | Sertifikat dihapus: nomor tidak bentrok | `JalurSertifikatTest`, `MyAsnPublisherTest` |
| FA-08 | Survei dan indikator | CRUD + statistik | Skala 5; tampil agregat | - | `DatabaseSeederSurveiTest` |
| FA-09 | Jadwal Ujikom | tampilan jadwal dari DSB + isian manual lama (cadangan) | DSB diutamakan; manual dilipat sebagai cadangan **[FAKTA]** | DSB belum memberi izin `jadwal-ukom` → tabel kosong, tidak galat | `JadwalUkomDsbTest`, `JadwalUkomTest` |
| FA-10 | Pengaturan chat AI | pilih provider claude/gemini | Provider diganti dari menu; kunci dari `.env` | Kunci kosong → fallback FAQ | `PengaturanChatTest` |
| FA-11 | Audit log, pengunjung, data pribadi | tampil dan ekspor | **[ASUMSI]** akses dibatasi izin | - | belum ada tes khusus |

## 3. Fitur integrasi (ke dan dari DSB)

| ID | Nama | Input → Output | Aturan bisnis | Kasus tepi | Kriteria uji |
|---|---|---|---|---|---|
| FI-01 | Koneksi DSB | URL dasar, token, timeout → `api_connections` | Token terenkripsi, tak pernah ditampilkan; uji koneksi `ping` **[FAKTA]** | Koneksi nonaktif → antrean menunggu, tidak ditolak | `IntegrasiPusbinTest`, `PaketIntegrasiPusbinTest` |
| FI-02 | Kirim dataset | perubahan tabel → outbox → `POST /api/v1/ingest/{dataset}` | Maks 500 item; `Idempotency-Key`; jadwal ulang 1-480 menit; setelah 9 percobaan sekali sehari **[FAKTA]** | 409 konflik kunci → ditolak permanen; kirim ulang memberi kunci baru | `IntegrasiPusbinTest`, `KirimLayananPembinaanTest` |
| FI-03 | Normalisasi peserta dan kegiatan | data lama → terpetakan ke referensi | Nilai tak terpetakan dikirim sebagai `referensi-usulan` | Jabatan lama tanpa jenjang | `NormalisasiPesertaTest`, `NormalisasiKegiatanTest` |
| FI-04 | Sinkron referensi | DSB → tabel referensi | Berkursor `updated_since`/`after_id`; harian 01:30 **[FAKTA]** | DSB mati → dicoba lagi | `PaketIntegrasiPusbinTest` |
| FI-05 | Sinkron jadwal ukom | DSB → `jadwal_ukom_dsb` | Tiap jam; kursor `generated_at` disimpan hanya setelah sukses **[FAKTA]** | Baris `batal` ikut disalin | `JadwalUkomDsbTest` |
| FI-06 | Ringkasan dari Dashboard | DSB → tampilan admin | Rekap pembinaan + capaian MPPH, tidak disimpan; yang baru mendaftar pun dihitung dibina (keputusan 2026-12-03) | Scope belum diberikan → pesan ramah | `EkosistemTest` |
| FI-07 | Status Integrasi | - → lampu per koneksi + "Perlu tindakan" | Izin `lihat-status-integrasi`; tombol uji koneksi | - | `EkosistemTest` |
| FI-08 | Rekonsiliasi dan pangkas log | terjadwal 03:00 dan 02:00 | Pangkas `api_request_logs` lama | - | `IntegrasiPusbinTest` |

## 4. Celah yang tercatat

- FP-14, FA-11: belum ada tes khusus.
- FP-05 dan FA-09 belum diuji ke DSB sungguhan (menunggu izin scope di DSB).
- Beranda publik belum menampilkan statistik JF, jadwal ukom, dan kebutuhan JF dari DSB (menunggu keputusan pengguna tentang angka yang boleh tampil; ADR 0002).
- Uji di peramban (alur JS isi-dari-NIP, tampilan privasi) belum dilakukan.
