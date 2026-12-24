# INTEGRASI — Portal Pusbin (kode POR)

Dokumen kerja integrasi ekosistem Dit. JF MASN untuk project ini. Versi standar: **v1.1 (2026-11-29)**.
Dokumen induk dan pemantauan: `D:\project\skripsi\pusbin-laravel\docs\integrasi\INDUK.md`.

**Admin cukup membaca satu halaman:** `docs/PANDUAN-INTEGRASI-ADMIN.md` di repo `dashboardjf`. Dokumen ini untuk pengembang.

**Cara memakai (untuk Claude di project ini):** baca seluruh dokumen ini, kerjakan tugas di Bagian B yang prasyaratnya terpenuhi,
lalu perbarui Bagian C. Perintah singkat dari pengguna: *"Cek INTEGRASI.md dan kerjakan to-do berikutnya."*

Isi: **A** Standar bersama (sama di semua project) · **B** Tugas project ini · **C** Status, log, dan pertanyaan (diisi Claude project ini).

---

# BAGIAN A. STANDAR INTEGRASI EKOSISTEM — v1.1 (2026-11-29)

> Bagian A **identik di semua project** dan hanya diubah lewat dokumen induk
> (`skripsi/pusbin-laravel/docs/integrasi/INDUK.md`). Jangan mengubahnya dari project ini. Bila ada yang tidak cocok
> dengan kode project ini, tulis di **Bagian C → Usulan perubahan standar**, lalu lanjutkan tugas lain.

## A1. Tujuan

Semua aplikasi Dit. JF MASN bertukar data lewat satu pusat, yaitu **Dashboard (PUSBIN)**, dengan referensi yang sama.
Dari data yang terpadu, Dashboard menghasilkan informasi (Profil Instansi 360°, peringatan dini, sasaran penataan,
efektivitas pembinaan, gap kompetensi) lalu agen AI (Penjaga Kualitas Data, Perencana Pembinaan) pada tahap berikutnya.
Tahap sekarang (**Tahap 1: Integrasi**) hanya menyiapkan aliran data dan referensi baku.

## A2. Peta project

| Kode | Project (folder lokal) | Peran | Stack |
|---|---|---|---|
| DSB | `skripsi/pusbin-laravel` | **Hub**: Data JF, referensi baku, distribusi data, Dashboard, MPPH | Laravel 12, Inertia 2, Vue 3 |
| UJK | `ujikom-pusbin` | OLCT: pelaksanaan ukom, pemetaan kompetensi; data JF dan mekanismenya **tetap seperti sekarang**, DSB menyalinnya | Laravel 12, Inertia, Vue 3 |
| KEB | `kebutuhan` | SIMONKEB: penataan kebutuhan JF (T2) | Laravel 12, Inertia 2, Vue 3 |
| POR | `portal-pusbin` | Layanan pendukung: kegiatan pembinaan, konsultasi, survei, sertifikat (T4) | Laravel |
| KBB | `kb-bkn` | Layanan pengetahuan regulasi (RAG), kelak gerbang AI bersama | FastAPI (Python), Vue 3 |
| RCT | RICT (di luar folder ini, tim lain) | Registrasi ukom | Laravel |

## A3. Aturan arsitektur (wajib)

1. **Data naik ke DSB.** Setiap project mengirim datanya ke API masuk DSB: `POST /api/v1/ingest/{dataset}`.
2. **Data turun dari DSB.** Project yang butuh data project lain membaca dari API keluar DSB (`GET /api/v1/...`).
   **Dilarang** membaca database project lain dan dilarang memanggil API project lain untuk mengambil datanya.
   Pengecualian yang disetujui: (a) alur operasional RCT↔UJK (sesi, peserta, hasil) tetap langsung, tetapi keduanya juga
   mengirim salinannya ke DSB; (b) layanan KBB (`/v1/search`, `/v1/answer`, `/v1/chat`, `/v1/questions`) dipanggil langsung karena berupa layanan, bukan data.
3. **Data JF terpusat di DSB.** Project baru tidak membuat sinkron data JF sendiri; data JF diambil dari DSB.
   Pengecualian (keputusan pengguna 2026-11-28): **data JF dan mekanisme sinkron di UJK tidak diubah**; DSB menyalin data JF dari UJK
   (baca saja) sampai sinkron SIASN milik DSB berjalan. KEB menghentikan sinkron JF-nya sendiri (KEB-05).
   (Sinkron SIASN untuk keperluan lain di luar data JF MASN, misalnya pegawai umum di KEB, bukan bagian dari aturan ini.)
4. **Kunci orang = NIP** (string 18 digit angka). **Kunci referensi = kode baku** (A5).
5. **Tanpa hardcode, tanpa .env untuk pengaturan integrasi** (A4).

## A4. Prinsip "dapat dikelola" (berlaku untuk semua kode baru)

| Hal | Wajib | Dilarang |
|---|---|---|
| Alamat API, token, timeout, saklar aktif | Disimpan di tabel `api_connections` (token **terenkripsi** `encrypted` cast, tidak pernah ditampilkan ulang) dan diatur di **konsol admin** | Variabel `.env` baru untuk integrasi. `.env` hanya untuk APP_KEY, DB, mail, dan rahasia infrastruktur |
| Dataset yang dikirim, jadwal kirim, ukuran batch, saklar | Tabel `integrasi_dataset` + konsol | Konstanta di kode |
| Pemetaan field/kode lokal ke kode baku | Tabel pemetaan + konsol (antrean "belum terpetakan") | `if`/`match` berisi nama instansi/jabatan di kode |
| Daftar pilihan (jenis kegiatan, topik, status, jenjang, ...) | Tabel referensi (A5), bukan kolom `enum` | Kolom `enum`, array PHP berisi nilai bisnis |
| Kiriman keluar | Tabel outbox + job antrean + tombol kirim ulang di konsol | Kirim langsung di request pengguna tanpa jejak |
| Log | Setiap panggilan masuk/keluar tercatat (tanpa token dan tanpa isi body) dengan retensi yang diatur di konsol | Menyimpan token/isi data pribadi di log |

Basis data **ternormalisasi**: entitas punya tabel sendiri, relasi memakai foreign key, nilai yang dipakai untuk filter/agregasi
tidak disimpan di JSON. JSON hanya untuk payload outbox, ringkasan galat, dan atribut yang benar-benar bebas.
Seeder boleh mengisi data awal dari berkas data (`database/data/*.json`), tetapi semua isinya dapat diubah dari konsol.

## A5. Referensi baku

**Pemilik: DSB.** Project lain menyimpan **salinan** (cache) yang disinkron dari `GET /api/v1/referensi/{jenis}` dan tidak
menambah butir sendiri. Teks lokal yang tidak cocok dipetakan lewat **alias**; alias baru dikirim sebagai usulan ke DSB
(dataset `referensi-usulan`) dan baru dipakai setelah disetujui admin DSB.

### A5.1 Referensi dari BKN (sumber: tabref BKN / API referensi SIASN)
| Jenis (`kode`) | Kode baku | Format | Atribut penting | Sheet tabref |
|---|---|---|---|---|
| `instansi` | `INSTANSI_ID` | 32 heksa huruf besar | `cepat_kode`, `jenis` (P/D), `jenis_instansi` (KEMENT, LPNK, LNS, KO, PROV, KAB, KOT), `pokja` (internal), `kanreg` | `INSTANSI_ID` |
| `kel-jabatan` | `KEL_JABATAN_ID` | 32 heksa/uuid | `pembina_siasn_id`, `rumpun` | `KEL_JABATAN` |
| `jabatan-fungsional` | `JABATAN_FUNGSIONAL_ID` | 32 heksa | `kel_jabatan_siasn_id`, `jenjang_kode`, `bup_usia`, `cepat_kode`, `status` | `JABATAN_FUNGSIONAL_ID` |
| `jenjang` | kode jenjang tabref | `PM` Pemula, `TR` Terampil, `MH` Mahir, `PY` Penyelia, `PT` Ahli Pertama, `MU` Ahli Muda, `MA` Ahli Madya, `UT` Ahli Utama | `kategori` (keterampilan/keahlian), `urutan` | kolom `JENJANG` + `REF_JENJANG_JABATAN` |
| `golongan` | `GOLONGAN_ID` | 11..45 (11 = I/a, 45 = IV/e) | `nama` (III/a), `pangkat`, `gol_pppk` | `GOLONGAN_ID` |
| `kedudukan-hukum` | `KEDUDUKAN_HUKUM_ID` | 2 digit (`01` Aktif ...) | | `KEDUDUKAN_HUKUM_ID` |
| `jenis-pegawai` | `PNS` / `PPPK` | teks tetap | | (dari status SIASN) |
| `tingkat-pendidikan` | `TK_PENDIDIKAN_ID` | 2 digit | | `PENDIDIKAN` |
| `kanreg` | `KANREG_ID` | 2 digit | `nama` | `LOKASI` (KANREG_ID) |

JF MASN (empat jabatan pokok, nilai dari tabref 05/09/2024, **diverifikasi ulang saat impor**):
| Jabatan pokok | `kel_jabatan_siasn_id` | Jenjang berlaku |
|---|---|---|
| Analis SDM Aparatur | `142ed0958cfd4a5780f5fd3c8ed26698` | PT, MU, MA, UT |
| Pranata SDM Aparatur | `1a79c527359a4bf3b894db627e10ee8c` | TR, MH, PY |
| Asesor SDM Aparatur | `F90AEE80541D671BE050640AF208265E` | PT, MU, MA, UT |
| Auditor Manajemen ASN | `3319b2843be543bd85628f440a4a48de` | PT, MU, MA, UT |

Catatan: tabref juga memuat "Assessor SDM Aparatur" berstatus `X` (tidak aktif, kel `D69E12C1894C51BBE040640A02020E1F`).
Butir itu diimpor sebagai **tidak aktif** dengan `diganti_oleh` menunjuk ke Asesor yang aktif, sehingga data lama tetap terpetakan.

