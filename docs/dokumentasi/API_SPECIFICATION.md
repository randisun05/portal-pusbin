# API_SPECIFICATION — API yang dipakai dan disediakan POR

Penanda: **[FAKTA]** dari kode POR, **[RUJUKAN DSB]** dari dokumen DSB (`docs/api-ingest.md` dan `openapi.yaml` di repo DSB; tidak disalin penuh, DSB adalah sumber kebenaran kontrak), **[PERLU DILENGKAPI TIM]** tidak ada di repo.

Repo publik: tidak ada nama host, alamat IP, token, atau contoh data ASN nyata. Contoh memakai NIP tiruan dan `https://dsb.example` sebagai alamat dasar generik.

## 1. API yang dipakai POR dari Dashboard (DSB)

### 1.1 Umum

| Hal | Isi |
|---|---|
| Base URL | Dari tabel `api_connections` (kunci `pusbin`), diatur di menu admin Integrasi. Contoh generik: `https://dsb.example`. **[FAKTA]** |
| Autentikasi | `Authorization: Bearer <token>`. Token disimpan terenkripsi; tidak pernah ditampilkan atau dilog. **[FAKTA]** |
| Format | JSON, `Accept: application/json` **[FAKTA]** |
| Timeout | Per koneksi (`api_connections.timeout`, bawaan 15 detik); isi-dari-NIP maksimal 5 detik **[FAKTA]** |
| Batas laju DSB | 429 dengan `Retry-After`; POR menunggu sesuai header atau 60 detik **[FAKTA]**. Nilai batas di sisi DSB: **[RUJUKAN DSB]** |
| Izin (scope) | Setiap klien punya daftar scope di DSB. Scope yang POR pakai: `ingest` per dataset, `pembinaan`, `mpph`, `jf-ringkas`, `jadwal-ukom`, dan referensi **[FAKTA]**. Pemberian scope dilakukan di DSB. |
| Pencatatan | `api_request_logs`: metode, jalur, status, durasi, galat singkat (maks 255 karakter). Tanpa token dan tanpa isi. **[FAKTA]** |

### 1.2 Endpoint

| Arah | Metode dan jalur | Fungsi di POR | Pemanggil | Frekuensi |
|---|---|---|---|---|
| Kirim | `POST /api/v1/ingest/{dataset}` | Kirim data layanan (maks 500 item) | `PusbinClient::kirimSatu` via `Outbox` | tiap menit |
| Baca | `GET /api/v1/ping` | Uji koneksi | `PusbinClient::ping`, halaman Status Integrasi | manual |
| Baca | `GET /api/v1/referensi` | Daftar jenis referensi | `SinkronReferensi` | harian 01:30 |
| Baca | `GET /api/v1/referensi/{jenis}` dan `/alias` | Butir dan alias referensi | `SinkronReferensi` | harian |
| Baca | `GET /api/v1/ukom/jadwal` | Jadwal ukom | `SinkronJadwalUkom` | tiap jam |
| Baca | `GET /api/v1/pembinaan/rekap` | Instansi sudah/belum dibina | `AdminEkosistemController` | saat halaman dibuka (cache) |
| Baca | `GET /api/v1/mpph/capaian` | Capaian MPPH | `AdminEkosistemController` | saat halaman dibuka (cache) |
| Baca | `GET /api/v1/jf/ringkas/{nip}` | Jabatan dan instansi untuk isi otomatis | `ProfilNip` | saat pengguna mengisi NIP |

**[PERLU DILENGKAPI TIM]** Kontrak `ukom/jadwal` masih direvisi di DSB; periksa ulang `docs/api-ingest.md` DSB sebelum mengandalkannya. Endpoint `jf/ringkas` dan scope `jf-ringkas`/`jadwal-ukom` menunggu pemberian izin dari DSB.

### 1.3 Kirim: `POST /api/v1/ingest/{dataset}`

Header: `Authorization: Bearer <token>`, `Idempotency-Key: <maks 100 karakter>`.

Body:

```json
{ "items": [ { "...": "field dataset", "versi": 1764547200 } ] }
```

Respons sukses (**[FAKTA]** dibaca `PusbinClient`): `{"accepted": <int>, "rejected": <int>, "errors": [{"item": <int>, "field": "...", "message": "..."}]}`.

Kunci idempoten: `<kode dataset>:<sha1 isi>`; kunci lebih panjang dari batas diringkas menjadi awalan + `~` + 16 heksa sha256. Kirim ulang baris `ditolak`/`sebagian` memakai sufiks `:u<n>`.

Dataset dan field (**[FAKTA]** dari `app/Integrasi/Sumber`; field bernilai null dibuang):

