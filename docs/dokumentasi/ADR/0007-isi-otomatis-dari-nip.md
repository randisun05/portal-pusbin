# ADR 0007: Isi otomatis dari NIP dengan nama tersamar

- **Status:** Approved (diteruskan induk dari keputusan pengguna 2026-12-03)
- **Tanggal:** 2026-12-03
- **Pemutus:** pengguna, lewat sesi induk

## Konteks

Formulir publik (presensi, pendaftaran kegiatan, konsultasi) meminta NIP, nama, jabatan, dan instansi. DSB menyimpan profil ringkas per NIP. Mengisi otomatis memudahkan pengguna, tetapi NIP bisa ditebak dan repo publik; nama lengkap tidak boleh bocor ke orang yang hanya mengetik NIP orang lain.

## Opsi

1. Isi semua kolom termasuk nama lengkap.
2. Isi jabatan dan instansi saja, nama tampil tersamar sebagai konfirmasi, pengguna mengetik nama lengkapnya sendiri.
3. Tidak ada isi otomatis.

## Keputusan

Opsi 2 (`ProfilNip`, `ProfilNipController`, `nip-isi-otomatis.blade.php`):
- NIP dikirim lewat POST (tidak di URL) dan tidak lewat `PusbinClient`, sehingga tidak masuk log panggilan.
- DSB `GET /api/v1/jf/ringkas/{nip}` (scope `jf-ringkas`), batas waktu paling lama 5 detik; gagal → hasil kosong tanpa galat.
- Hanya kolom kosong yang diisi; nama tersamar ("Bu** Sa*****") hanya sebagai konfirmasi.
- Batas laju `isi-nip`: 5 per menit dan 300 per hari per IP.
- Respons dengan `Cache-Control: no-store`. Hasil tidak disimpan di POR.
- Jabatan dan instansi dipetakan ke referensi lokal; bila referensi kosong dipakai teks.

## Konsekuensi

- Mengetik NIP orang lain hanya menampilkan nama tersamar plus jabatan dan instansi; ini tetap kebocoran kecil yang diterima pengguna dengan pembatasan laju sebagai mitigasi.
- Belum diuji ke DSB nyata (menunggu scope `jf-ringkas`); tes memakai data tiruan.
- Menaikkan batas harian atau menambah kolom yang diisi memerlukan ADR baru.