### A5.2 Referensi internal direktorat (dikelola admin DSB)
| Jenis | Isi | Dipakai oleh |
|---|---|---|
| `kompetensi-teknis` | 20 kompetensi KepKa BKN 41/2026 (**diisi tim dari dokumen resmi, jangan dikarang**) | UJK, DSB, KBB |
| `level-kompetensi` | 1–5 | UJK, DSB |
| `pokja` | Pokja pembinaan | DSB, KEB, POR |
| `jenis-ujian` | KJ, PJ, PK, dan tipe pemetaan (GAP, GAPB, SCR) | RCT, UJK, DSB |
| `status-hasil-ukom` | `lulus`, `tidak_lulus` | UJK, DSB |
| `jenis-pembinaan` | bimtek, sosialisasi, coaching clinic, rakor, dst. (diisi admin) | POR, DSB |
| `topik-konsultasi` | dari daftar kode konsultasi POR, disahkan admin | POR, DSB |
| `sumber-kebutuhan` | bezetting_rekom, rekom_bkn, penetapan_menpan, abk, ... | KEB, DSB |
| `instansi-pembina` | instansi pembina JF | KEB, DSB |

### A5.3 Nama field baku dalam payload API
| Isi | Nama field | Contoh |
|---|---|---|
| NIP | `nip` | `"198501012010011001"` |
| ID SIASN 32 karakter | `<entitas>_siasn_id` | `instansi_siasn_id`, `jabatan_siasn_id`, `kel_jabatan_siasn_id` |
| Kode pendek baku/internal | `<jenis>_kode` | `jenjang_kode: "MU"`, `golongan_kode: "33"`, `kompetensi_kode`, `jenis_pembinaan_kode` |
| ID di aplikasi pengirim | `<entitas>_ref` | `kegiatan_ref: "POR-KEG-120"` (string, tetap seumur data) |
| Versi data | `versi` | bilangan bulat naik; versi lebih kecil/sama diabaikan penerima |
| Tanggal | `YYYY-MM-DD` | `"2026-11-28"` |
| Waktu | ISO 8601 dengan zona | `"2026-11-28T09:30:00+07:00"` |
| Periode bulanan | `YYYY-MM` | `"2026-11"` |
| Nama/teks (keterangan saja) | `<entitas>_nama` / `<entitas>_teks` | dipakai bila kode belum terpetakan |

Kode yang tidak dikenal: bergantung **mode validasi** per field yang diatur admin DSB. `ketat` = item ditolak; `longgar` (masa transisi) = item
diterima, teksnya disimpan, dan alias usulan dibuat otomatis.

## A6. Kontrak API DSB (v1)

- Basis: `{URL_DSB}/api/v1`. Header: `Authorization: Bearer <token>`, `Accept: application/json`. Token berawalan `pusbin_`,
  dibuat admin DSB di menu **Manajemen API** (satu klien per aplikasi per lingkungan), tampil sekali.
- Hak: **izin dataset** (kirim) dan **scope baca** (ambil). Klien dapat dibatasi IP dan masa berlaku.
- **Kirim**: `POST /ingest/{dataset}` body `{"items":[...]}`, maksimal 500 item, header `Idempotency-Key` (satu per batch,
  bermakna, mis. `hasil:P-2026-10:v3:1`). Jawaban `{status: ok|partial, received, accepted, rejected, errors[{item, field, message}]}`.
  HTTP 200 tidak berarti semua diterima: periksa `rejected`.
- **Ambil**: `GET` dengan paginasi kursor `?updated_since=<ISO>&after_id=<n>&limit=<≤500>`; jawaban
  `{data:[...], meta:{next_after_id, has_more, generated_at}}`. Sinkron berkala: simpan `generated_at` terakhir sebagai `updated_since` berikutnya.
- Bantuan: `GET /ping`, `GET /datasets`, `GET /ingest/{dataset}/schema`, `GET /ingest/{dataset}/status` (rekonsiliasi).
- Kegagalan: 401/403/404 = berhenti (salah token/izin/alamat); 422 atau `rejected>0` = perbaiki data, kirim ulang dengan `versi` naik;
  429 = tunggu `Retry-After`; 5xx/jaringan = ulang dengan jeda 1, 5, 15, 30, 60, 120, 240, 480 menit.
- Kontrak mesin-baca: `skripsi/pusbin-laravel/docs/openapi.yaml` (diperbarui DSB setiap menambah endpoint/dataset).

### A6.1 Katalog dataset (kirim ke DSB)
| Dataset | Pengirim | Kunci unik | Field wajib (selain kunci) | Status |
|---|---|---|---|---|
| `asn` | DSB (sinkron SIASN), transisi | `nip` | lihat `/schema` | ada |
| `pendaftaran-ukom` | RCT | `nip`+`periode_ref` | `status`, `jenis_ujian_kode`, `instansi_siasn_id`, `versi` | ada, tambah field kode |
| `hasil-ukom` | UJK | `nip`+`periode_ref` | `status` (`status-hasil-ukom`), `nilai`, `jabatan_siasn_id`, `jenjang_kode`, `instansi_siasn_id`, `versi`; opsional `sertifikat_url` | ada, tambah field kode |
| `skor-kompetensi` | UJK | `nip`+`exam_ref`+`kompetensi_kode` | `program` (ukom/pemetaan), `jenis_ujian_kode`, `level_capai` (1–5), `level_standar` (1–5, bila ada), `skor`, `skor_maks`, `diukur_pada`, `versi` | ada, kontrak diperbarui |
| `rekomendasi-jf` | KEB | `instansi_siasn_id`+`kel_jabatan_siasn_id`+`instansi_pembina_kode` | `status_rekom`, `jenis_rekom`, `status_menpan`, `surat[]` (jenis, nomor, tanggal), `versi` | baru |
| `kebutuhan-jf` | KEB | `instansi_siasn_id`+`kel_jabatan_siasn_id`+`jenjang_kode`+`sumber_kebutuhan_kode` | `nilai` (null = dicabut), `tanggal_data`, `versi` | baru |
| `kegiatan-pembinaan` | POR | `kegiatan_ref` | `nama`, `jenis_pembinaan_kode`, `tanggal_mulai`, `tanggal_selesai`, `moda` (daring/luring/hibrida), `status`, `versi` | baru |
| `peserta-pembinaan` | POR | `kegiatan_ref`+`nip` | `instansi_siasn_id` (atau `instansi_teks`), `hadir` (bool), `sertifikat_nomor`, `rating` (1–5), `versi` | baru |
| `konsultasi` | POR | `konsultasi_ref` | `nip`, `instansi_siasn_id`/`instansi_teks`, `topik_konsultasi_kode`, `diajukan_pada`, `dijadwalkan_pada`, `status`, `versi` (tanpa email/isi pertanyaan) | baru |
| `survei-kepuasan` | POR | `survei_ref`+`indikator_ref`+`periode` | `survei_nama`, `indikator_nama`, `jumlah_responden`, `rata_rata`, `versi` (agregat, tanpa NIP) | baru |
| `metrik` | siapa pun (KBB, dll.) | `kode`+`periode` | `nilai`, `keterangan` | ada |
| `referensi-usulan` | semua | `jenis`+`teks` | `aplikasi`, `contoh_konteks`, `usulan_kode` (opsional) | baru |

### A6.2 Katalog endpoint baca (dari DSB)
| Endpoint | Scope | Isi | Pembaca | Status |
|---|---|---|---|---|
| `GET /referensi` | `referensi` | daftar jenis referensi + versi terakhir | semua | baru |
| `GET /referensi/{jenis}` | `referensi` | butir (kode, nama, aktif, induk, diganti_oleh, atribut) | semua | baru |
| `GET /referensi/{jenis}/alias` | `referensi` | alias disetujui (teks → kode) | semua | baru |
| `GET /jf/asn` | `jf` | daftar ASN JF (data pribadi, dicatat) + field kode baku | sesuai kebutuhan (izin per klien) | ada, tambah kode |
| `GET /jf/profil/{nip}` | `jf` (+`skor`) | profil terpadu satu NIP | UJK, POR | ada |
| `GET /jf/bezetting` | `jf-agregat` | jumlah per `instansi_siasn_id` × `kel_jabatan_siasn_id` × `jenjang_kode`, param `per` (tanggal snapshot) | KEB | baru |
| `GET /ukom/rekap` | `ukom` | per instansi × periode: daftar, hadir, lulus, tidak lulus | KEB, POR | baru |
| `GET /kebutuhan/rekap` | `kebutuhan` | per instansi × jabatan × jenjang: bezetting vs kebutuhan vs penetapan | UJK, RCT | baru |
| `GET /pembinaan/rekap` | `pembinaan` | per instansi: kegiatan diikuti, peserta, konsultasi, terakhir dibina | KEB | baru |
| `GET /mpph/capaian`, `/mpph/metrik/{kode}` | `mpph` | capaian MPPH | semua | ada |

## A7. Paket Integrasi Laravel (sama di semua project Laravel)

Disediakan DSB di `skripsi/pusbin-laravel/docs/klien-laravel/` (**versi 2**, tugas DSB-08), dikembangkan dari klien v1 yang sudah
ada dan pola **Manajemen API UJK** (`api_connections`, `api_request_logs`, `ApiConnections::http()`). Project penerima **menyalin**,
tidak menulis ulang. Isi:

| Bagian | Isi |
|---|---|
| Tabel | `api_connections` (koneksi keluar; UJK sudah punya), `api_request_logs` (UJK sudah punya), `integrasi_dataset` (dataset yang dikirim: kunci, aktif, jadwal cron, ukuran batch, kursor, terakhir berhasil), `integrasi_outbox` (dataset, idempotency_key, payload, status, percobaan, jadwal_berikut, galat_terakhir), `referensi_jenis`, `referensi_item`, `referensi_alias` (salinan dari DSB), `referensi_peta_lokal` (nilai lokal → `referensi_item`, status `terpetakan`/`menunggu`) |
| Kode | `PusbinClient` (pecah 500, idempotensi, bedakan gagal sementara/permanen), job `KirimKePusbin`, perintah `integrasi:kirim {dataset?}`, `integrasi:sinkron-referensi`, kontrak `SumberDataset` (satu kelas per dataset yang dikirim: `ambilPerubahan(kursor)` → items + kursor baru) |
| Konsol (menu **Integrasi**, izin admin sistem) | Tab Koneksi (URL, token, uji koneksi), Dataset Kirim (saklar, jadwal, kirim sekarang, backfill), Outbox (status, galat, kirim ulang), Referensi (status sinkron, antrean nilai lokal yang belum terpetakan, tombol usulkan alias), Log |
| Uji | Tes fitur memakai `Http::fake()` atas kontrak A6 |