| Dataset | Field |
|---|---|
| `kegiatan-pembinaan` | `kegiatan_ref` (`POR-KEG-<id>`), `nama`, `jenis_pembinaan_kode` atau `jenis_pembinaan_teks`, `tanggal_mulai`, `tanggal_selesai`, `moda`, `status` (nonaktif/aktif/kuota_penuh), `versi` |
| `peserta-pembinaan` | `kegiatan_ref`, `nip`, `instansi_siasn_id` atau `instansi_teks`, `jabatan_siasn_id`, `jenjang_kode`, `hadir`, `sertifikat_nomor`, `rating`, `versi` (+ konstanta kontrak) |
| `konsultasi` | `konsultasi_ref` (`POR-KON-<id>`), `nip` (bila 18 digit), `instansi_siasn_id` atau `instansi_teks`, `topik_konsultasi_kode` atau `_teks`, `diajukan_pada`, `dijadwalkan_pada`, `status` (diajukan/dijadwalkan/dijawab), `versi` |
| `survei-kepuasan` | hanya survei bertipe skala; agregat per indikator dan periode: `survei_ref`, `indikator_ref`, `periode`, `survei_nama`, `indikator_nama`, `jumlah_responden`, `rata_rata`, `skala_maks`, `versi` (kontrak v2). Tanpa jawaban per orang. |
| `referensi-usulan` | nilai lokal instansi/jabatan yang belum terpetakan; tanpa NIP |

Tidak dikirim: surel, nomor HP, isi pertanyaan konsultasi, jawaban ujian, rekaman.

### 1.4 Baca berkursor

Parameter umum (**[FAKTA]**): `updated_since` (ISO 8601), `after_id`, `limit` (maks 500).

- Referensi: `GET /api/v1/referensi/{jenis}?updated_since&after_id&limit`.
- Jadwal ukom: `GET /api/v1/ukom/jadwal?mulai_dari&updated_since&after_id&limit`. Respons `data[]`: `id`, `periode_ref`, `nama`, `jenis_ujian_kode`, `batas_daftar`, `tanggal_mulai`, `tanggal_selesai`, `status` (terjadwal/berlangsung/selesai/batal), `updated_at`; `meta`: `count`, `next_after_id`, `has_more`, `generated_at`. POR menyimpan `generated_at` halaman pertama sebagai `updated_since` berikutnya, hanya setelah semua halaman sukses. Baris `batal` ikut disalin.
- Rekap pembinaan: `GET /api/v1/pembinaan/rekap?tahun&after_id&limit`.
- Capaian MPPH: `GET /api/v1/mpph/capaian?tahun`.
- Profil ringkas: `GET /api/v1/jf/ringkas/{nip}` → `data{nama, instansi{nama}, instansi_siasn_id, jabatan{nama,jenjang}, jabatan_siasn_id}`.

### 1.5 Fallback dan retry

| Kondisi | Perilaku POR | Sumber |
|---|---|---|
| Koneksi putus | Ulang cepat 2 kali (jeda 500 ms), lalu dianggap sementara | `PusbinClient` |
| 5xx, 429, 401, 403 | Sementara: baris outbox dijadwal ulang 1, 5, 15, 30, 60, 120, 240, 480 menit; setelah 9 percobaan sekali sehari; 429 memakai `Retry-After` | `Outbox` |
| 404, 409, status lain | Permanen: baris `ditolak`; "Kirim ulang" memberi kunci baru | `Outbox`, ADR 0006 |
| 422 | Parameter baca ditolak → pesan konfigurasi; kirim → dilaporkan per item (`sebagian`) | `PusbinClient` |
| Koneksi belum diatur/nonaktif | Baris tetap `menunggu` | `Outbox` |
| DSB mati saat membaca (jadwal, rekap) | Tampilan memakai salinan lama atau pesan ramah, halaman tidak galat | `SinkronJadwalUkom`, `AdminEkosistemController` |
| DSB mati saat isi-dari-NIP | Tidak ada isi otomatis; pengguna mengisi manual | `ProfilNip` |

## 2. API yang disediakan POR

**[FAKTA]** POR tidak menyediakan API untuk aplikasi lain. `routes/api.php` hanya berisi `GET /api/user` (Sanctum, bawaan Laravel). Aplikasi lain tidak membaca POR secara langsung; semua pertukaran lewat DSB.

Endpoint JSON internal yang dipakai tampilan POR sendiri (bukan kontrak antar-aplikasi):

| Metode dan jalur | Fungsi | Batas laju | Catatan |
|---|---|---|---|
| `POST /referensi/nip` | Isi jabatan/instansi dari NIP 18 digit, nama tersamar | `isi-nip`: 5/menit dan 300/hari per IP | tanpa log NIP, `Cache-Control: no-store` |
| `GET /referensi/{jenis}/cari?q=` | Pencarian instansi atau jabatan-fungsional (min. 3 huruf, maks 15 hasil) | 60/menit | hanya jenis `instansi`, `jabatan-fungsional` |
| `POST /chat/ask` | Pertanyaan chat (maks 500 karakter) → `{"answer": <teks atau null>}` | 12/menit | lihat `AI_ENGINE_SPEC.md` |
| `GET /konsultasi/jadwal?search=` | Cek tiket (nomor persis) | 20/menit | NIP 4 digit akhir |

Semua POST web dilindungi token CSRF Laravel. Header keamanan dipasang `SecurityHeaders`.

## 3. Autentikasi

| Konteks | Mekanisme |
|---|---|
| POR → DSB | Bearer token dari `api_connections` |
| Admin POR | Sesi Laravel; kata sandi (5/menit), 2FA TOTP opsional, atau SSO SIASN PKCE |
| POR → BKN (profil SIASN, sertifikat MyASN) | Kredensial dari `.env` (nama variabel di `DEPLOYMENT_OPS.md`); MyASN nonaktif bila URL kosong. Detail kredensial: dokumen internal. |
