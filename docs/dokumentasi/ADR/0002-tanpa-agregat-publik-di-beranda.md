# ADR 0002: Tanpa agregat DSB di beranda publik (sementara)

- **Status:** Approved (bagian "tanpa data per orang"); bagian "angka apa yang boleh tampil" masih menunggu keputusan pengguna
- **Tanggal:** 2026-12-03 (diperbarui 2026-12-06 saat dokumentasi)
- **Pemutus:** pengguna, lewat sesi induk

## Konteks

Konsep integrasi v2 ("informasi turun") ingin POR menampilkan informasi dari Dashboard PUSBIN (DSB) di beranda publik: statistik JF terkini, jadwal ukom, kebutuhan JF. Audit halaman publik POR menemukan tidak ada statistik orang di halaman publik, tetapi sebagian tampilan membuka data per orang (nama penuh di verifikasi sertifikat, lencana survei per NIP). Pengguna belum menetapkan angka dan agregat apa yang boleh dilihat publik.

## Opsi

1. Menampilkan semua angka DSB di beranda sekarang.
2. Tidak menampilkan apa pun dari DSB di beranda sampai daftar angka yang boleh tampil diputuskan; ringkasan hanya untuk admin.
3. Menampilkan agregat tanpa persetujuan eksplisit per angka.

## Keputusan

Opsi 2. Ringkasan dari Dashboard (instansi sudah/belum dibina, capaian MPPH) hanya di panel admin. Beranda publik hanya memakai data lokal POR. Halaman publik apa pun hanya boleh menampilkan agregat, tidak pernah data per orang (lihat ADR 0003). Jadwal ukom dari DSB hanya di menu admin Jadwal Ujikom.

## Konsekuensi

- Beranda belum memenuhi harapan "statistik JF, jadwal ukom, kebutuhan JF" dari konsep v2. Ini tercatat sebagai **celah**, bukan kelalaian.
- Setelah pengguna menetapkan daftar angka, tambahkan blok agregat di beranda dengan cache, dan daftar jadwal ukom terdekat dari tabel `jadwal_ukom_dsb`. ADR baru akan menggantikan ADR ini.
- Tidak ada risiko kebocoran data dari beranda selama keputusan tertunda.