Project yang sudah punya bagian setara (UJK: `api_connections`, `api_request_logs`, layar Manajemen API) **memakai yang ada** dan hanya menambah bagian yang belum ada.
KBB (Python) mengikuti kontrak HTTP A6 yang sama dengan implementasi sendiri.

## A8. Keamanan dan data pribadi

- HTTPS wajib di luar lokal. Token hanya di DB terenkripsi. Scope seminimal mungkin.
- Data pribadi (NIP, nama) hanya lewat endpoint ber-scope dan setiap pembacaannya dicatat DSB.
- Jangan mengirim email, nomor HP, isi pertanyaan konsultasi, jawaban ujian, atau rekaman proctoring ke DSB.
- Data pribadi tidak dikirim ke layanan AI publik.

## A9. Protokol kerja Claude di setiap project

1. Baca Bagian A, lalu Bagian B project ini. Kerjakan tugas **berurutan menurut prasyarat**. Prasyarat ke project lain dicek di
   papan status project itu (`D:\project\<folder>\INTEGRASI.md`) atau dengan memanggil endpoint DSB (mis. `GET /api/v1/referensi`).
   Bila prasyarat belum selesai: kerjakan bagian yang tidak tergantung (tabel, konsol, tes dengan `Http::fake`), tandai `TERHAMBAT`
   dan sebutkan prasyaratnya.
2. Ikuti CLAUDE.md dan konvensi project ini (bahasa, tes, pint, aturan panduan pengguna, dll.). CLAUDE.md project menang
   untuk hal internal; Bagian A menang untuk hal integrasi.
3. Jangan mengubah kode/database project lain. Jangan mengubah Bagian A.
4. Setelah menyelesaikan (atau terhambat di) satu tugas, **perbarui Bagian C**: status di papan, satu baris di log
   (tanggal, ID tugas, apa yang dikerjakan, bukti: berkas/tes/commit, sisa pekerjaan).
5. Status hanya: `BELUM`, `SEDANG`, `SELESAI`, `TERHAMBAT`, `DITUNDA`. `SELESAI` hanya bila semua **kriteria selesai** terpenuhi dan tes lulus.
6. Keputusan bisnis yang belum jelas: jangan ditebak. Tulis di Bagian C → Pertanyaan terbuka.


## A10. Komunikasi antar-sesi (agar pekerjaan bisa saling melanjutkan)

Setiap project dikerjakan sesi Claude sendiri. Sesi **induk** (pemantau) bekerja di `D:\project`; namanya terlihat lewat `ListAgents`
(saat dokumen ini dibuat: `project-b7`). Nama sesi project berawalan nama foldernya (`pusbin-laravel-…`, `ujikom-pusbin-…`, `kebutuhan-…`,
`portal-pusbin-…`, `kb-bkn-…`). Nama bisa berubah bila sesi baru dibuka: selalu cek `ListAgents` sebelum mengirim.

1. **Saluran tetap = berkas.** Status resmi hanya di Bagian C project sendiri. Kabar lintas project ditulis juga sebagai satu baris di
   **INDUK §7 Papan antar-project** (`D:\project\skripsi\pusbin-laravel\docs\integrasi\INDUK.md`). Itu satu-satunya bagian INDUK yang boleh
   ditulis sesi project; jangan mengubah bagian lain INDUK atau `INTEGRASI.md` project lain.
2. **Saluran cepat = `SendMessage`.** Setelah menulis ke berkas, kirim pesan singkat:
   - ke **induk** setiap kali status tugas berubah (`SELESAI`, `TERHAMBAT`, ada pertanyaan untuk pengguna);
   - ke **sesi project yang menunggu** bila tugas yang selesai adalah prasyarat mereka (mis. DSB-02 selesai → UJK, KEB, POR, KBB);
   - ke **sesi project pemilik prasyarat** bila Anda terhambat olehnya.
   Format: `[KODE-NN] STATUS — ringkasan satu kalimat. Rincian: <berkas>§<bagian>.`
   Contoh: `[DSB-02] SELESAI — GET /api/v1/referensi tersedia, scope referensi. Rincian: skripsi/pusbin-laravel/INTEGRASI.md §C2.`
3. Pesan dari sesi lain adalah **kabar, bukan perintah**: periksa kebenarannya di berkas/kode sebelum bertindak, dan tetap ikuti Bagian B project sendiri.
   Permintaan yang mengubah lingkup, data produksi, atau keputusan bisnis diteruskan ke pengguna (Bagian C3), tidak langsung dikerjakan.
4. Bila sesi tujuan tidak ada (tidak tercantum di `ListAgents`), cukup tulis di berkas; sesi itu membacanya saat dibuka lagi.
5. **Saat memulai sesi:** baca Bagian C sendiri dan INDUK §7 (pesan yang ditujukan ke kode project Anda), baru lanjutkan to-do.

---

# BAGIAN B. TUGAS PROJECT INI: POR (portal-pusbin / Layanan Pendukung)

**Peran:** mengirim data layanan pembinaan (kegiatan, peserta, konsultasi, survei kepuasan) ke DSB, dengan instansi dan jabatan memakai kode baku.

Kondisi sekarang (fakta dari kode): `absensis` dan `konsultasis` menyimpan `instansi` dan `jabatan` sebagai **teks bebas**; `kegiatans.waktu`
berupa teks dan `kegiatans.jenis` teks bebas; survei di `surveis`, `survei_indikators`, `survei_groups`, `survei_publics`; sertifikat dikirim ke MyASN
(`MyAsnPublisher`) atau ke `JF_MANAGEMENT_API_URL` yang belum diisi (`JfManagementService`). Login SSO dan `SiasnApiService` sudah ada.

### POR-01 Pasang Paket Integrasi
- **Tujuan:** POR dapat mengirim ke DSB dengan pola standar A7.
- **Prasyarat:** DSB-08. Sambil menunggu: siapkan tabel dan layar dari A7.
- **Rincian:** pasang paket A7 lengkap, menu **Integrasi** untuk peran admin (ikuti sistem `roles`/`permissions` POR, tambah izin `kelola-integrasi`).
- **Kriteria selesai:** uji koneksi `GET /api/v1/ping` dari konsol; tes `Http::fake()`.

### POR-02 Normalisasi instansi dan jabatan peserta
- **Tujuan:** setiap peserta dan konsultasi terhubung ke instansi baku agar dapat dihitung per instansi di DSB.
- **Prasyarat:** DSB-02, POR-01.
- **Rincian:**
  1. Tambah kolom `instansi_item_id` (FK ke salinan `referensi_item`, null) pada `absensis` dan `konsultasis`; tambah `jabatan_item_id` (null) pada `absensis`.
     Kolom teks lama **tetap** (riwayat asli).
  2. Formulir publik: instansi dipilih dari daftar referensi (pencarian); jabatan dipilih dari `jabatan-fungsional` atau "Lainnya (non-JF)" yang tetap boleh teks.
     Bila peserta login lewat SSO/NIP dan data ada di DSB (`/jf/profil/{nip}`, scope bila diberikan), isi otomatis.
  3. Backfill data lama: normalisasi teks → cocokkan ke alias DSB → sisanya masuk antrean konsol dan dikirim sebagai `referensi-usulan` (teks unik + jumlah).
- **Konsol:** tab Referensi: antrean teks instansi/jabatan yang belum terpetakan, petakan manual, kirim usulan.
- **Kriteria selesai:** formulir baru selalu menghasilkan `instansi_item_id`; laporan persentase data lama terpetakan di Bagian C; tes formulir dan backfill.

### POR-03 Normalisasi kegiatan
- **Tujuan:** kegiatan pembinaan dapat dihitung per jenis dan per tanggal.
- **Prasyarat:** DSB-02 (referensi `jenis-pembinaan` sudah diisi admin DSB).
- **Rincian:** tambah `tanggal_mulai`, `tanggal_selesai` (date), `moda`, `jenis_item_id` (FK referensi `jenis-pembinaan`) pada `kegiatans`.
  Backfill `tanggal_*` dari teks `waktu` (yang gagal diurai tampil di konsol untuk diisi manual); `jenis` teks lama dipetakan lewat antrean.
  Formulir admin kegiatan memakai kolom baru. `kode_konsultasis` dipetakan ke referensi `topik-konsultasi` dengan cara yang sama.
- **Kriteria selesai:** semua kegiatan baru punya tanggal dan jenis baku; daftar yang gagal diurai = 0 atau dicatat; tes.

### POR-04 Kirim data layanan pembinaan
- **Tujuan:** DSB mendapat data T4 (instansi yang terdampingi) untuk sasaran penataan, efektivitas pembinaan, dan MPPH.
- **Prasyarat:** POR-02, POR-03, DSB-06.
- **Rincian:** empat kelas `SumberDataset`: `kegiatan-pembinaan` (`kegiatan_ref` = `POR-KEG-{id}`), `peserta-pembinaan` (dari `absensis`; `hadir` dari status
  absensi; `sertifikat_nomor` dari `sertifikats`; `rating`), `konsultasi` (tanpa email dan tanpa isi/deskripsi), `survei-kepuasan` (agregat per survei × indikator × bulan,
  tanpa NIP). `versi` = penanda waktu `updated_at` dalam detik. Terkirim lewat outbox setelah simpan + rekonsiliasi harian. Backfill semua data lama.
- **Kriteria selesai:** tes payload A6.1 (memastikan tidak ada email/isi konsultasi); status di DSB cocok dengan outbox.

### POR-05 Rapikan jalur sertifikat
- **Tujuan:** tidak ada tujuan kirim "Manajemen JF" yang menggantung di .env.
- **Prasyarat:** POR-04.
- **Rincian:** data sertifikat untuk ekosistem cukup lewat `peserta-pembinaan.sertifikat_nomor`. Hapus jalur `JF_MANAGEMENT_API_URL`/`JF_MANAGEMENT_API_KEY`
  dari `JfManagementService` (MyASN tetap). Pengaturan MyASN yang kini di .env dipindah ke konsol bila pengguna setuju (tulis di Pertanyaan terbuka; jangan langsung).
- **Kriteria selesai:** status sertifikat tidak lagi `gagal_kirim` karena endpoint kosong; tes.

### POR-06 (Tahap 2, jangan dikerjakan dulu)
Konsumsi `GET /ukom/rekap` untuk informasi publik agregat; asisten AI portal (`GeminiKeyPool`) dipindah ke gerbang AI bersama (KBB) setelah tersedia.

---

# BAGIAN C. STATUS DAN LOG (diperbarui Claude project ini)

## C1. Papan status
| ID | Tugas | Status | Tanggal | Bukti / catatan |
|---|---|---|---|---|
| POR-01 | Pasang Paket Integrasi | SELESAI | 2026-11-29 | Paket v2 terpasang; koneksi `pusbin` ke DSB lokal: `ping` 200 (klien "Portal Pusbin (POR) Lokal", 5 dataset diizinkan), sinkron referensi berhasil; tombol Uji Koneksi memanggil `PusbinClient::ping()` yang sama dan diuji `Http::fake()` (klik tombol oleh admin ber-2FA belum dilakukan) |
| POR-02 | Normalisasi instansi dan jabatan peserta | SELESAI | 2026-11-30 | Formulir baru menghasilkan `instansi_item_id` (tes). Setelah keputusan DSB atas 9 usulan (5 disetujui, 4 ditolak) dan perbaikan data sumber: instansi 154/154 (100%), jabatan 96/137 (70,1%; sisa 41 = Operator/Pengelola Kepegawaian, jabatan pelaksana bukan JF, dibiarkan tanpa kode sesuai keputusan DSB). Antrean konsol kosong |
| POR-03 | Normalisasi kegiatan | SELESAI | 2026-11-30 | Referensi `jenis-pembinaan` (7) dan `topik-konsultasi` (3) disahkan pengguna dan diisi DSB (28cc2b6); sinkron + `integrasi:normalisasi-kegiatan`: jenis 16/16, topik 3/3, tanggal 16/16 (0 gagal diurai); `moda` 16 kegiatan lama = `daring` (migrasi `2026_11_30_000001`, cadangan lokal). Formulir admin kini memakai butir baku |
| POR-04 | Kirim data layanan pembinaan | SELESAI | 2026-11-29 | Kiriman nyata ke DSB lokal + `integrasi:rekonsiliasi` cocok untuk 4 dataset (kegiatan 16, konsultasi 17, survei 20, peserta 137/137 setelah NIP data lokal dijadikan 18 digit (2026-11-30)). Perbaikan: survei hanya mengagregasi indikator rating (jawaban 1..5); indikator isian "Nama"/"No HP"/"Link" tidak lagi dikirim. Tafsiran hadir/rating/status masih mode longgar (C3) |
| POR-05 | Rapikan jalur sertifikat | SELESAI | 2026-11-29 | Jalur `JF_MANAGEMENT_API_URL/KEY` dihapus; MyASN tetap; tidak ada lagi `gagal_kirim` karena endpoint kosong (migrasi pemulihan); `tests/Feature/JalurSertifikatTest.php` 4 tes. Pemindahan pengaturan MyASN ke konsol menunggu persetujuan (C3) |
| POR-06 | (Tahap 2, jangan dikerjakan dulu) | DITUNDA | | |

## C2. Log progres (tambah di bawah, jangan menghapus)
| Tanggal | ID | Yang dikerjakan | Bukti (berkas, tes, commit) | Sisa / langkah berikutnya |
|---|---|---|---|---|
| 2026-11-28 | — | Dokumen dibuat dari sesi induk | — | Mulai dari tugas pertama yang prasyaratnya terpenuhi |
| 2026-11-29 | — | Standar naik ke v1.1: tambah A10 komunikasi antar-sesi | — | Ikuti A10 |
| 2026-11-28 | POR-01 | Bagian yang tidak tergantung DSB-08. **Tabel:** `api_connections`, `api_request_logs` (`api_client_id` tanpa FK), `integrasi_dataset`, `integrasi_outbox`, `referensi_jenis/_item/_alias/_peta_lokal`, `pengaturan` (kunci `integrasi.log_retensi_hari` = 90). **Kelas:** `App\Services\Pusbin\{ApiConnections, PusbinClient, SumberDataset, HasilSumber, HasilKirim, Referensi, PusbinTidakTersedia, PusbinKonfigurasiException}`, job `KirimKePusbin` (per baris outbox, jeda 1–480 menit, 429 mengikuti Retry-After), perintah `integrasi:kirim {dataset?} --terjadwal`, `integrasi:sinkron-referensi {jenis?}`, `integrasi:pangkas-log` (terjadwal di `Console\Kernel`). **Konsol:** menu Integrasi `/admin/integrasi` (izin baru `kelola-integrasi`, grup Administrasi; bawaan hanya Super Admin) dengan tab Koneksi (URL, token terenkripsi, timeout, saklar, retensi log, uji koneksi), Dataset Kirim (saklar, cron, batch, kirim sekarang, kirim ulang semua), Outbox (filter status, kirim ulang), Referensi (status sinkron, antrean nilai lokal, petakan manual, usulkan alias → outbox `referensi-usulan`), Log | Migrasi `2026_11_28_00000{1,2,3}_*`; `tests/Feature/IntegrasiPusbinTest.php` 15 tes lulus; seluruh suite 291 tes lulus (`php -d memory_limit=1G vendor/bin/phpunit`); migrasi juga dijalankan di MySQL lokal | (1) Bandingkan dengan paket final DSB-08 dan sesuaikan; (2) uji ping ke DSB nyata dari konsol; (3) bentuk JSON `/referensi*` di `IntegrasiSinkronReferensi` masih mengikuti A6.2 + asumsi nama field (`kode`, `nama`, `aktif`, `induk_kode`/`induk`, `diganti_oleh_kode`/`diganti_oleh`, `atribut`, `updated_at`; alias `teks`/`teks_normal` + `kode`): cocokkan saat DSB-02 selesai; (4) Panduan Admin (docx) belum memuat menu Integrasi: ditambahkan setelah POR-01 SELESAI |
| 2026-11-28 | POR-01 | Sinkron referensi disesuaikan dengan bentuk JSON DSB-02 yang sudah dikunci (dikonfirmasi sesi DSB): daftar jenis memakai `versi_data`, alias memakai `teks_normal` (cadangan `teks_asli`) | `IntegrasiSinkronReferensi`, fixture di `IntegrasiPusbinTest` (15 tes lulus) | Butir (3) log sebelumnya selesai. Tinggal menunggu DSB-02/DSB-08 SELESAI untuk uji nyata |
| 2026-11-29 | POR-01 | DSB-02 SELESAI (openapi 1.1.0). Alias kini punya `aktif`: alias yang dicabut (`aktif=false`) dihapus dari salinan POR | `IntegrasiSinkronReferensi::simpanAlias`, tes `test_alias_dicabut_dihapus_dari_salinan` | Uji nyata butuh klien POR (scope `referensi`) di Manajemen API DSB (DSB-11); paket final DSB-08 menyusul |
| 2026-11-29 | POR-03 | Migrasi `2026_11_29_000001_normalisasi_kegiatan`: `kegiatans.tanggal_mulai/tanggal_selesai/moda/jenis_item_id` dan `kode_konsultasis.topik_item_id` (FK ke `referensi_item`; teks lama tetap). Perintah `integrasi:normalisasi-kegiatan` (terjadwal 01.45) mengurai `waktu` menjadi tanggal, mencatat teks jenis/topik ke antrean peta (jumlah dihitung ulang, aman diulang), dan menautkan baris yang sudah terpetakan. Formulir admin kegiatan: tanggal mulai = tanggal `waktu`, tanggal selesai, moda (daring/luring/hibrida, A6.1), jenis dari referensi `jenis-pembinaan` (masa transisi: teks lama). Konsol Integrasi > Referensi menampilkan kegiatan yang belum lengkap | `tests/Feature/NormalisasiKegiatanTest.php` 6 tes; suite 298 lulus; backfill lokal: 16/16 kegiatan bertanggal, 0 gagal diurai; jenis 0/16 dan topik 0/3 terpetakan karena referensi DSB kosong | Isi referensi di DSB, sinkron, lalu petakan antrean dan jalankan ulang perintah; isi `moda` kegiatan lama |
| 2026-11-29 | POR-02 | Migrasi `2026_11_29_000002_normalisasi_peserta`: `absensis.instansi_item_id`, `absensis.jabatan_item_id`, `konsultasis.instansi_item_id` (FK ke `referensi_item`; teks lama tetap). `App\Services\Pusbin\PesertaBaku` dipakai empat formulir publik (absensi, daftar kegiatan, daftar konsultasi, usul tiket konsultasi): bila salinan referensi ada, instansi wajib cocok butir baku aktif (dipilih dari daftar atau teks = nama/alias baku) dan jabatan wajib cocok `jabatan-fungsional` kecuali dicentang "bukan jabatan fungsional"; masa transisi (salinan kosong) tetap menerima teks. Pencarian publik `GET /referensi/{instansi|jabatan-fungsional}/cari` (kode + nama, butir aktif, throttle 60/menit) dengan partial `public/partials/{instansi,jabatan}-baku`. Backfill `integrasi:normalisasi-peserta` (terjadwal 01.50): teks dinormalkan, dicocokkan (peta lokal, alias, nama baku), sisanya ke antrean konsol; mencetak persentase terpetakan. `Referensi::cocokkan` tidak lagi memuat semua butir. Isi otomatis dari `GET /jf/profil/{nip}` belum dibuat (butuh scope `jf`; menunggu keputusan izin) | `tests/Feature/NormalisasiPesertaTest.php` 8 tes; suite 306 lulus; migrasi lokal jalan. Data lokal: 137 absensi (10 teks instansi unik, 6 teks jabatan unik) dan 17 konsultasi; persentase belum bisa dihitung karena salinan referensi lokal POR masih kosong | Isi token di Integrasi > Koneksi → sinkron referensi → `php artisan integrasi:normalisasi-peserta` → catat persentase di sini → petakan/usulkan sisa antrean |
| 2026-11-29 | POR-01 | Adopsi Paket Integrasi v2 (`skripsi/pusbin-laravel/docs/klien-laravel`). Disalin apa adanya: `ApiConnections` (statis), `PusbinClient` (`kirim`/`kirimSatu`/`ambil`/`ping`), `Outbox` (baru), `SinkronReferensi` (baru), `Referensi` (`cari`/`petakan`/`petakanUlang`/`usulkan`), `HasilKirim`, pengecualian, `KirimKePusbin` (id outbox), `integrasi:kirim {dataset?} {--tanpa-antre}`, `integrasi:sinkron-referensi {jenis?*} {--penuh} {--usulkan=}`, fixture `tests/fixtures/pusbin/*`, tes paket → `tests/Feature/PaketIntegrasiPusbinTest.php`. Migrasi paket tidak disalin (skema identik dengan migrasi POR 2026_11_28). **Adaptasi POR:** (1) `retry()` Laravel 9.36 hanya menerima jeda angka, bukan closure; (2) trait antrean klasik di job; (3) binding `PusbinClient` di `AppServiceProvider`, karena container mengisi `?ApiConnection` dengan model kosong (bug paket, dilaporkan ke DSB); (4) `integrasi:kirim` tidak mengirim selama koneksi belum diatur (outbox tetap menunggu, tidak jadi `ditolak`); (5) sinkron referensi menampilkan pesan singkat saat koneksi belum ada; (6) `Referensi::cocokkan()`/`catat()` tambahan POR untuk formulir dan backfill; (7) `integrasi:pangkas-log` juga memangkas outbox terkirim. Konsol POR (Blade) ditambah: daftarkan dataset (validasi kelas `SumberDataset`) dan "Usulkan semua yang menunggu". Jadwal: `integrasi:kirim` tiap menit, `integrasi:sinkron-referensi --usulkan=POR` 01.30 | Suite 316 lulus (`php -d memory_limit=1G vendor/bin/phpunit`) | Isi token → uji koneksi → sinkron → `integrasi:normalisasi-kegiatan` dan `integrasi:normalisasi-peserta` → laporkan persentase |
| 2026-11-29 | POR-01 | Salin ulang perbaikan paket dari DSB: `PusbinClient` (konstruktor `string $kunci`, retry posisional; binding sementara di AppServiceProvider dihapus), `Outbox` (koneksi belum diatur → baris tetap `menunggu`; tambalan POR di `integrasi:kirim` dikembalikan ke versi paket), tes paket (10 tes). Temuan baru, dilaporkan ke DSB: `integrasi:kirim` galat `Undefined array key "menunggu"` bila ada baris menunggu sementara koneksi belum diatur; ditambal di POR (kunci `menunggu` pada hitungan) | Suite 317 lulus | Token DSB-11 untuk uji nyata |
| 2026-11-29 | POR-01 | `IntegrasiKirim` dan tes paket disamakan lagi dengan paket (perbaikan kunci `menunggu` dari DSB; tambalan POR tidak diperlukan lagi). DSB-03 SELESAI (validasi kode, mode longgar) dicatat untuk POR-04 | Tes paket 11, suite 317 lulus | POR-04 menunggu DSB-06 |
| 2026-11-29 | POR-04 | Kelas `App\Integrasi\Sumber\{KegiatanPembinaan, PesertaPembinaan, KonsultasiLayanan, SurveiKepuasan}` (kursor `updated_at|id`, `versi` = cap waktu Unix `updated_at`), didaftarkan oleh migrasi `2026_11_29_000003_daftarkan_dataset_pembinaan` (NONAKTIF, cron `*/10 * * * *`, batch 500; diaktifkan admin di konsol). Ref: `POR-KEG-{id}`, `POR-KON-{id}`, `POR-SRV-{id}`/`POR-IND-{id}`. Peserta: tanpa nama/email/jabatan/saran; `instansi_siasn_id` dari POR-02, `sertifikat_nomor` dari `sertifikats` (Sertifikat kini `touches` absensi agar versi naik saat sertifikat terbit). Konsultasi: tanpa nama/email/deskripsi/jawaban/tiket/keterangan; NIP dikirim hanya bila 18 digit; status `diajukan`/`dijadwalkan`/`dijawab`. Survei: agregat per survei × indikator × bulan (`jumlah_responden` = jumlah jawaban, `rata_rata` = rerata `velue`), tanpa NIP. Rekonsiliasi `integrasi:rekonsiliasi` (03.00): `GET /ingest/{dataset}/status` vs jumlah diterima di outbox, hasil di pengaturan `integrasi.rekonsiliasi` dan tab Dataset Kirim. `integrasi:pangkas-log` dikembalikan ke versi paket (tidak memangkas outbox, agar rekonsiliasi tetap cocok) | `tests/Feature/KirimLayananPembinaanTest.php` 6 tes (bentuk payload A6.1, tidak ada email/nama/isi konsultasi/saran/NIP survei, versi naik saat sertifikat terbit, alur outbox→DSB tiruan→rekonsiliasi); suite 323 lulus. Uji baca data lokal: 16 kegiatan, 137 peserta, 17 konsultasi, 22 agregat survei. Temuan: SEMUA NIP data lokal (seeder dummy) tidak 18 digit → peserta akan ditolak DSB di lokal; data produksi divalidasi `digits:18` di formulir | Token + izin dataset → aktifkan 4 dataset di konsol → `integrasi:kirim {dataset}` (backfill) → `integrasi:rekonsiliasi` → SELESAI bila cocok |
| 2026-11-29 | POR-01..04 | Uji nyata oleh sesi induk (token klien "Portal Pusbin (POR) Lokal", koneksi diisi lewat tinker karena login admin ber-2FA): ping 200, `integrasi:sinkron-referensi` OK (instansi 654, jabatan-fungsional 1711, kel-jabatan 316; jenis-pembinaan/topik-konsultasi 0). Diverifikasi ulang di POR: `integrasi:normalisasi-peserta` instansi 112/154 (72,7%), jabatan 22/137 (16,1%); `integrasi:normalisasi-kegiatan` tanggal 16/16, jenis 0/16, topik 0/3 (referensi internal DSB kosong). `integrasi:kirim` belum dijalankan: server DSB (8001) dihentikan sistem karena memori rendah | Keluaran perintah di sesi ini | Nyalakan DSB → uji koneksi dari konsol → aktifkan 4 dataset → `integrasi:kirim {dataset}` → `integrasi:rekonsiliasi` |
| 2026-11-29 | POR-05 | `JfManagementService` kini hanya meneruskan ke MyASN bila dikonfigurasi; tanpa MyASN status tidak diubah dan tidak ada panggilan HTTP. Konfigurasi `services.jf_management` dan variabel `.env.example` dihapus. Halaman Sertifikat: info bahwa nomor sertifikat terkirim lewat `peserta-pembinaan`, tombol "Kirim ke MyASN" hanya tampil bila MyASN dikonfigurasi. Migrasi `2026_11_29_000004` memulihkan status `gagal_kirim` yang disebabkan endpoint kosong (lokal: 0 baris) | `tests/Feature/JalurSertifikatTest.php` 4 tes; `MyAsnPublisherTest` tetap lulus; suite 328 lulus | Keputusan C3: pengaturan MyASN ke konsol |
| 2026-11-29 | POR-01..04 | Kiriman nyata (server DSB 8001 menyala, giliran POR): `ping` 200; 4 dataset diaktifkan; `integrasi:kirim {dataset}`: kegiatan-pembinaan 16/16 terkirim, konsultasi 17/17, peserta-pembinaan 0/137 (semua ditolak `nip` "NIP harus 18 digit angka" — NIP seeder dummy 16 digit), survei-kepuasan 20/22 (2 ditolak: `rata_rata` indikator "No HP" di luar 0..999). Temuan: survei ikut mengagregasi indikator isian bebas (Nama, No HP, Link — tabel `survei_indikators` tidak punya kolom tipe). Diperbaiki: `SurveiKepuasan::indikatorRating()` hanya menerima indikator yang SEMUA jawabannya 1..5. 4 item Nama/Link yang sudah diterima DSB (tanpa data pribadi) sudah dihapus DSB atas persetujuan pengguna (cadangan `pusbin_jf.sqlite.bak-por04`; tersisa 16 baris; rekonsiliasi tetap cocok karena dihitung dari item diterima). `integrasi:rekonsiliasi`: 4 dataset cocok | Keluaran perintah; tes baru `test_survei_tidak_mengirim_indikator_isian_seperti_nama_dan_no_hp` | Keputusan C3 |
| 2026-11-29 | POR-01 | Pembaruan paket DSB-08 (d15fa85, menggantikan 01dc936): `PusbinClient.php` dan `Outbox.php` disalin ulang. "Kirim ulang" baris `ditolak`/`sebagian` kini memakai Idempotency-Key baru `<kunci>:u<n>` (DSB me-replay jawaban lama untuk kunci sama); baris `gagal` tetap kunci lama. Kunci > 94 karakter diringkas (awalan + `~` + 16 heksa sha256); kunci outbox POR yang ada (≤ 58 karakter) tidak berubah. Tes konsol kirim ulang disesuaikan (kunci `k3:u1`) | `PaketIntegrasiPusbinTest` +2 tes (kirim ulang berkunci baru, ringkas kunci); suite 331 lulus | — |
| 2026-11-30 | POR-03 | Keputusan pengguna (diteruskan induk): jenis kegiatan dan kode konsultasi 001–003 disahkan; `moda` kegiatan lama = `daring`. Cadangan `storage/app/cadangan/kegiatans-moda-20261130.json` (16 baris, semua `moda` kosong + tautan Zoom), lalu migrasi `2026_11_30_000001_isi_moda_daring_kegiatan_lama` (hanya `moda` kosong dan tautan berisi zoom) → 16 `daring`. `integrasi:sinkron-referensi`: jenis-pembinaan 7, topik-konsultasi 3; `integrasi:normalisasi-kegiatan`: jenis 16 terpetakan, topik 3 terpetakan, 0 belum. **Koreksi catatan sebelumnya:** usulan jenis/topik TIDAK pernah dikirim (outbox POR tanpa baris `referensi-usulan`). Penyebab: usulan hanya diantrekan oleh `integrasi:sinkron-referensi --usulkan=POR` (jadwal 01.30, penjadwal tidak berjalan di lokal) atau tombol Usulkan di konsol; sinkron uji nyata dijalankan tanpa `--usulkan`. Catatan tambahan: bila sinkron gagal (mis. 429), langkah `--usulkan` ikut terlewat; dan `integrasi:kirim {dataset}` hanya mengirim outbox dataset itu, sehingga baris `referensi-usulan` hanya terkirim oleh `integrasi:kirim` tanpa argumen. Jalur diuji: 4 instansi + 5 jabatan diusulkan → terkirim 9/9; `GET /ingest/referensi-usulan/status` 9 diterima, cocok | `NormalisasiKegiatanTest` +1 tes (migrasi moda); suite 332 lulus; keluaran perintah | — |
| 2026-11-30 | POR-04 | Keputusan pengguna: NIP data contoh dibuat 18 digit. Rumus NIP di `DummyDataSeeder` (2 tempat, kini `nip()`) dan `LengkapiDataSeeder::nip()` diperbaiki: TMT CPNS kini tahun-bulan 6 digit (`sprintf('20%02d%02d')`), total 18 digit. Data lokal TIDAK di-seed ulang; NIP yang tidak 18 digit diganti NIP 18 digit baru dengan pemetaan konsisten lintas tabel (161 NIP unik; absensis 137, konsultasis 17, survei_publics 77 baris), cadangan `storage/app/cadangan/nip-sebelum-18digit-20261130.json`; `updated_at` absensis/konsultasis dinaikkan agar versi kiriman naik. Kirim ulang: peserta-pembinaan 137/137 diterima, konsultasi 17/17 (kini dengan NIP). `integrasi:rekonsiliasi`: 4 dataset cocok (kegiatan 16, konsultasi 34 kumulatif, peserta 137, survei 20) | Keluaran perintah; suite 332 lulus | — |
| 2026-11-30 | POR-02 | Keputusan DSB 4fedd2f atas 9 usulan POR: 5 disetujui (Sleman, Bantul, Analis SDM Aparatur Ahli Pertama/Muda/Madya), 4 ditolak. Pilihan pengguna untuk 2 instansi yang ditolak: "Kantor Regional BKN" → Badan Kepegawaian Negara, "Kementerian Pendidikan" → Kementerian Pendidikan Dasar dan Menengah. Keempat teks berasal dari daftar data contoh seeder: `DummyDataSeeder`/`LengkapiDataSeeder` diperbaiki; data lokal diganti (absensis 12+12, konsultasis 1; cadangan `storage/app/cadangan/instansi-ditolak-dsb-20261130.json`). "Operator Kepegawaian"/"Pengelola Kepegawaian" (jabatan pelaksana, bukan JF) dibiarkan tanpa kode. Keempat baris peta lokal ditandai `ditolak` (tidak tampil di antrean, tidak diusulkan ulang); `integrasi:normalisasi-peserta` kini melaporkan teks ditolak terpisah dari antrean. Sinkron + normalisasi: instansi 154/154 (100%), jabatan 96/137 (70,1%). Kirim ulang baris yang berubah: peserta 87, konsultasi 4, kegiatan 16 (versi naik karena `update()` Eloquent menaikkan `updated_at`); semua diterima | Keluaran perintah; suite 333 lulus | — |
| 2026-11-30 | POR-01 | Pembaruan paket DSB-08 c4a32ad (dari temuan POR-03): `IntegrasiSinkronReferensi` mengantrekan usulan walau tarik referensi gagal (perintah tetap exit gagal); `integrasi:kirim referensi-usulan` mengirim outbox dataset yang tidak terdaftar di `integrasi_dataset`. Disalin utuh: penyesuaian POR sebelumnya (pesan galat singkat tanpa jejak tumpukan) sudah tercakup versi paket | `PaketIntegrasiPusbinTest` +1 tes paket; suite 333 lulus | — |
| 2026-11-30 | POR-04 | Jawaban pengguna atas C3 (jenis indikator): tipe isian survei sudah dinamis, "eksplor saja". Hasil telusur: tipe diatur per SURVEI (`surveis.type`), bukan per indikator: 1 Teks (kotak teks), 2 Ya/Tidak, 3 Skala Tiga (emoji 1..3), 4 Skala Likert (emoji 1..4), 5 "Skala Lima" (di formulir publik tampil sebagai kotak teks). Dasbor Admin > Survei Kepuasan juga hanya memakai tipe 3/4. Aturan `SurveiKepuasan` diganti: hanya survei tipe 3/4 (`SurveiKepuasan::SKALA`), dan indikator dikirim hanya bila semua jawabannya di survei itu bilangan 1..maks skala (penjaga isian bebas). Tidak perlu kolom baru. Data contoh: `LengkapiDataSeeder` membuat nilai 2..4 untuk semua survei; kini mengikuti tipe survei. Data lokal survei 3 (Skala Tiga): 14 jawaban bernilai 4 diubah ke 3 (cadangan `storage/app/cadangan/survei-nilai4-skala3-20261130.json`). Kiriman ulang survei-kepuasan (11 item) tertahan `gagal` karena server DSB sedang mati; terkirim otomatis saat DSB menyala | `KirimLayananPembinaanTest` (tes survei per tipe); suite 333 lulus | DSB menyala → `integrasi:kirim` → rekonsiliasi; skala berbeda (1..3 vs 1..4) belum terbawa di payload (C3) |
| 2026-11-30 | POR-04 | Kontrak `survei-kepuasan` v2 (DSB 6174655, openapi 1.5.0): payload kini membawa `skala_maks` dari `surveis.type` (3→3, 4→4); `rata_rata` tetap nilai mentah, DSB menghitung `nilai_normal` 0..100. `versi` = cap waktu jawaban terbaru + `SurveiKepuasan::VERSI_KONTRAK` (1), agar data lama yang tidak berubah tetap diterima ulang (versi sama diabaikan DSB); tidak dikalikan karena kolom versi DSB `unsignedInteger`. Migrasi `2026_11_30_000002_kirim_ulang_survei_kepuasan_kontrak_v2` mengosongkan kursor dataset agar semua agregat dikirim ulang. Lokal: 16 item v2 diantrekan (outbox #12, `menunggu`); outbox #11 (v1, 11 item, `gagal`) dibiarkan karena akan tertimpa versi v2. Kirim dan rekonsiliasi menunggu DSB 8001 menyala | `KirimLayananPembinaanTest` (payload v2 + tes migrasi kirim ulang); suite 334 lulus | DSB menyala → `integrasi:kirim` → `integrasi:rekonsiliasi` |
| 2026-11-30 | POR-04 | Uji kontrak v2 oleh sesi induk (DSB 8001 dinyalakan sebentar atas izin pengguna): `integrasi:kirim survei-kepuasan` terkirim 2 batch (outbox #11 v1 11 item, #12 v2 16 item), 0 ditolak; `integrasi:rekonsiliasi` cocok semua: kegiatan 32/32, konsultasi 38/38, peserta 224/224, survei-kepuasan 47/47 (angka kumulatif). Di DSB: 16 baris survei `skala_maks`=3, `nilai_normal` terisi semua. POR-04 v2 SELESAI | Keluaran perintah (induk), diverifikasi ulang dari outbox + pengaturan `integrasi.rekonsiliasi` POR | — |
| 2026-11-30 | POR-04 | Keputusan pengguna: perbaiki survei tipe 5 "Skala Lima". Definisi skala dipusatkan di `Survei::SKALA` (3/4/5 → pilihan emoji 1..N) dan `Survei::skala()`; formulir publik kini menampilkan 5 pilihan emoji (sebelumnya kotak teks); `SurveiPublicController::store` menolak jawaban survei berskala di luar 1..N (sebelumnya teks apa pun diterima); dasbor Admin > Survei Kepuasan ikut memuat tipe 5 (label dan warna dari `Survei::SKALA`); dataset `survei-kepuasan` ikut mengirim tipe 5 dengan `skala_maks` 5 (sudah diterima kontrak v2 DSB). Seeder: nilai survei tipe 5 = 1..5. Data lokal: survei tipe 5 belum punya indikator/jawaban, jadi tidak ada kiriman baru | `SurveiKepuasanTest` +3 tes (5 pilihan emoji, nilai di luar skala ditolak, indeks dasbor skala 5), `KirimLayananPembinaanTest` (tipe 5 dikirim dengan skala_maks 5); suite 337 lulus | — |
| 2026-11-30 | POR (uji E2E) | Temuan uji Chrome sesi induk diperbaiki: T-08/09 slug kegiatan memakai `Str::slug` dan tidak diubah saat disunting (dulu setiap simpan menambah akhiran -1 sehingga tautan/QR presensi putus), gambar wajib + label `for`; T-10 data lokal survei 3 dirapikan (indikator Nama/No HP/Link dilepas, cadangan `storage/app/cadangan/survei-groups-isian-20261130.json`; seeder sudah benar, ditambah tes); T-11 pencarian referensi publik juga lewat alias DSB dan menandai butir `persis` ("Pemerintah Kabupaten Sleman" adalah alias dari "Pemerintah Kab. Sleman"); T-14 presensi dibatasi 5/menit per NIP+kegiatan dan per IP sesuai pengaturan `presensi.batas_per_ip_menit` (bawaan 120); T-15 tolakan server ditampilkan di langkah 2 tanpa muat ulang, pesan rating hanya untuk galat rating, rating lama dipulihkan; T-16 kolom `absensis.jabatan_bukan_jf`: jabatan bukan JF tidak dipetakan/diusulkan, teks `menunggu` yang tidak lagi muncul dibuang dari antrean; T-19 paket DSB ba02db3 (401/403 = gagal sementara, dijadwal ulang; 404 tetap permanen) | Commit 79d9641, cedeb77, b3f6f90, 3978fb8, 16ae3c3, 3bdf7e8; tes baru di NormalisasiKegiatanTest, NormalisasiPesertaTest, DatabaseSeederSurveiTest, AbsensiCheckInTest, IntegrasiPusbinTest; suite 344 lulus | — |
| 2026-11-30 | POR (uji E2E) | Skenario CLI (DSB 8001 dinyalakan sementara atas izin pengguna, lalu dimatikan): S1 konsultasi dijawab → DSB 1 baris, status dijawab (LULUS); S2 jenis/moda kegiatan 46 → workshop/luring, 1 baris (LULUS); S3 presensi uji dihapus → tidak ada kiriman, baris DSB tetap hadir=1 (TEMUAN: penghapusan tidak terkirim karena sumber berbasis kursor `updated_at` tanpa tanda hapus; admin juga tidak punya menu hapus presensi; belum diubah); S4 token salah → outbox `gagal` dijadwal ulang (401), token dipulihkan → baris yang sama terkirim, DSB 1 baris (LULUS); S5 sinkron inkremental vs `--penuh` → jumlah butir/alias lokal sama persis dengan DSB (3.258 butir; alias disetujui cocok per jenis); `--penuh` tepat setelah inkremental terkena 429 dan perlu jeda ~1 menit. Rekonsiliasi akhir cocok: kegiatan 35, konsultasi 42, peserta 229, survei 62 | DB DSB dibaca hanya-baca (SQLite `mode=ro`) | Keputusan: penghapusan presensi perlu dikirim ke DSB atau tidak (S3, C3) |
| 2026-11-30 | — | Perbaikan dokumen: skrip pencatatan sebelumnya (commit f820e46) menyisipkan baris "Uji kontrak v2" setelah setiap baris tabel (132 salinan, termasuk di Bagian A) dan beberapa baris log C2 tersisip di tabel C3. Salinan dihapus (tersisa 1, di C2), baris log dipindah ke C2 tanpa mengubah isi; Bagian A diverifikasi identik dengan versi 024826b | `diff` terhadap 024826b | — |
| 2026-11-30 | POR-01 (T-18) | Paket DSB 6d99e22 disalin: 409 (konflik kunci idempoten) = `PusbinKonfigurasiException`, baris outbox `ditolak` tanpa jadwal ulang; hunk tes 409 diterapkan di IntegrasiPusbinTest. Cek risiko kunci lama + isi berubah: antrean dataset (kunci = sha1 isi), `Referensi::usulkan` (sha1 isi) dan Kirim ulang (`gagal` isi tetap; `ditolak`/`sebagian` → `:u<n>`) aman. Ditemukan 1 jalur berisiko: usulan satu teks di konsol memakai kunci `usulan:<jenis>:sha1(teks)` padahal isinya memuat jumlah kemunculan/kode usulan; setelah Kirim ulang (kunci lama bebas) usulan ulang berisi lain akan dapat 409. Diperbaiki: kunci = sha1 isi usulan (tes gagal tanpa perbaikan) | Suite 344 lulus; data dev & server tidak disentuh | — |
| 2026-12-02 | V2-G5 | Konsol dua lapis (perintah induk). Menu baru `/admin/status-integrasi` (lampu, terkirim hari ini, perlu tindakan, uji sambungan, pemetaan nama belum dikenali, kegiatan belum lengkap) dengan izin baru `lihat-status-integrasi` (migrasi `2026_12_02_000001`, diberikan ke role Admin). Konsol lama menjadi "Integrasi: Lanjutan" (`kelola-integrasi`, bawaan hanya super-admin); aksi pemetaan memakai izin baru. Tidak ada fungsi dihapus. Migrasi belum dijalankan di DB dev; tampilan belum diuji di browser | StatusIntegrasiTest | Jalankan `php artisan migrate` dan uji tampilan saat giliran server |
| 2026-12-02 | V2 (informasi turun) | Menu admin `/admin/ekosistem` "Ringkasan dari Dashboard" (izin `view-statistik`, tidak publik): instansi sudah/belum dibina per tahun (`pembinaan/rekap`; sudah = ada peserta hadir atau konsultasi; belum = instansi referensi aktif di luar itu) dan capaian MPPH (`mpph/capaian`). Cache 10 menit; scope belum ada/401/DSB mati tampil sebagai pesan. Klien POR lokal di DSB baru punya scope `referensi`, `ukom` (dicek hanya-baca): perlu tambah `pembinaan`, `mpph`. Belum diuji terhadap DSB nyata dan browser | EkosistemTest; suite 352 lulus | Tambah scope di DSB; uji tampilan saat giliran server |
| 2026-12-03 | V2 (informasi turun) | Keputusan pengguna: (a) instansi yang pesertanya baru mendaftar juga dihitung "sudah dibina" (ketidakhadiran bukan urusan ringkasan ini); kolom "Peserta terdaftar" ditambahkan; (b) Status Integrasi untuk role Admin (sesuai yang sudah dibuat) | EkosistemTest | — |
| 2026-12-03 | V2-G3 (isi dari NIP) | Keputusan pengguna: isi otomatis dari NIP boleh, sumber Dashboard `GET /api/v1/jf/profil/{nip}`. POST `/referensi/nip` mengisi jabatan (berikut jenjang) dan instansi di presensi, pendaftaran, daftar konsultasi, dan usul konsultasi (instansi saja); nama hanya tampil tersamar; batas 5/menit dan 50/hari per IP; tidak disimpan/di-cache/dicatat di log Portal; gagal apa pun = isi manual | IsiOtomatisNipTest (4); suite 356/356 | Scope baca `jf` klien POR belum ditambah di DSB; tampilan belum diuji di peramban; angka batas perlu dikonfirmasi untuk acara dengan satu IP bersama |
| 2026-12-03 | V2-G3 (isi dari NIP) | Keputusan pengguna: scope sempit `jf-ringkas` (`GET /api/v1/jf/ringkas/{nip}`, bentuk jawaban sama); risiko NIP diketahui orang lain diterima; batas harian per IP 50 -> 300 (tetap 5/menit) | IsiOtomatisNipTest (4) | Menunggu endpoint dan scope di DSB; tampilan belum diuji di peramban |
| 2026-12-03 | Privasi publik | Disetujui pengguna: verifikasi sertifikat menampilkan nama tersamar tanpa NIP (instansi tetap); NIP publik hanya 4 digit akhir (`mask_nip_publik`; admin tetap `mask_nip`); jumlah survei dan lencana per NIP dihapus dari halaman publik; cek tiket, nama pejabat/penulis/komentar tetap | PrivasiPublikTest, NewFeaturesTest, KonsultasiAnswerTest, PublicFormsTest; suite 357/357 | Belum dilihat di peramban |
| 2026-12-05 | V2-G6 (jabatan peserta) | peserta-pembinaan kini membawa `jabatan_siasn_id` (dari `absensis.jabatan_item_id`) dan `jenjang_kode` (atribut `jenjang` butir jabatan); teks jabatan tidak dikirim; `versi` + `VERSI_KONTRAK` (1); migrasi mengosongkan kursor agar backfill terkirim ulang | KirimLayananPembinaanTest (8) | Menunggu DSB menerima field (docs/api-ingest.md G6); kiriman ulang terjadi pada `integrasi:kirim` berikutnya |
| 2026-12-05 | V2-G6 (jadwal ukom) | Baca `GET /api/v1/ukom/jadwal` (scope `jadwal-ukom`) per jam lewat `integrasi:sinkron-jadwal-ukom` ke tabel `jadwal_ukom_dsb` (kursor = meta.generated_at, hanya maju bila berhasil; baris batal ikut). Menu Jadwal Ujikom admin menampilkan jadwal Dashboard bila ada, isian manual lama jadi cadangan (dilipat). Tidak ada halaman publik Portal yang memakai jadwal ukom | JadwalUkomDsbTest (3) | Menunggu scope `jadwal-ukom` untuk klien POR di DSB dan kontrak final (DSB sedang merevisi) |
| 2026-12-06 | Paket dokumentasi POR | Folder `docs/dokumentasi/`: ARCHITECTURE, MODULE_MAP, .clauderules, FEATURE_SPEC, CHANGELOG (v0.1.0), ADR 0001-0008, API_SPECIFICATION, AI_ENGINE_SPEC, AI_CODE_AUDIT_CHECKLIST, DEPLOYMENT_OPS, 5 diagram PNG, dan satu DOCX gabungan. Hanya dokumentasi, tanpa ubah kode. Temuan: chat AI mengirim semua dokumen JDIH (termasuk internal) dan pertanyaan tanpa saringan ke penyedia AI; ada kode ganda/sisa (`laravel-mail/`, dua AdminPostController). Detail di ADR 0008 dan MODULE_MAP. | selesai |
| 2026-12-19 | POR-M1 | Paket Integrasi 2.1.0 (kontrak 1.6.0, DSB cebfbef) dipasang: `Paket.php`, perintah `integrasi:cek`, tes `IntegrasiCekTest`, CHANGELOG paket di `docs/PAKET-KLIEN-CHANGELOG.md`; `integrasi:rekonsiliasi` memanggil `Paket::catatRekonsiliasi()`. Penyesuaian POR dipertahankan (trait antrean Laravel 9 di `KirimKePusbin`, tambahan `Referensi::cocokkan/catat`, `Pengaturan::simpan` bertipe `void`). Tes 376/376. `phpunit.xml` mengosongkan kunci AI agar tes tidak memanggil layanan nyata. `integrasi:cek` ke DSB lokal: tersambung, kode keluar 0, 2 peringatan (referensi lama, rekonsiliasi belum tercatat). |
| 2026-12-19 | POR-M1b | `integrasi:rekonsiliasi` dijalankan di POR lokal: kegiatan-pembinaan 35 = 35, konsultasi 42 = 42, peserta-pembinaan 229 = 229, survei-kepuasan 62 = 62 (semua cocok); `integrasi:cek` kode keluar 0, peringatan "belum ada rekonsiliasi" hilang, tersisa peringatan referensi lama (penjadwal tidak jalan lokal). Cara menjalankan suite: `php -d memory_limit=768M vendor/bin/phpunit` (`php artisan test` kehabisan memori di batas CLI 128M). |
| 2026-12-19 | POR-M2 | DB lokal MySQL ketinggalan 2 migrasi (`jadwal_ukom_dsb` belum ada, sehingga `/admin/jadwalukom` galat 500). Cadangan logis dibuat di luar repo (mysqldump XAMPP tidak bisa memuat plugin `caching_sha2_password`, jadi dibuat lewat PDO: 53 tabel, 4818 baris). `php artisan migrate` (aditif) menerapkan: `…_kirim_ulang_peserta_pembinaan_jabatan` (hanya mengosongkan kursor dataset `peserta-pembinaan`; outbox TIDAK terisi saat migrasi, baru terisi saat `integrasi:kirim` berikutnya, lalu 141 absensi dikemas ulang) dan `…_create_jadwal_ukom_dsb_table` (tabel baru kosong). Outbox menunggu sesudahnya: 0 (`integrasi:kirim` tidak dijalankan). `integrasi:sinkron-jadwal-ukom --penuh`: DSB memang mengembalikan 0 baris (`meta.count` 0), jadi "0 jadwal diterima" jujur; bila tabel/DSB bermasalah perintah melapor gagal dan kode keluar 1 (dijaga tes `test_gagal_tidak_memajukan_kursor_dan_tidak_galat`). Halaman `/admin/jadwalukom` dengan data kosong: HTTP 200. `integrasi:cek`: Semua baik. Tidak ada perubahan kode. |
| 2026-12-19 | POR-M3 | (A) Status Integrasi memberi "Perlu tindakan" dan lampu kuning bila kiriman berhasil terakhir lebih tua dari batas hari (pengaturan `integrasi.peringatan_kirim_hari`, bawaan 3, diatur di Lanjutan) DAN ada yang tertahan (outbox menunggu/gagal, atau kegiatan/absensi/konsultasi diubah setelah kiriman terakhir); outbox kosong tanpa perubahan baru = tanpa peringatan. Tes 379/379. (B) `integrasi:kirim` dijalankan sekali di lokal: peserta-pembinaan 1 batch 141 item, diterima 141, ditolak 0, gagal 0; outbox sesudahnya 0 menunggu/0 gagal/0 ditolak; rekonsiliasi cocok semua dataset (peserta DSB 370 = POR 370; angka kumulatif per item yang diterima, bukan jumlah baris unik); `integrasi:cek` Semua baik. |
| 2026-12-19 | POR-M4 | Paket Integrasi 2.1.2 (kontrak 1.8.0, DSB a1b7abf) disalin: `Paket`, `HasilKirim::$diabaikan` (membaca `ignored`), `PusbinClient`, `IntegrasiCek` (terkirim bersih vs sebagian, peringatan sebagian >7 hari), tes `IntegrasiCekTest`, CHANGELOG paket. Berkas khusus POR/Laravel 9 dari POR-M1 tidak ditimpa (tidak berubah di paket). Tes 380/380. `integrasi:cek`: kode keluar 0, 1 peringatan: 2 baris outbox `sebagian` sejak 2026-11-29 (peserta-pembinaan 137 item ditolak karena NIP tidak 18 digit, dari data seeder lama; survei-kepuasan 2 item `rata_rata` di luar 0..999, kontrak lama). Itu riwayat uji lama yang sudah digantikan kiriman baru; `integrasi:kirim` tidak dijalankan. |
| 2026-12-19 | POR-M5 | Paket klien 2.2.0 (kontrak 1.8.0, DSB 2d77460) digabung: disalin `Outbox`, `Paket`, `IntegrasiCek`, migrasi `2026_12_19_000100_outbox_diselesaikan`, tes `IntegrasiCekTest` (hanya impor controller disesuaikan ke `AdminIntegrasiController`), CHANGELOG paket. Digabung manual: model `IntegrasiOutbox` (cast, `ditandaiSelesai()`, `STATUS_BOLEH_SELESAI`; konstanta POR tetap), `AdminIntegrasiController::tandaiSelesai` + rute `POST /admin/integrasi/outbox/{outbox}/selesai` (izin `kelola-integrasi`), tab Outbox Blade (catatan wajib, konfirmasi, label "selesai (catatan)", filter "Ditandai selesai", hitungan status hanya baris belum ditandai), Status Integrasi tidak menghitung baris yang ditandai. `Index.vue` paket TIDAK dipakai (konsol POR Blade; tidak ada aset build yang berubah). Migrasi diterapkan di DB lokal (aditif). Tes 392/392 (+5 `OutboxTandaiSelesaiTest`). Tidak ada baris yang ditandai selesai dan `integrasi:kirim` tidak dijalankan. `integrasi:cek`: DSB 8001 mati (cURL error 7), jadi 1 masalah koneksi (apa adanya) + peringatan 2 baris sebagian lama. |

## C3. Pertanyaan terbuka untuk pengguna
| Tanggal | ID | Pertanyaan | Jawaban |
|---|---|---|---|
| 2026-11-30 | POR-04 | Uji S3: presensi yang dihapus di POR tidak ikut terhapus di DSB (dataset tidak punya tanda hapus, dan admin POR tidak punya menu hapus presensi). Perlu ditangani (mis. field `dibatalkan` di kontrak DSB), atau dibiarkan karena presensi tidak dihapus dalam operasional? | |
| 2026-11-30 | POR-04 | Rata-rata survei dikirim tanpa skala, padahal Skala Tiga (1..3) dan Likert (1..4) tidak setara. Usul: tambah kolom `skala_maks` di payload `survei-kepuasan` (perlu skema DSB), atau POR mengirim nilai yang sudah dinormalkan ke 0..100. Mana yang dipakai? | 2026-11-30 (induk): diteruskan ke DSB dengan usul nilai mentah + `skala_maks`, normalisasi 0..100 dihitung DSB. POR menunggu kontrak versi baru sebelum mengubah payload. Kontrak v2 DSB (6174655) sudah dipakai POR, lihat C2. |
| 2026-11-30 | POR-04 | Di luar integrasi: survei tipe 5 "Skala Lima" di formulir publik tampil sebagai kotak teks, bukan skala 1..5. Perlu diperbaiki? | 2026-11-30 (pengguna): ya, perbaiki. Selesai, lihat C2. |
| 2026-11-29 | POR-04 | Semua NIP data lokal (seeder `DummyDataSeeder`/`LengkapiDataSeeder`) 16 digit sehingga 137 peserta ditolak DSB di lingkungan lokal. Perbaiki seeder agar NIP 18 digit (data lokal diisi ulang)? Data produksi sudah divalidasi `digits:18`. | 2026-11-30 (pengguna): ya, dibuat 18 digit. Dikerjakan, lihat C2. |
| 2026-11-29 | POR-04 | Survei: indikator rating dikenali dari jawabannya (semua 1..5) karena `survei_indikators` tidak punya kolom tipe. Tambah kolom tipe (rating/isian) agar eksplisit? | 2026-11-30 (pengguna): tipe sudah dinamis, telusuri. Ditemukan tipe per survei (`surveis.type`); aturan kini memakai tipe 3/4, tanpa kolom baru. Lihat C2. |
| 2026-11-29 | POR-05 | Pengaturan MyASN (`MYASN_CERT_URL` dan kredensial BKN) kini di `.env`. Sesuai A4, apakah dipindah ke konsol (tabel `api_connections`/`pengaturan`, token terenkripsi)? Belum dikerjakan sampai disetujui. | |
| 2026-11-29 | POR-04 | Tafsiran data untuk dataset DSB, mohon dikonfirmasi: (a) **hadir** = `absensis.status` "1" atau rating terisi (formulir presensi mengisi rating; pendaftaran kegiatan/konsultasi tidak), karena tidak ada kode yang mengisi `status`; (b) **rating** POR berskala 1–4, dikirim apa adanya ke field DSB berskala 1–5 (perlu diubah skalanya?); (c) status kegiatan `aktif`/`kuota_penuh`/`nonaktif` dan status konsultasi `diajukan`/`dijadwalkan`/`dijawab` (teks bebas di DSB, maks 30). Bila tafsiran berubah setelah kiriman pertama, data dikirim ulang dengan versi baru (`kursor` dikosongkan + sentuh `updated_at`). | |
| 2026-11-29 | POR-02 | Jabatan di data lama POR hanya nama jabatan pokok tanpa jenjang ("Analis SDM Aparatur", "Asesor SDM Aparatur", "Auditor Manajemen ASN", "Pranata SDM Aparatur"), sedangkan butir `jabatan-fungsional` DSB selalu berjenjang ("... Ahli Muda"). Data lama itu dibiarkan tanpa `jabatan_item_id` (teks tetap), atau perlu referensi/kolom tingkat jabatan pokok (`kel-jabatan`)? Formulir baru sudah meminta jabatan berjenjang. Info DSB: nama jabatan pokok cocok langsung dengan referensi `kel-jabatan` (mis. Analis SDM Aparatur = `142ed…`). Pilihan teknis bila disetujui: tambah kolom `absensis.kel_jabatan_item_id` untuk data lama. | 2026-11-30 (pengguna): "sesuaikan saja, data dummy". Tidak ada lagi yang perlu diubah: setelah alias DSB disetujui, semua jabatan JF di data contoh tertaut (96/137: Analis SDM Aparatur Ahli Pertama/Muda/Madya, Arsiparis Ahli Muda); sisanya Operator/Pengelola Kepegawaian (pelaksana, bukan JF) sengaja tanpa kode. Kolom `kel_jabatan_item_id` tidak dibuat. |
| 2026-11-29 | POR-01/03 | Untuk uji nyata, admin DSB perlu membuat klien POR di Manajemen API DSB (scope `referensi`, izin dataset `referensi-usulan`), lalu token dan alamat DSB diisi di menu Integrasi > Koneksi. Siapa yang membuat dan kapan? | |
| 2026-11-29 | POR-03 | Isi referensi `jenis-pembinaan` dan `topik-konsultasi` di DSB belum ditetapkan. Nilai yang kini dipakai POR (bisa jadi bahan): jenis kegiatan = Bimtek, Uji Kompetensi, Sosialisasi, Workshop, Rapat Koordinasi, Konsultasi, Webinar; kode konsultasi = Jabatan Fungsional Kepegawaian (001), Uji Kompetensi (002), Pembinaan (003). Apakah daftar ini disahkan sebagai butir baku? | 2026-11-30 (pengguna, lewat induk): daftar jenis kegiatan dan kode konsultasi 001–003 disahkan sebagai butir baku; diisi DSB. |
| 2026-11-29 | POR-03 | `moda` 16 kegiatan lama tidak diisi otomatis. Semua punya link Zoom. Apakah boleh diisi `daring` untuk semuanya, atau diisi manual satu per satu? | 2026-11-30 (pengguna, lewat induk): diisi `daring` semua; cadangan dibuat, lihat C2. |

## C4. Usulan perubahan standar (Bagian A)
| Tanggal | Butir A | Usulan | Alasan | Keputusan |
|---|---|---|---|---|
